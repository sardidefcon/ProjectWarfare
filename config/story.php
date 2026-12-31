<?php

/*
 * The campaign of Captain Varga: what each chapter asks for and what it gives. Its texts are in t_story.php.
 *
 * An objective is done by having something ('level' or 'amount' of any of its objects, at any base)
 * or when StoryService hears about it. Whatever was done before counts too. Players collect each reward by hand.
 */

return [
    'enabled' => env('STORY_ENABLED', true),

    'chapters' => [
        1 => [
            'objectives' => [
                'solar' => ['objects' => ['solar_plant'], 'amount' => 2, 'reward' => ['metal' => 100, 'crystal' => 50]],
                'mine' => ['objects' => ['metal_mine'], 'amount' => 2, 'reward' => ['metal' => 300]],
                'electronics' => ['objects' => ['crystal_mine'], 'amount' => 1, 'reward' => ['metal' => 200]],
                'refinery' => ['objects' => ['deuterium_synthesizer'], 'amount' => 1, 'reward' => ['deuterium' => 100]],
                'production' => ['reward' => ['crystal' => 100]],
            ],
            // The first Factory and Laboratory need Fuel that a new Refinery takes more than a day to make.
            'reward' => ['metal' => 700, 'crystal' => 550, 'deuterium' => 400],
        ],
        2 => [
            'objectives' => [
                'factory' => ['objects' => ['robot_factory'], 'amount' => 1, 'reward' => ['metal' => 200]],
                'laboratory' => ['objects' => ['research_lab'], 'amount' => 1, 'reward' => ['crystal' => 800, 'deuterium' => 400]],
                'research' => ['reward' => ['metal' => 1000]],
                'storage' => ['objects' => ['metal_store', 'crystal_store', 'deuterium_store'], 'amount' => 1, 'reward' => ['crystal' => 200]],
            ],
            // Level 2 of the Factory and the Arsenal.
            'reward' => ['metal' => 2000, 'crystal' => 600, 'deuterium' => 600, 'item' => ['newtron', 'bronze']],
        ],
        3 => [
            'objectives' => [
                // Both levels of the engines and level 2 of the Arsenal. A new base needs days to make that much Fuel.
                'arsenal' => ['objects' => ['shipyard'], 'amount' => 1, 'reward' => ['metal' => 1500, 'deuterium' => 2000]],
                'defense' => ['objects' => ['rocket_launcher', 'light_laser', 'heavy_laser', 'gauss_cannon', 'ion_cannon', 'plasma_turret', 'small_shield_dome', 'large_shield_dome'], 'amount' => 1, 'reward' => ['metal' => 2000]],
                'patrol' => ['objects' => ['light_fighter'], 'amount' => 1, 'reward' => ['metal' => 2000, 'crystal' => 1000]],
                'supply' => ['objects' => ['small_cargo', 'large_cargo'], 'amount' => 1, 'reward' => ['deuterium' => 400]],
            ],
            // Levels 2 and 3 of the Laboratory, which Intelligence needs, and part of the engines of the drones.
            'reward' => ['metal' => 1200, 'crystal' => 3500, 'deuterium' => 2800, 'item' => ['kraken', 'bronze']],
        ],
        4 => [
            'objectives' => [
                'drone' => ['objects' => ['espionage_probe'], 'amount' => 1, 'reward' => ['metal' => 1000]],
                'map' => ['reward' => ['deuterium' => 200]],
                'scout' => ['reward' => ['crystal' => 1000]],
                'report' => ['reward' => ['crystal' => 1000]],
            ],
            // Some more boats for the platform.
            'reward' => ['metal' => 8000, 'crystal' => 4000, 'deuterium' => 500, 'item' => ['detroid', 'bronze']],
        ],
        5 => [
            'objectives' => [
                // A Salvage Ship of their own is still far away.
                'platform' => ['reward' => ['ship' => ['recycler', 1]]],
                'battle' => ['reward' => ['metal' => 1000]],
                'salvage' => ['reward' => ['crystal' => 2500]],
                'recall' => ['reward' => ['deuterium' => 500]],
                'drill' => ['reward' => ['crystal' => 2500]],
            ],
            // The research before Expeditionary Operations, almost all of it Components.
            'reward' => ['metal' => 1000, 'crystal' => 14000, 'deuterium' => 2000, 'item' => ['newtron', 'bronze']],
        ],
        6 => [
            'objectives' => [
                'expeditions' => ['objects' => ['astrophysics'], 'amount' => 1, 'reward' => ['crystal' => 3000]],
                'expedition' => ['reward' => ['deuterium' => 1500]],
                'market' => ['reward' => ['item' => ['kraken', 'bronze']]],
                'item' => ['reward' => ['crystal' => 3000]],
            ],
            // Around half of the Amphibious Assault Ship.
            'reward' => ['metal' => 2000, 'crystal' => 9000, 'deuterium' => 6000, 'item' => ['detroid', 'silver']],
        ],
        7 => [
            'objectives' => [
                'assault' => ['objects' => ['colony_ship'], 'amount' => 1, 'reward' => ['metal' => 2000]],
                'climates' => ['reward' => ['crystal' => 1000]],
                'base' => ['reward' => ['crystal' => 1000, 'deuterium' => 1000]],
                'resources' => ['reward' => ['metal' => 1000]],
            ],
            'reward' => ['metal' => 5000, 'crystal' => 4000, 'deuterium' => 2000, 'item' => ['metal_booster', 'bronze']],
        ],
        8 => [
            'objectives' => [
                'class' => ['reward' => ['metal' => 2000]],
                'alliance' => ['reward' => ['crystal' => 2000]],
                'comrade' => ['reward' => ['deuterium' => 2000]],
                'officers' => ['reward' => ['metal' => 1500, 'crystal' => 1000]],
            ],
            'reward' => ['metal' => 5000, 'crystal' => 4000, 'deuterium' => 3000, 'item' => ['kraken', 'silver']],
        ],
    ],

    // For those who do everything. The officer starts when the player says so.
    // The change of class is free for that many days.
    'end' => ['influence' => 3000, 'class_change' => 7],
    'officer' => ['officer' => 'commander', 'days' => 7],

    // What MissionService counts and also does an objective.
    'actions' => [
        'spy' => 'scout',
        'platform' => 'platform',
        'recycle' => 'salvage',
        'expedition' => 'expedition',
        'transport' => 'resources',
        'deploy_amount' => 'resources',
    ],

    // Objectives that are done by looking at a screen, by route.
    'visits' => [
        'resources.settings' => 'production',
        'galaxy.index' => 'map',
        'market.index' => 'market',
        'merchant.index' => 'market',
        'merchant.auction' => 'market',
        'merchant.imports' => 'market',
        'merchant.scrap' => 'market',
        'premium.index' => 'officers',
    ],

    // Objectives that the interface shows without asking the server for a screen.
    'seen' => ['climates', 'officers'],

    // The platform of the pirates that only the player sees.
    'platform' => ['level' => 1, 'days' => 30],

    // Minutes until the pretended attack.
    'drill' => 10,
];
