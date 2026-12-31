<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\InstallationType;
use OGame\Models\Enums\PlanetType;
use OGame\Models\Installation;
use OGame\Models\InstallationDonation;
use OGame\Models\Resources;

/**
 * Great installations that the players of a region repair together with resources of their bases
 * there. Every base of the region benefits, whether its player has given anything or not.
 */
class InstallationService
{
    public const array RESOURCES = ['metal', 'crystal', 'deuterium'];

    /**
     * Installations by region, as they are asked for in every calculation of what a base produces.
     *
     * @var array<string, Installation|null>
     */
    private array $regions = [];

    public function __construct(private OfficerService $officers, private SettingsService $settings)
    {
    }

    public function at(int $continent, int $region): Installation|null
    {
        $key = "{$continent}:{$region}";
        if (!array_key_exists($key, $this->regions)) {
            $this->regions[$key] = Installation::where('galaxy', $continent)->where('system', $region)->first();
        }

        return $this->regions[$key];
    }

    /**
     * What the installation of its region does for a base, or 0 if it has none of this type. In
     * levels of Intelligence for the radar, and in percent for the others.
     */
    public function effect(PlanetService $base, InstallationType $type): int
    {
        $installation = $this->of($base);

        return $installation?->type === $type ? $this->effectOf($type, $installation->levelAt($this->officers->moment())) : 0;
    }

    /**
     * How much more of a resource the plants of a base produce, in percent.
     */
    public function mining(PlanetService $base, string $resource): int
    {
        return $this->of($base)?->mineral === $resource ? $this->effect($base, InstallationType::OpenPitMine) : 0;
    }

    /**
     * Moments between two others in which the installation of a base went up a level.
     *
     * @return array<int, int>
     */
    public function changesBetween(PlanetService $base, int $from, int $until): array
    {
        return array_values(array_filter($this->of($base)->completions ?? [], fn (int $end): bool => $end > $from && $end < $until));
    }

    /**
     * Installations on the chart of a continent.
     *
     * @return array<int, array<string, mixed>>
     */
    public function onContinent(int $continent): array
    {
        $now = (int)Date::now()->timestamp;

        return Installation::where('galaxy', $continent)
            ->where('system', '<=', $this->settings->systemsPerGalaxy())
            ->orderBy('system')
            ->get()
            ->map(fn (Installation $installation): array => $this->summary($installation, $now))
            ->all();
    }

    /**
     * Everything about an installation, with those who have given something to it.
     *
     * @return array<string, mixed>
     */
    public function describe(Installation $installation): array
    {
        $now = (int)Date::now()->timestamp;
        $type = $installation->type;
        $level = $installation->levelAt($now);
        $works = $installation->worksEnd($now);
        $hours = config("installations.types.{$type->value}.hours");
        $isOpen = $works === null && $level < $this->maximum($type);

        return [
            ...$this->summary($installation, $now),
            'id' => $installation->id,
            'description' => $type->getDescription($installation->mineral),
            'levels' => array_map(fn (int $step): array => [
                'effect' => $type->describeEffect($this->effectOf($type, $step), $installation->mineral),
                // Some levels only lead to the next one that does something.
                'isStep' => $step > 1 && $this->effectOf($type, $step) === $this->effectOf($type, $step - 1),
                'cost' => array_sum($this->cost($type, $step)),
                'time' => $hours[$step - 1] * 3600,
            ], range(1, $this->maximum($type))),
            'worksStart' => $works === null ? null : $works - $hours[$level] * 3600,
            'cost' => $isOpen ? array_values($this->cost($type, $level + 1)) : null,
            'given' => $isOpen ? array_map(fn (string $resource): int => $installation->{$resource}, self::RESOURCES) : null,
            'donors' => $this->donors($installation),
        ];
    }

