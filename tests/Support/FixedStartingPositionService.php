<?php

namespace Tests\Support;

use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use OGame\Services\StartingPositionService;

/**
 * Places new players next to each other on a temperate continent instead of at random, so that
 * tests which send fleets between bases have predictable distances and fuel costs.
 */
class FixedStartingPositionService extends StartingPositionService
{
    private const int MAX_BASES_PER_REGION = 3;

    public static int $firstRegion = 20;

    public function determine(): Coordinate
    {
        for ($region = self::$firstRegion; $region <= 99; $region++) {
            $taken = Planet::where('galaxy', 1)->where('system', $region)->pluck('planet')->all();
            $free = array_diff(range(4, 12), $taken);

            if (count($taken) < self::MAX_BASES_PER_REGION && $free !== []) {
                return new Coordinate(1, $region, $free[array_rand($free)]);
            }
        }

        return parent::determine();
    }
}
