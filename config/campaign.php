<?php

/*
 * Example of a campaign, which only shows how it will look: nobody makes progress or gets anything yet.
 * Every reward is its kind and an amount, or the quality of an item.
 */

return [
    'days' => 24,
    'level' => 4,
    'points' => 620,
    'pointsPerLevel' => 1000,

    // Rewards for coming back, one each day of the week.
    'today' => 3,
    'daily' => [
        ['materials', 10000], ['components', 8000], ['influence', 50], ['kraken', 'bronze'],
        ['fuel', 6000], ['newtron', 'bronze'], ['detroid', 'silver'],
    ],

    // What each level gives to everyone, and what it adds with the pass.
    'levels' => [
        ['free' => ['materials', 20000], 'pass' => ['kraken', 'bronze']],
        ['free' => ['components', 15000], 'pass' => ['influence', 100]],
        ['free' => ['newtron', 'bronze'], 'pass' => ['portrait', 1]],
        ['free' => ['fuel', 10000], 'pass' => ['detroid', 'silver']],
        ['free' => ['influence', 100], 'pass' => ['materials', 60000]],
        ['free' => ['kraken', 'bronze'], 'pass' => ['newtron', 'silver']],
        ['free' => ['materials', 40000], 'pass' => ['flag', 1]],
        ['free' => ['components', 30000], 'pass' => ['influence', 200]],
        ['free' => ['detroid', 'bronze'], 'pass' => ['kraken', 'gold']],
        ['free' => ['influence', 200], 'pass' => ['skin', 1]],
    ],

    // Progress, goal and points of every mission.
    'missions' => [
        'day' => ['upgrade' => [1, 1, 100], 'fleets' => [1, 3, 100], 'recon' => [0, 2, 150]],
        'week' => ['battles' => [2, 5, 400], 'expeditions' => [1, 3, 300], 'produce' => [310000, 500000, 300]],
    ],
];
