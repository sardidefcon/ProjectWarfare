<?php

namespace OGame\Services;

use OGame\Models\Planet\Coordinate;

/**
 * Describes the world to the interface: its size, its continents and where the player is on it.
 */
class WorldStateService
{
    public function __construct(private PlayerService $player, private ClimateService $climates, private SettingsService $settings, private ContinentMapService $charts)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function world(): array
    {
        $count = $this->settings->numberOfGalaxies();
        $places = config('region.world.continents');

        $bases = [];
        foreach ($this->player->planets->allPlanets() as $base) {
            $coordinates = $base->getPlanetCoordinates();
            $bases[$coordinates->galaxy][] = ['name' => $base->getPlanetName(), 'region' => $coordinates->system, 'location' => $coordinates->position];
        }

        $continents = [];
        for ($number = 1; $number <= $count; $number++) {
            $climate = $this->climates->forContinent($number);
            $temperatures = array_map(
                fn (int $region): array => $this->climates->temperatures(new Coordinate($number, $region, 1)),
                [1, intdiv($this->settings->systemsPerGalaxy() + 1, 2), $this->settings->systemsPerGalaxy()]
            );

            $continents[] = [
                'number' => $number,
                'climate' => $climate->value,
                'climateName' => $climate->getName(),
                'effects' => $this->climates->summary($climate),
                'temperature' => [min(array_column($temperatures, 'min')), max(array_column($temperatures, 'max'))],
                'image' => "/img/bases/{$climate->value}/1/thumb.webp",
                'chart' => $this->charts->chart($number),
                // The painting only has room for some continents. In larger worlds they are in the list alone.
                'place' => $count <= count($places) ? $places[$number - 1] : null,
                'bases' => $bases[$number] ?? [],
            ];
        }

        return [
            'painting' => $count <= count($places) ? config('region.world.painting') : null,
            'continents' => $continents,
            'regions' => $this->settings->systemsPerGalaxy(),
            'locations' => $this->settings->positionsPerSystem(),
            'expedition' => $this->settings->expeditionPosition(),
            'platform' => $this->settings->platformPosition(),
            'missileTargets' => $this->missileTargets(),
            'relocationCost' => (int)$this->settings->get('planet_relocation_cost', 240000),
        ];
    }

    /**
     * What missiles can aim at first, in the order of the priorities of the missile attack.
     *
     * @return array<int, string>
     */
    private function missileTargets(): array
    {
        $defenses = ['rocket_launcher', 'light_laser', 'heavy_laser', 'gauss_cannon', 'ion_cannon', 'plasma_turret', 'small_shield_dome', 'large_shield_dome'];

        return [
            __('t_interface.aim.cheapest'),
            __('t_interface.aim.expensive'),
            ...array_map(fn (string $defense): string => ObjectService::getObjectByMachineName($defense)->title, $defenses),
        ];
    }
}
