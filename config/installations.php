<?php

/*
 * Great installations in ruins in the middle of some regions. The players with a base in the
 * region repair them together, and all its bases benefit.
 */

return [
    // Islands always have one. On the mainland, one of this many regions does.
    'mainland_regions' => 3,

    // What there is in each climate, out of the sum of all. The amounts are fixed for the whole
    // world, and chance only decides the regions. It is done once: later changes only affect
    // continents and regions that are added to the world.
    'mix' => [
        'arid' => ['open_pit_mine' => 60, 'radar' => 20, 'fortress' => 19, 'nuclear_plant' => 1],
        'temperate' => ['open_pit_mine' => 40, 'radar' => 20, 'fortress' => 38, 'nuclear_plant' => 2],
        'arctic' => ['open_pit_mine' => 25, 'radar' => 50, 'fortress' => 15, 'nuclear_plant' => 10],
    ],

    // Least regions between two nuclear plants, as long as they fit.
    'nuclear_plant_distance' => 10,

    // For each type, one figure per level:
    // - effect: total at that level. Levels of Intelligence for the radar, and percent for the others.
    // - cost: resources to reach it, all together. The shares say how much of each, in percent.
    // - hours: how long the works take. They start on their own once everything is there.
    'types' => [
        'radar' => [
            'effect' => [1, 1, 1, 1, 2],
            'cost' => [100000, 300000, 900000, 2700000, 8000000],
            'hours' => [6, 12, 24, 48, 72],
            'shares' => ['metal' => 40, 'crystal' => 50, 'deuterium' => 10],
        ],
        'open_pit_mine' => [
            'effect' => [2, 4, 6, 8, 10],
            'cost' => [100000, 300000, 900000, 2700000, 8000000],
            'hours' => [6, 12, 24, 48, 72],
            'shares' => ['metal' => 60, 'crystal' => 20, 'deuterium' => 20],
        ],
        'fortress' => [
            'effect' => [2, 4, 6, 8, 10],
            'cost' => [100000, 300000, 900000, 2700000, 8000000],
            'hours' => [6, 12, 24, 48, 72],
            'shares' => ['metal' => 70, 'crystal' => 20, 'deuterium' => 10],
        ],
        'nuclear_plant' => [
            'effect' => [5, 10, 15, 20, 25],
            'cost' => [300000, 900000, 2700000, 8100000, 24000000],
            'hours' => [12, 24, 48, 96, 144],
            'shares' => ['metal' => 40, 'crystal' => 40, 'deuterium' => 20],
        ],
    ],
];
