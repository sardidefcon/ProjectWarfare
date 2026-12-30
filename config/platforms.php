<?php

/*
 * Oil platforms taken by the pirates of the Black Tide. How many there are and how long they
 * stay is set in the administration panel.
 */

return [
    // For each level: how often it appears, out of the sum of all; the fuel and the Influence it
    // holds; the most points that a player may have to attack it, or null; the combat and
    // reconnaissance research of its garrison; and the least and most units of each kind.
    'levels' => [
        1 => [
            'weight' => 35,
            'fuel' => 5000,
            'influence' => 0,
            'max_points' => 1000,
            'research' => 0,
            'reconnaissance' => 0,
            'garrison' => ['armed_boat' => [5, 7]],
        ],
        2 => [
            'weight' => 30,
            'fuel' => 20000,
            'influence' => 0,
            'max_points' => 5000,
            'research' => 1,
            'reconnaissance' => 2,
            'garrison' => ['armed_boat' => [15, 20], 'heavy_machine_gun' => [8, 12]],
        ],
        3 => [
            'weight' => 20,
            'fuel' => 75000,
            'influence' => 0,
            'max_points' => null,
            'research' => 3,
            'reconnaissance' => 4,
            'garrison' => ['armed_boat' => [35, 45], 'trawler_mothership' => [1, 1], 'rpg_nest' => [35, 45], 'heavy_machine_gun' => [15, 25]],
        ],
        4 => [
            'weight' => 11,
            'fuel' => 250000,
            'influence' => 250,
            'max_points' => null,
            'research' => 6,
            'reconnaissance' => 6,
            'garrison' => ['armed_boat' => [90, 110], 'trawler_mothership' => [8, 12], 'rpg_nest' => [90, 110], 'heavy_machine_gun' => [70, 90], 'improvised_launcher' => [8, 12]],
        ],
        5 => [
            'weight' => 4,
            'fuel' => 1000000,
            'influence' => 1000,
            'max_points' => null,
            'research' => 10,
            'reconnaissance' => 8,
            'garrison' => ['armed_boat' => [270, 330], 'trawler_mothership' => [45, 55], 'rpg_nest' => [270, 330], 'heavy_machine_gun' => [230, 270], 'improvised_launcher' => [55, 65]],
        ],
    ],

    // Days that a platform is kept after it is gone, for the fleets that are still on their way.
    'keep_days' => 30,
];
