<?php

namespace OGame\Services;

use OGame\Enums\Climate;
use OGame\GameConstants\UniverseConstants;
use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use RuntimeException;

/**
 * Chooses where new players start: a random free location on a temperate continent.
 */
class StartingPositionService
{
    private const int RANDOM_ATTEMPTS = 50;

    public function __construct(private SettingsService $settings, private ClimateService $climateService)
    {
    }

    /**
     * @throws RuntimeException if every temperate location is taken
     */
    public function determine(): Coordinate
    {
        $continents = $this->climateService->continentsWith(Climate::Temperate);

        for ($attempt = 0; $attempt < self::RANDOM_ATTEMPTS; $attempt++) {
            $coordinate = new Coordinate(
                $continents[array_rand($continents)],
                random_int(UniverseConstants::MIN_SYSTEM, $this->settings->systemsPerGalaxy()),
                random_int(UniverseConstants::MIN_PLANET_POSITION, $this->settings->positionsPerSystem())
            );

            $isTaken = Planet::where('galaxy', $coordinate->galaxy)
                ->where('system', $coordinate->system)
                ->where('planet', $coordinate->position)
                ->exists();

            if (!$isTaken) {
                return $coordinate;
            }
        }

        // The temperate continents are crowded: pick among the locations that are left.
        return $this->determineFromFreeLocations($continents);
    }

    /**
     * @param array<int, int> $continents
     */
    private function determineFromFreeLocations(array $continents): Coordinate
    {
        $taken = [];
        foreach (Planet::whereIn('galaxy', $continents)->toBase()->get(['galaxy', 'system', 'planet']) as $planet) {
            $taken["{$planet->galaxy}:{$planet->system}:{$planet->planet}"] = true;
        }

        $free = [];
        foreach ($continents as $galaxy) {
            for ($system = UniverseConstants::MIN_SYSTEM; $system <= $this->settings->systemsPerGalaxy(); $system++) {
                for ($position = UniverseConstants::MIN_PLANET_POSITION; $position <= $this->settings->positionsPerSystem(); $position++) {
                    if (!isset($taken["{$galaxy}:{$system}:{$position}"])) {
                        $free[] = [$galaxy, $system, $position];
                    }
                }
            }
        }

        if ($free === []) {
            throw new RuntimeException('Unable to determine new planet position. All temperate continents are full.');
        }

        return new Coordinate(...$free[array_rand($free)]);
    }
}
