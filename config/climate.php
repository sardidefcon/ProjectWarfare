<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Climate pattern
    |--------------------------------------------------------------------------
    |
    | Climate of each continent, repeated around the world. The number of
    | continents must be a multiple of the pattern length so that the split
    | between climates stays fair and neighbouring climates always match up.
    |
    */

    'pattern' => ['temperate', 'arid', 'temperate', 'arctic'],

    /*
    |--------------------------------------------------------------------------
    | Temperatures
    |--------------------------------------------------------------------------
    |
    | Lowest and highest temperature (in °C) found in each climate. The region
    | decides where a base falls within that range. The spread is the difference
    | between the minimum and maximum temperature of a single base.
    |
    */

    'temperatures' => [
        'arctic' => [-40, -5],
        'temperate' => [5, 25],
        'arid' => [30, 50],
    ],

    'temperature_spread' => 10,

    /*
    |--------------------------------------------------------------------------
    | Effects
    |--------------------------------------------------------------------------
    |
    | Default change per climate, in percent. These are starting points: every
    | server can override them in the admin panel (Server settings).
    |
    | fuel        - Refinery output
    | components  - Electronics Plant output
    | solar       - Solar Park and Floating Solar Array output
    | consumption - electricity used by the buildings
    | space       - building plots of newly established bases
    |
    */

    'effects' => [
        'temperate' => ['fuel' => 0, 'components' => 0, 'solar' => 0, 'consumption' => 0, 'space' => 15],
        'arid' => ['fuel' => 30, 'components' => -20, 'solar' => 25, 'consumption' => 0, 'space' => 0],
        'arctic' => ['fuel' => 0, 'components' => 30, 'solar' => -40, 'consumption' => 10, 'space' => 0],
    ],

    /*
    |--------------------------------------------------------------------------
    | Building plots
    |--------------------------------------------------------------------------
    |
    | Range of building plots of a new base before the climate is applied. The
    | same for every location. A player's first base always gets the average, so
    | that nobody starts with an advantage.
    |
    */

    'building_plots' => [140, 190],

    /*
    |--------------------------------------------------------------------------
    | Scenes
    |--------------------------------------------------------------------------
    |
    | Number of artwork variants per climate. To add one, save its images in
    | public/img/bases/<climate>/<number>/ with the same file names as scene 1
    | (2000x857 WebP backgrounds, layers cropped and with transparency, their
    | place in layers.json, plus a thumb.webp for lists) and raise the number
    | here. New bases get a random scene and keep it, so existing bases never
    | change.
    |
    */

    'scenes' => [
        'temperate' => 1,
        'arid' => 1,
        'arctic' => 1,
    ],

];
