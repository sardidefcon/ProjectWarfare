<?php

/*
 * The season pass: levels that are reached with the merits of the missions, with a row of rewards for
 * everybody and another one for those who buy the pass with Influence.
 *
 * A reward is one of: 'avatar', 'frame', 'title', 'emblem' or 'flag' with a name of config/cosmetics.php,
 * 'influence' with an amount, or 'item' with its name and quality. Players collect each of them by hand.
 */

return [
    // The first Monday, as a date. Without it, the first season starts the week in which somebody plays.
    'starts_at' => env('SEASON_STARTS_AT'),

    // Each server can change these two in the admin panel (Server settings).
    'days' => 56,
    'merits_per_level' => 600,

    // In Influence, for one season.
    'price' => 10000,

    // One after another. When there are no more, merits are only added up.
    'seasons' => [
        1 => [
            'free' => [
                2 => ['title' => 'tide_watcher'],
                4 => ['item' => ['kraken', 'bronze']],
                6 => ['emblem' => 'anchor'],
                8 => ['influence' => 500],
                10 => ['avatar' => 'diver'],
                12 => ['item' => ['newtron', 'bronze']],
                14 => ['flag' => 'coast'],
                16 => ['influence' => 500],
                18 => ['item' => ['detroid', 'bronze']],
                20 => ['frame' => 'steel'],
                22 => ['item' => ['kraken', 'bronze']],
                24 => ['influence' => 500],
                26 => ['emblem' => 'lighthouse'],
                28 => ['item' => ['newtron', 'bronze']],
                30 => ['avatar' => 'marine'],
                32 => ['influence' => 500],
                34 => ['item' => ['detroid', 'bronze']],
                36 => ['item' => ['kraken', 'bronze']],
                38 => ['item' => ['newtron', 'bronze']],
                40 => ['title' => 'tide_survivor'],
            ],
            'pass' => [
                1 => ['avatar' => 'welder'],
                2 => ['item' => ['kraken', 'bronze']],
                3 => ['title' => 'wave_breaker'],
                4 => ['item' => ['newtron', 'bronze']],
                5 => ['frame' => 'brass'],
                6 => ['item' => ['detroid', 'bronze']],
                7 => ['emblem' => 'trident'],
                8 => ['item' => ['kraken', 'bronze']],
                9 => ['item' => ['newtron', 'bronze']],
                10 => ['avatar' => 'arctic'],
                11 => ['item' => ['detroid', 'bronze']],
                12 => ['flag' => 'storm'],
                13 => ['item' => ['kraken', 'bronze']],
                14 => ['item' => ['metal_booster', 'bronze']],
                15 => ['avatar' => 'pilot'],
                16 => ['item' => ['newtron', 'bronze']],
                17 => ['title' => 'platform_hunter'],
                18 => ['item' => ['detroid', 'bronze']],
                19 => ['item' => ['kraken', 'bronze']],
                20 => ['avatar' => 'raider'],
                21 => ['item' => ['newtron', 'bronze']],
                22 => ['emblem' => 'torpedo'],
                23 => ['item' => ['detroid', 'bronze']],
                24 => ['item' => ['kraken', 'silver']],
                25 => ['frame' => 'tide'],
                26 => ['item' => ['newtron', 'bronze']],
                27 => ['title' => 'harbor_ghost'],
                28 => ['item' => ['detroid', 'bronze']],
                29 => ['item' => ['crystal_booster', 'bronze']],
                30 => ['avatar' => 'submariner'],
                31 => ['item' => ['kraken', 'bronze']],
                32 => ['flag' => 'fire'],
                33 => ['emblem' => 'compass'],
                34 => ['item' => ['detroid', 'bronze']],
                35 => ['frame' => 'gold'],
                36 => ['item' => ['newtron', 'silver']],
                37 => ['item' => ['kraken', 'bronze']],
                38 => ['flag' => 'gold'],
                39 => ['title' => 'tide_scourge'],
                40 => ['avatar' => 'admiral'],
            ],
        ],
    ],
];
