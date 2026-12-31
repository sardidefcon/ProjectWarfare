<?php

/*
 * Missions of the day and of the week, and what they give. Merits go to the season pass (season.php).
 *
 * To add a mission, put it in one of the two lists, say in MissionService who can do it, count it
 * where it happens, and give it a name in t_interface.php and a picture in missions.js.
 */

return [
    // Merits for playing each day.
    'login' => 60,

    'day' => [
        // Missions of each day, and how many of them give a reward.
        'missions' => 3,
        'rewarded' => 3,
        'merits' => 80,
        'influence' => 0,
        // Days that they wait for a player who does not come back.
        'days' => 3,
        // What has to be done.
        'goals' => [
            'spy' => 1,
            'expedition' => 1,
            'transport' => 1,
            'deploy' => 1,
            'defenses' => 5,
            'ships' => 3,
            'recycle' => 1,
            'bid' => 1,
        ],
    ],

    'week' => [
        'missions' => 6,
        'rewarded' => 4,
        'merits' => 600,
        'influence' => 250,
        'days' => 7,
        // 'production' is what all the bases of the player produce in one day.
        'goals' => [
            'upgrade' => 2,
            'research' => 1,
            'ship_cost' => 'production',
            'defense_cost' => 'production',
            'expedition' => 5,
            'spy' => 10,
            'transport_amount' => 'production',
            'win' => 1,
        ],
    ],

    // Lowest goal for those who produce very little.
    'minimum_production' => 5000,

    // Days that old missions stay in the database.
    'keep_days' => 60,
];
