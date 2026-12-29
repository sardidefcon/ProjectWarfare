<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Outgame / Landing page - English
    |--------------------------------------------------------------------------
    */

    // Login form
    'login' => [
        'page_title'     => config('app.name').' - Modern naval strategy',
        'btn'            => 'Log in',
        'email_label'    => 'Email address',
        'password_label' => 'Password',
        'submit'         => 'Log in',
    ],

    // Registration form
    'register' => [
        'btn'            => 'Create account',
        'email_label'    => 'Email address',
        'password_label' => 'Password',
        'password_hint'  => 'At least 8 characters.',
        'terms_html'     => 'By creating an account you accept the <a data-dialog href=":terms">T&amp;Cs</a> and the <a data-dialog href=":privacy">Privacy Policy</a>.',
        'submit'         => 'Create account',
    ],

    // Home page content
    'home' => [
        'title'            => 'Modern naval strategy in your browser',
        'description'      => 'Build your bases, develop your technology and send your fleet to fight other players for control of the sea.',
        'meta_description' => 'A browser strategy game of modern naval warfare: build bases, develop technology and command your fleet.',
        'bases_title'      => 'Build your bases',
        'bases_text'       => 'Produce materials, components and fuel, and raise coastal defenses to protect them.',
        'arsenal_title'    => 'Arm your navy',
        'arsenal_text'     => 'From patrol boats to a supercarrier: every ship has its role and its price.',
        'fleet_title'      => 'Send your fleet',
        'fleet_text'       => 'Scout, transport, salvage and attack across the continents of the world.',
        'close'            => 'Close',
        'load_error'       => 'This page could not be loaded. Please try again.',
    ],

    // Footer
    'footer' => [
        'legal'          => 'Legal',
        'privacy_policy' => 'Privacy Policy',
        'terms'          => 'T&Cs',
        'contact'        => 'Contact',
        'rules'          => 'Rules',
        'copyright'      => '© '.config('app.name').'. All rights reserved.',
    ],

    // Universe selection characteristics tooltip texts
    'universe_characteristics' => [
        'fleet_speed'     => 'Fleet Speed: the higher the value, the less time you have left to react to an attack.',
        'economy_speed'   => 'Economy Speed: the higher the value, the faster constructions and research will be completed and resources gathered.',
        'debris_ships'    => 'Some of the ships destroyed in battle will become wreckage.',
        'debris_defence'  => 'Some of the defensive structures destroyed in battle will become wreckage.',
        'dark_matter_gift' => 'You will receive Influence as a reward for confirming your email address.',
        'aks_on'          => 'Alliance battle system activated',
        'planet_fields'   => 'The maximum amount of building slots has been increased.',
        'wreckfield'      => 'Dry Dock activated: some destroyed ships can be restored using the Dry Dock.',
        'universe_big'    => 'Number of Continents in the World',
    ],
];
