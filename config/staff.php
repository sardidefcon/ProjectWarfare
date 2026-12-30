<?php

/*
 * What Influence buys: the officers, the items and the deliveries of the shop.
 */

return [
    // Officers are hired for a period. The five of them together cost less than one by one.
    'periods' => [
        'week' => ['days' => 7, 'price' => 5000, 'discount' => 15],
        'month' => ['days' => 30, 'price' => 15000, 'discount' => 25],
    ],

    // What each kind of item shortens, or the resource whose production it raises.
    'items' => [
        'kraken' => 'building',
        'detroid' => 'unit',
        'newtron' => 'research',
        'metal_booster' => 'metal',
        'crystal_booster' => 'crystal',
        'deuterium_booster' => 'deuterium',
    ],

    // Minutes that every quality of an item saves, and its price.
    'qualities' => [
        'bronze' => ['minutes' => 30, 'price' => 700],
        'silver' => ['minutes' => 120, 'price' => 2500],
        'gold' => ['minutes' => 360, 'price' => 7000],
    ],

    // What the boosters add to the plants of one base, in percent, for how many days, and their price.
    'boosters' => [
        'bronze' => ['percent' => 10, 'days' => 7, 'price' => 2500],
        'silver' => ['percent' => 20, 'days' => 7, 'price' => 8500],
        'gold' => ['percent' => 30, 'days' => 7, 'price' => 25000],
    ],

    // Resources that arrive at once. Each size is a percentage of the storage of the base.
    'supplies' => [
        'sizes' => [10, 50, 100],
        'maximum' => 10000000,
        // Influence for every 1,000 units, which count as much as in the merchants, and the lowest price.
        'price' => 25,
        'minimum' => 500,
    ],

    // Influence for real money. It is not on sale yet, so there are no prices.
    'packs' => [5000, 15000, 40000, 100000],
];
