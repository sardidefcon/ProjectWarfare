<?php

/*
 * What Influence buys: the officers and the items of the shop.
 */

return [
    // Officers are hired for a period. The five of them together cost less than one by one.
    'periods' => [
        'week' => ['days' => 7, 'price' => 5000, 'discount' => 15],
        'month' => ['days' => 30, 'price' => 15000, 'discount' => 25],
    ],

    // What each kind of item shortens.
    'items' => [
        'kraken' => 'building',
        'detroid' => 'unit',
        'newtron' => 'research',
    ],

    // Minutes that every quality of an item saves, and its price.
    'qualities' => [
        'bronze' => ['minutes' => 30, 'price' => 700],
        'silver' => ['minutes' => 120, 'price' => 2500],
        'gold' => ['minutes' => 360, 'price' => 7000],
    ],
];
