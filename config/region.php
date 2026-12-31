<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stages of a base
    |--------------------------------------------------------------------------
    |
    | Percentage of its building plots that a base must have in use to be drawn
    | at each stage. Below the first figure it is a newly established camp.
    |
    */

    'stages' => [
        'developing' => 10,
        'complete' => 50,
    ],

    /*
    |--------------------------------------------------------------------------
    | World
    |--------------------------------------------------------------------------
    |
    | Painting of the world (16:9) and the center of each continent on it, in
    | percent from the left and top. Worlds with more continents than places
    | show them as a list, without the painting.
    |
    | Charts are in public/img/continents/<number>/: a relief map (chart.webp,
    | 4096x3072) and chart.json, on the same scale. It has the coast as polygons
    | and one row per region, clockwise along the coast so that the last one is
    | next to the first: x and y of the region, of the sea in front of it, of the
    | land behind it, and whether it is an island. Worlds with fewer regions use
    | some of them, spread evenly. Their number has to be a multiple of the climate
    | pattern, as larger worlds repeat them.
    |
    */

    'world' => [
        'painting' => '/img/interface/world.webp',
        'charts' => 8,
        'continents' => [[34, 24], [61, 22], [79, 35], [80, 65], [66, 79], [38, 81], [21, 68], [21, 37]],
    ],

    /*
    |--------------------------------------------------------------------------
    | Scene of each climate
    |--------------------------------------------------------------------------
    |
    | Landscape shown for the regions of each climate. For now they all share
    | the only one available. To give a climate its own, add it below and put
    | its name here.
    |
    */

    'climates' => [
        'temperate' => 'temperate-coast',
        'arid' => 'temperate-coast',
        'arctic' => 'temperate-coast',
    ],

    /*
    |--------------------------------------------------------------------------
    | Scenes
    |--------------------------------------------------------------------------
    |
    | Images are in public/img/regions/<scene>/: the two halves of the landscape
    | (west.webp and east.webp) and one transparent image per piece. Every scene
    | needs the same pieces, except for the names of the complete bases, which
    | each plot chooses.
    |
    | All measures share one canvas that covers both halves. A plot is the corner
    | from which its pieces are placed, and pieces give their offset from it.
    | Plots are in order of location; locations without a plot only appear in the
    | list below the map. 'airfield' moves the airfield of that plot, 'label' is
    | where the flag and name of a base stand, and 'free_label' where the marker
    | of a free plot does. 'platform' is the one taken by pirates. 'area' is the part of a plot that can be clicked.
    |
    */

    'scenes' => [
        'temperate-coast' => [
            'width' => 4096,
            'height' => 1024,
            'area' => ['x' => 0, 'y' => 63, 'width' => 473, 'height' => 237],
            'free_label' => [228, 190],
            'platform' => ['x' => 1232, 'y' => 573, 'width' => 301, 'label' => [165, 20]],
            // Other landscapes of the same size, each one in a folder with its west.webp and
            // east.webp: <type>-ruins, <type>-repaired or <type> for regions with that kind of
            // installation, and none for those without any. The rest use the main one.
            'landscapes' => [],
            // Where the installation stands, and pictures of it with the same names, in the
            // folder installations.
            'installation' => ['x' => 760, 'y' => 125, 'width' => 540, 'height' => 310, 'label' => [283, 20], 'photos' => ['radar-ruins']],
            'plots' => [
                ['x' => 15, 'y' => 575, 'complete' => 'complete-cape'],
                ['x' => 415, 'y' => 265, 'complete' => 'complete-bay', 'airfield' => [-20, 0]],
                ['x' => 765, 'y' => 590, 'complete' => 'complete-cape'],
                ['x' => 1175, 'y' => 267, 'complete' => 'complete-bay'],
                ['x' => 1515, 'y' => 565, 'complete' => 'complete-cape'],
                ['x' => 2080, 'y' => 267, 'complete' => 'complete-bay'],
                ['x' => 2430, 'y' => 575, 'complete' => 'complete-cape'],
                ['x' => 2885, 'y' => 300, 'complete' => 'complete-bay', 'airfield' => [-520, 20]],
                ['x' => 3188, 'y' => 565, 'complete' => 'complete-cape'],
                ['x' => 3590, 'y' => 270, 'complete' => 'complete-bay', 'airfield' => [-10, 0]],
            ],
            'pieces' => [
                'camp' => ['x' => 33, 'y' => 84, 'width' => 244.5, 'label' => [140, 90]],
                'developing' => ['x' => 1.5, 'y' => 70.5, 'width' => 370, 'label' => [182, 78]],
                'complete-bay' => ['x' => 1.5, 'y' => 70.5, 'width' => 369.5, 'label' => [182, 78]],
                'complete-cape' => ['x' => 1.5, 'y' => 66, 'width' => 378.5, 'label' => [182, 78]],
                'airfield' => ['x' => 282, 'y' => 59.4, 'width' => 231.5],
            ],
        ],
    ],
];
