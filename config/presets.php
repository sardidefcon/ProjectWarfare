<?php

/*
 * Settings of special servers. "php artisan ogamex:admin:preset <name>" saves them in the database of
 * that server only. Everything can still be changed afterwards in the admin panel (Server settings).
 */

return [
    // The closed beta: the whole game in two weeks, with few players.
    'beta' => [
        'economy_speed' => 5,
        'research_speed' => 5,
        'fleet_speed_war' => 5,
        'fleet_speed_holding' => 5,
        'fleet_speed_peaceful' => 5,

        // Influence cannot be bought yet. It is enough for the season pass, with plenty to spare.
        'dark_matter_bonus' => 50000,

        // Of the 9,000 merits that two weeks give at most, the 40 levels need 6,000. It is the same
        // share as in a normal season: 24,000 of 36,000 in eight weeks.
        'season_days' => 14,
        'season_merits_per_level' => 150,

        // Each climate and each type of great installation is there. New players start on the two
        // temperate continents, which have 500 locations.
        'number_of_galaxies' => 4,
        'systems_per_galaxy' => 25,

        // Run by the game, to be attacked and looted. The scheduler creates them within minutes.
        'simulated_players' => 60,

        'confirm_email' => 1,
        'confirm_email_hours' => 24,
        'registrations_per_address' => 5,
    ],
];
