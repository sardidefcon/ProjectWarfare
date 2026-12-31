<?php

namespace OGame\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use OGame\Enums\Climate;
use OGame\Enums\InstallationType;
use OGame\Models\Installation;
use OGame\Models\InstallationDonation;
use OGame\Models\Setting;

/**
 * Decides which regions have an installation, and which one. It is done once for each region and
 * kept, so that what players know about the world never changes.
 */
class InstallationPlacementService
{
    /** Followed by the number of a continent: how many of its regions have been dealt with. */
    private const string SETTING = 'installation_regions_';

    public function __construct(private SettingsService $settings, private ClimateService $climates, private ContinentMapService $charts)
    {
    }

    /**
     * Places the installations of a new world, or of what has been added to it.
     */
    public function maintain(): void
    {
        $regions = $this->settings->systemsPerGalaxy();
        $isDone = fn (int $continent): bool => (int)$this->settings->get(self::SETTING . $continent, 0) >= $regions;
        if (array_all($this->continents(), $isDone)) {
            return;
        }

        // Several players can look at the map at the same time.
        Cache::lock('installations', 30)->get(fn () => DB::transaction(function () use ($regions): void {
            // Another request may have done it since this one read the settings.
            $done = Setting::whereLike('key', self::SETTING . '%')->pluck('value', 'key');
            foreach (Climate::cases() as $climate) {
                $sites = [];
                foreach ($this->climates->continentsWith($climate) as $continent) {
                    $first = (int)($done[self::SETTING . $continent] ?? 0) + 1;
                    if ($first <= $regions) {
                        $sites[$continent] = $this->sites($continent, range($first, $regions));
                    }
                }
                $this->place($climate, $sites);
            }

            foreach ($this->continents() as $continent) {
                $this->settings->set(self::SETTING . $continent, max($regions, (int)($done[self::SETTING . $continent] ?? 0)));
            }
        }));
    }

    /**
     * Forgets the installations, so that they are placed again in a world of another size. Once
     * somebody has given something to one of them, they all stay.
     */
    public function restart(): void
    {
        if (InstallationDonation::exists()) {
            return;
        }

        Installation::query()->delete();
        foreach (Setting::whereLike('key', self::SETTING . '%')->pluck('key') as $key) {
            $this->settings->set($key, 0);
        }
    }

    /**
     * @return array<int, int>
     */
    private function continents(): array
    {
        return range(1, $this->settings->numberOfGalaxies());
    }

    /**
     * Regions of a continent that get an installation, out of some of them.
     *
     * @param array<int, int> $regions
     * @return array<int, int>
     */
    private function sites(int $continent, array $regions): array
    {
        $islands = array_values(array_intersect($regions, $this->charts->islands($continent)));
        $mainland = array_values(array_diff($regions, $islands));
        shuffle($mainland);

        return [...$islands, ...array_slice($mainland, 0, (int)round(count($mainland) / config('installations.mainland_regions')))];
    }

    /**
     * @param array<int, array<int, int>> $sites Regions by continent.
     */
    private function place(Climate $climate, array $sites): void
    {
        $amounts = $this->amounts(config("installations.mix.{$climate->value}"), array_sum(array_map(count(...), $sites)));

        // The rarest ones choose first, as they have to be far from each other.
        $rows = [];
        for ($plant = 0; $plant < $amounts[InstallationType::NuclearPlant->value]; $plant++) {
            [$continent, $region] = $this->plantSite($sites, $rows);
            $rows[] = $this->row($continent, $region, InstallationType::NuclearPlant);
            $sites[$continent] = array_values(array_diff($sites[$continent], [$region]));
        }

        $left = [];
        foreach ($sites as $continent => $regions) {
            foreach ($regions as $region) {
                $left[] = [$continent, $region];
            }
        }
        shuffle($left);

        foreach ([InstallationType::Radar, InstallationType::Fortress, InstallationType::OpenPitMine] as $type) {
            foreach (array_splice($left, 0, $amounts[$type->value]) as $index => [$continent, $region]) {
                // Half of the mines give each mineral.
                $mineral = $type === InstallationType::OpenPitMine ? ['metal', 'crystal'][$index % 2] : null;
                $rows[] = $this->row($continent, $region, $type, $mineral);
            }
        }

        Installation::fillAndInsert($rows);
    }

    /**
     * Splits a total by weights, without losing any.
     *
     * @param array<string, int> $weights
     * @return array<string, int>
     */
    private function amounts(array $weights, int $total): array
    {
        $exact = array_map(fn (int $weight): float => $weight * $total / array_sum($weights), $weights);
        $amounts = array_map(fn (float $amount): int => (int)floor($amount), $exact);

        $rests = array_map(fn (float $amount): float => $amount - floor($amount), $exact);
        arsort($rests);
        foreach (array_slice(array_keys($rests), 0, $total - array_sum($amounts)) as $type) {
            $amounts[$type]++;
        }

        return $amounts;
    }

    /**
     * Place for a nuclear plant: on the continent with the fewest, and far from the others. If
     * nothing is far enough, as far as possible.
     *
     * @param array<int, array<int, int>> $sites Regions by continent.
     * @param array<int, array<string, mixed>> $plants
     * @return array{int, int}
     */
    private function plantSite(array $sites, array $plants): array
    {
        $taken = Installation::where('type', InstallationType::NuclearPlant)->get(['galaxy', 'system'])
            ->map(fn (Installation $plant): array => ['galaxy' => $plant->galaxy, 'system' => $plant->system])
            ->concat($plants)
            ->groupBy('galaxy')
            ->map->pluck('system')
            ->toArray();

        $continents = array_keys(array_filter($sites));
        shuffle($continents);
        usort($continents, fn (int $a, int $b): int => count($taken[$a] ?? []) <=> count($taken[$b] ?? []));
        $continent = $continents[0];

        $regions = $sites[$continent];
        shuffle($regions);
        $distances = [];
        foreach ($regions as $region) {
            $distances[$region] = min([PHP_INT_MAX, ...array_map(fn (int $other): int => $this->distance($region, $other), $taken[$continent] ?? [])]);
        }

        $far = array_filter($distances, fn (int $distance): bool => $distance >= config('installations.nuclear_plant_distance'));
        if ($far !== []) {
            return [$continent, array_key_first($far)];
        }
        arsort($distances);

        return [$continent, (int)array_key_first($distances)];
    }

    /**
     * Continents are round: the last region is next to the first one.
     */
    private function distance(int $a, int $b): int
    {
        return min(abs($a - $b), $this->settings->systemsPerGalaxy() - abs($a - $b));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $continent, int $region, InstallationType $type, string|null $mineral = null): array
    {
        return ['galaxy' => $continent, 'system' => $region, 'type' => $type, 'mineral' => $mineral, 'completions' => []];
    }
}