    /**
     * Gives resources of a base to the installation of its region. What is no longer needed stays
     * in the base. Once everything is there, the works start.
     *
     * @return array<int, int> What was taken from the base, by resource.
     * @throws Exception
     */
    public function donate(PlayerService $player, int $installationId, int $baseId, Resources $offer): array
    {
        if ($player->isInVacationMode()) {
            throw new Exception(__('t_interface.ui.blocked.vacation'));
        }

        $base = $player->planets->planetExistsAndOwnedByPlayer($baseId) ? $player->planets->getById($baseId) : null;
        $target = $base === null ? null : $this->of($base);
        if ($base === null || $target?->id !== $installationId || !$base->isPlanet() || $base->isDestroyed()) {
            throw new Exception(__('t_interface.installations.no_base'));
        }

        $base->update();

        $given = DB::transaction(function () use ($player, $base, $installationId, $offer): array {
            // Others can be giving at the same time.
            $installation = Installation::whereKey($installationId)->lockForUpdate()->firstOrFail();
            $now = (int)Date::now()->timestamp;
            $type = $installation->type;
            $level = $installation->levelAt($now);
            if ($installation->worksEnd($now) !== null || $level >= $this->maximum($type)) {
                throw new Exception(__('t_interface.installations.closed'));
            }

            $cost = $this->cost($type, $level + 1);
            $given = [];
            foreach (self::RESOURCES as $resource) {
                $given[$resource] = max(0, min((int)$offer->{$resource}->get(), $cost[$resource] - $installation->{$resource}));
            }
            if (array_sum($given) === 0) {
                throw new Exception(__('t_interface.installations.nothing_given'));
            }
            if (!$base->deductResourcesAtomic(new Resources($given['metal'], $given['crystal'], $given['deuterium'], 0))) {
                throw new Exception(__('t_interface.market.not_enough'));
            }

            $donation = InstallationDonation::firstOrNew(['installation_id' => $installation->id, 'user_id' => $player->getId()]);
            foreach ($given as $resource => $amount) {
                $installation->{$resource} += $amount;
                $donation->{$resource} += $amount;
            }
            $donation->save();

            if (array_all($cost, fn (int $needed, string $resource): bool => $installation->{$resource} >= $needed)) {
                $installation->completions = [...$installation->completions, $now + config("installations.types.{$type->value}.hours")[$level] * 3600];
                $installation->fill(['metal' => 0, 'crystal' => 0, 'deuterium' => 0]);
            }
            $installation->save();

            return array_values($given);
        });

        $this->regions = [];

        return $given;
    }

    /**
     * The installation in the region of a base. Fleets and pirates have none.
     */
    private function of(PlanetService $base): Installation|null
    {
        if (!in_array($base->getPlanetType(), [PlanetType::Planet, PlanetType::Moon], true)) {
            return null;
        }
        $coordinates = $base->getPlanetCoordinates();

        return $this->at($coordinates->galaxy, $coordinates->system);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Installation $installation, int $now): array
    {
        $type = $installation->type;
        $level = $installation->levelAt($now);

        return [
            'region' => $installation->system,
            'type' => $type->value,
            'name' => $type->getName(),
            'level' => $level,
            'effect' => $level > 0 ? $type->describeEffect($this->effectOf($type, $level), $installation->mineral) : null,
            'worksEnd' => $installation->worksEnd($now),
        ];
    }

    private function maximum(InstallationType $type): int
    {
        return count(config("installations.types.{$type->value}.cost"));
    }

    private function effectOf(InstallationType $type, int $level): int
    {
        return $level > 0 ? config("installations.types.{$type->value}.effect")[$level - 1] : 0;
    }

    /**
     * @return array<string, int>
     */
    private function cost(InstallationType $type, int $level): array
    {
        ['cost' => $costs, 'shares' => $shares] = config("installations.types.{$type->value}");

        return array_map(fn (int $share): int => intdiv($costs[$level - 1] * $share, 100), $shares);
    }

    /**
     * Who has given what, the most generous first.
     *
     * @return Collection<int, array{name: string, alliance: string|null, amounts: array{int, int, int}}>
     */
    private function donors(Installation $installation): Collection
    {
        return DB::table('installation_donations')
            ->join('users', 'users.id', '=', 'installation_donations.user_id')
            ->leftJoin('alliances', 'alliances.id', '=', 'users.alliance_id')
            ->where('installation_id', $installation->id)
            ->orderByRaw('metal + crystal + deuterium DESC')
            ->orderBy('installation_donations.id')
            ->get(['users.username', 'alliances.alliance_tag', 'metal', 'crystal', 'deuterium'])
            ->map(fn (object $donor): array => [
                'name' => (string)$donor->username,
                'alliance' => $donor->alliance_tag === null ? null : (string)$donor->alliance_tag,
                'amounts' => [(int)$donor->metal, (int)$donor->crystal, (int)$donor->deuterium],
            ]);
    }
}
