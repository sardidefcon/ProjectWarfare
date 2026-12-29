<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Markers
    |--------------------------------------------------------------------------
    |
    | Where each object can be selected on the paintings of a base, as
    | [center x, center y, width, height] on an image of 2000x857 pixels. The
    | buildings are in the same place in all climates.
    |
    */

    'resources' => [
        'metal_mine' => [1400, 590, 620, 230],
        'crystal_mine' => [1360, 300, 330, 210],
        'deuterium_synthesizer' => [560, 375, 360, 180],
        'solar_plant' => [1010, 255, 270, 110],
        'fusion_plant' => [1745, 315, 300, 180],
        'metal_store' => [955, 408, 230, 110],
        'crystal_store' => [870, 615, 320, 150],
        'deuterium_store' => [390, 600, 330, 150],
    ],

    'facilities' => [
        'robot_factory' => [1640, 500, 400, 170],
        'shipyard' => [1090, 455, 480, 250],
        'research_lab' => [930, 262, 360, 130],
        'alliance_depot' => [1330, 712, 480, 190],
        'missile_silo' => [1420, 285, 200, 150],
        'nano_factory' => [1765, 345, 330, 170],
        'terraformer' => [300, 400, 360, 130],
        'space_dock' => [540, 620, 420, 220],
    ],

    'defenses' => [
        'rocket_launcher' => [240, 750, 440, 190],
        'light_laser' => [655, 645, 290, 170],
        'heavy_laser' => [1650, 660, 480, 230],
        'gauss_cannon' => [1540, 430, 330, 140],
        'ion_cannon' => [1090, 600, 320, 150],
        'plasma_turret' => [500, 450, 300, 130],
        'small_shield_dome' => [850, 535, 200, 80],
        'large_shield_dome' => [1530, 285, 440, 130],
        'anti_ballistic_missile' => [870, 365, 230, 150],
    ],

];
