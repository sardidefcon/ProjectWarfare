<?php

/*
 * What the auction house and the importer offer. Everyone pays with resources, in any mix.
 */

return [
    // How much one unit of each resource counts for when it pays for something here.
    'values' => ['metal' => 1, 'crystal' => 1.5, 'deuterium' => 3],

    // One item at a time, which goes to the highest bid.
    'auction' => [
        // Shortest and longest duration, in minutes.
        'minutes' => [30, 60],
        // Lowest first bid for each quality.
        'minimum' => ['bronze' => 20000, 'silver' => 70000, 'gold' => 200000],
        // Chance of each quality, in percent.
        'odds' => ['bronze' => 55, 'silver' => 32, 'gold' => 13],
        // How much a bid has to improve the highest one, in percent.
        'step' => 5,
        // A bid leaves at least this many seconds for the others to answer.
        'overtime' => 120,
        // Share of the bids that those who do not win get back, in percent.
        'refund' => 100,
    ],

    // One container for each player and day, with one item that nobody knows until it is opened.
    'imports' => [
        // Its price is what the bases of the player produce in these hours, with a minimum.
        'hours' => 6,
        'minimum' => 10000,
        'odds' => ['bronze' => 65, 'silver' => 25, 'gold' => 10],
    ],
];
