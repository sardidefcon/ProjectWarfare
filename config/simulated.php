<?php

/*
 * Players run by the game: they fill the map so that everybody has somebody to attack and loot.
 * How many there are is set in the administration (Server settings) or with
 * `php artisan ogamex:simulated-players <amount>`.
 */
return [
    // How they are shared out, in percent, and how likely each level of development is at the start.
    // Those who are away never improve; the active ones start low and grow, as real players do.
    'states' => [
        'active' => ['share' => 30, 'levels' => [1 => 40, 2 => 35, 3 => 25]],
        'inactive' => ['share' => 35, 'levels' => [1 => 14, 2 => 20, 3 => 20, 4 => 16, 5 => 13, 6 => 9, 7 => 5, 8 => 3]],
        'long_inactive' => ['share' => 25, 'levels' => [1 => 14, 2 => 20, 3 => 20, 4 => 16, 5 => 13, 6 => 9, 7 => 5, 8 => 3]],
        'vacation' => ['share' => 10, 'levels' => [2 => 25, 3 => 30, 4 => 25, 5 => 20]],
    ],

    // Hours between the visits of an active player to the game, on average and at most.
    'visits' => ['average' => 3, 'most' => 10],

    // Days that an active player needs to leave each level, at normal speed. A faster server divides them.
    'growth_days' => [1 => 2, 2 => 4, 3 => 7, 4 => 12, 5 => 20, 6 => 30, 7 => 45],

    // Hours of production that a base has in store at first. The stores put the limit.
    'stock_hours' => [8, 30],

    // Share of its stock, in percent, that an active player leaves unspent after a visit.
    'unspent' => [35, 85],

    // Share of the lost defenses and ships that an active player replaces in each visit, in percent.
    'repairs' => 25,

    // Locations that they leave free in every region, for real players.
    'free_locations' => 4,

    // Levels that their other bases are behind the first one.
    'colonies_behind' => 2,

    /*
     * What there is at each level of development: buildings of a base, research of the player, how
     * many bases more there are, and the least and most units of each kind in a base.
     */
    'levels' => [
        1 => [
            'buildings' => ['metal_mine' => 5, 'crystal_mine' => 3, 'deuterium_synthesizer' => 1, 'solar_plant' => 6],
            'research' => [],
            'colonies' => 0,
            'units' => [],
        ],
        2 => [
            'buildings' => ['metal_mine' => 8, 'crystal_mine' => 6, 'deuterium_synthesizer' => 4, 'solar_plant' => 10, 'metal_store' => 1, 'crystal_store' => 1, 'robot_factory' => 2, 'shipyard' => 1, 'research_lab' => 1],
            'research' => ['energy_technology' => 1, 'computer_technology' => 1],
            'colonies' => 0,
            'units' => ['rocket_launcher' => [3, 8]],
        ],
        3 => [
            'buildings' => ['metal_mine' => 11, 'crystal_mine' => 9, 'deuterium_synthesizer' => 6, 'solar_plant' => 13, 'metal_store' => 3, 'crystal_store' => 2, 'deuterium_store' => 1, 'robot_factory' => 3, 'shipyard' => 3, 'research_lab' => 4],
            'research' => ['energy_technology' => 2, 'laser_technology' => 3, 'computer_technology' => 2, 'combustion_drive' => 3, 'espionage_technology' => 2, 'weapon_technology' => 1, 'armor_technology' => 1],
            'colonies' => 0,
            'units' => ['rocket_launcher' => [12, 25], 'light_laser' => [3, 10], 'small_cargo' => [2, 6], 'light_fighter' => [2, 8]],
        ],
        4 => [
            'buildings' => ['metal_mine' => 14, 'crystal_mine' => 12, 'deuterium_synthesizer' => 8, 'solar_plant' => 16, 'metal_store' => 4, 'crystal_store' => 3, 'deuterium_store' => 2, 'robot_factory' => 5, 'shipyard' => 5, 'research_lab' => 6],
            'research' => ['energy_technology' => 3, 'laser_technology' => 6, 'computer_technology' => 4, 'combustion_drive' => 6, 'impulse_drive' => 2, 'espionage_technology' => 4, 'weapon_technology' => 3, 'shielding_technology' => 2, 'armor_technology' => 3],
            'colonies' => 0,
            'units' => ['rocket_launcher' => [35, 60], 'light_laser' => [15, 35], 'heavy_laser' => [3, 8], 'small_cargo' => [6, 14], 'light_fighter' => [12, 30], 'espionage_probe' => [2, 6]],
        ],
        5 => [
            'buildings' => ['metal_mine' => 17, 'crystal_mine' => 15, 'deuterium_synthesizer' => 11, 'solar_plant' => 19, 'metal_store' => 6, 'crystal_store' => 5, 'deuterium_store' => 4, 'robot_factory' => 7, 'shipyard' => 7, 'research_lab' => 6],
            'research' => ['energy_technology' => 6, 'laser_technology' => 8, 'ion_technology' => 3, 'computer_technology' => 6, 'combustion_drive' => 8, 'impulse_drive' => 5, 'espionage_technology' => 6, 'astrophysics' => 3, 'weapon_technology' => 5, 'shielding_technology' => 4, 'armor_technology' => 5],
            'colonies' => 1,
            'units' => ['rocket_launcher' => [90, 150], 'light_laser' => [50, 100], 'heavy_laser' => [12, 25], 'gauss_cannon' => [2, 5], 'small_shield_dome' => [1, 1], 'small_cargo' => [15, 30], 'large_cargo' => [4, 10], 'light_fighter' => [30, 60], 'cruiser' => [4, 10], 'espionage_probe' => [5, 12]],
        ],
        6 => [
            'buildings' => ['metal_mine' => 20, 'crystal_mine' => 18, 'deuterium_synthesizer' => 14, 'solar_plant' => 22, 'metal_store' => 7, 'crystal_store' => 6, 'deuterium_store' => 5, 'robot_factory' => 10, 'nano_factory' => 1, 'shipyard' => 8, 'research_lab' => 8],
            'research' => ['energy_technology' => 8, 'laser_technology' => 10, 'ion_technology' => 5, 'hyperspace_technology' => 3, 'computer_technology' => 10, 'combustion_drive' => 10, 'impulse_drive' => 7, 'hyperspace_drive' => 4, 'espionage_technology' => 8, 'astrophysics' => 5, 'weapon_technology' => 8, 'shielding_technology' => 7, 'armor_technology' => 8],
            'colonies' => 2,
            'units' => ['rocket_launcher' => [220, 350], 'light_laser' => [150, 260], 'heavy_laser' => [40, 70], 'gauss_cannon' => [10, 20], 'ion_cannon' => [10, 20], 'small_shield_dome' => [1, 1], 'large_shield_dome' => [1, 1], 'small_cargo' => [20, 40], 'large_cargo' => [15, 30], 'cruiser' => [15, 35], 'battle_ship' => [6, 15], 'recycler' => [5, 12], 'espionage_probe' => [10, 20]],
        ],
        7 => [
            'buildings' => ['metal_mine' => 22, 'crystal_mine' => 20, 'deuterium_synthesizer' => 16, 'solar_plant' => 24, 'metal_store' => 8, 'crystal_store' => 7, 'deuterium_store' => 6, 'robot_factory' => 10, 'nano_factory' => 2, 'shipyard' => 9, 'research_lab' => 9],
            'research' => ['energy_technology' => 10, 'laser_technology' => 12, 'ion_technology' => 7, 'hyperspace_technology' => 6, 'plasma_technology' => 7, 'computer_technology' => 12, 'combustion_drive' => 12, 'impulse_drive' => 10, 'hyperspace_drive' => 7, 'espionage_technology' => 10, 'astrophysics' => 7, 'weapon_technology' => 11, 'shielding_technology' => 10, 'armor_technology' => 11],
            'colonies' => 3,
            'units' => ['rocket_launcher' => [500, 800], 'light_laser' => [400, 650], 'heavy_laser' => [100, 170], 'gauss_cannon' => [35, 60], 'ion_cannon' => [25, 50], 'plasma_turret' => [5, 12], 'small_shield_dome' => [1, 1], 'large_shield_dome' => [1, 1], 'large_cargo' => [40, 70], 'cruiser' => [40, 80], 'battle_ship' => [25, 50], 'battlecruiser' => [8, 20], 'recycler' => [15, 30], 'espionage_probe' => [15, 30]],
        ],
        8 => [
            'buildings' => ['metal_mine' => 24, 'crystal_mine' => 21, 'deuterium_synthesizer' => 18, 'solar_plant' => 26, 'metal_store' => 9, 'crystal_store' => 8, 'deuterium_store' => 7, 'robot_factory' => 10, 'nano_factory' => 3, 'shipyard' => 10, 'research_lab' => 10],
            'research' => ['energy_technology' => 12, 'laser_technology' => 12, 'ion_technology' => 9, 'hyperspace_technology' => 8, 'plasma_technology' => 9, 'computer_technology' => 14, 'combustion_drive' => 14, 'impulse_drive' => 12, 'hyperspace_drive' => 9, 'espionage_technology' => 12, 'astrophysics' => 9, 'weapon_technology' => 13, 'shielding_technology' => 12, 'armor_technology' => 13],
            'colonies' => 4,
            'units' => ['rocket_launcher' => [1000, 1500], 'light_laser' => [800, 1200], 'heavy_laser' => [220, 350], 'gauss_cannon' => [80, 130], 'ion_cannon' => [60, 100], 'plasma_turret' => [20, 35], 'small_shield_dome' => [1, 1], 'large_shield_dome' => [1, 1], 'large_cargo' => [80, 130], 'cruiser' => [80, 140], 'battle_ship' => [60, 110], 'battlecruiser' => [30, 60], 'bomber' => [8, 18], 'destroyer' => [5, 12], 'recycler' => [30, 60], 'espionage_probe' => [25, 50]],
        ],
    ],

    // Names of the players. Once they are all taken, the server makes them up as for new accounts.
    'names' => [
        'Barlovento', 'Sotavento', 'Kraken77', 'IronGull', 'Tramontana', 'NorthPier', 'Calavera', 'SaltyDog', 'Almirante K', 'Redfin',
        'Bruma', 'Longshore', 'Marejada', 'Tidebreaker', 'Escollera', 'GreyHeron', 'Malaspina', 'Sandbar', 'Levante', 'Kestrel9',
        'Cabo Roto', 'Rustbucket', 'Galerna', 'Blackwake', 'Faro Viejo', 'Driftwood', 'Poniente', 'StormPetrel', 'Trafalgar21', 'Halyard',
        'Nautilo', 'ColdHarbor', 'Bitacora', 'Broadside', 'Corsario', 'Seawolf_', 'Arrecife', 'Deadreckon', 'Zafarrancho', 'Mudskipper',
        'Rompeolas', 'Fathom', 'Sirena', 'Buoy Boy', 'Contramaestre', 'Lodestar', 'Pantano', 'Skerry', 'Ancla Negra', 'Flotsam',
        'Bajamar', 'Gunwale', 'Vendaval', 'Osprey', 'Tormentera', 'Nightwatch', 'Salitre', 'Brigantine', 'Mistral', 'Capstan',
        'Pleamar', 'Oxbow', 'Garfio', 'Riptide', 'Timonel', 'Harpoon', 'Boreal', 'Shoalwater', 'Duna', 'Ravenport',
        'Centella', 'Slipway', 'Ventisca', 'Undertow', 'Maretazo', 'Bulkhead', 'Cormoran', 'Windward', 'Siroco', 'Leeshore',
        'Albatros', 'Keelhaul', 'Resaca', 'Foghorn', 'Trinquete', 'Copperhead', 'Bucanero', 'Saltmarsh', 'Ballenero', 'Ironside',
        'Estribor', 'Portside', 'Baliza', 'Frostbite', 'Gaviota', 'Longbow', 'Marinero', 'Tundra', 'Quilla', 'Blue Heron',
    ],

    // Names of their bases. The first ones are those that a new base gets.
    'bases' => ['Main Base', 'Base', 'Base', 'Alfa', 'Bravo', 'Fort', 'Nido', 'Dock 7', 'Puerto', 'Home', 'Atalaya', 'Haven', 'Cala', 'Bastion', 'Muelle', 'Point'],
];
