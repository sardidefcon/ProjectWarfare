<?php

return [
    'planet' => [
        'destroyed' => 'Destroyed Base',
    ],
    'climate' => [
        'temperate' => [
            'name' => 'Temperate',
            'description' => 'Temperate continent. The land is easy to build on, with labour and infrastructure close at hand.',
        ],
        'arid' => [
            'name' => 'Arid',
            'description' => 'Arid continent. Vast oil fields and long hours of sunshine, but the lack of water and the dust hold back the electronics industry.',
        ],
        'arctic' => [
            'name' => 'Arctic',
            'description' => 'Arctic continent. Rich in rare earths for the electronics industry, but the polar night limits solar power and facilities need heating.',
        ],
        'effect' => [
            'fuel' => 'Fuel',
            'components' => 'Components',
            'solar' => 'Solar power',
            'consumption' => 'Electricity consumption',
            'space' => 'Building plots',
        ],
        'summary' => ':name climate, :min to :max°C · :effects',
    ],
    'map' => [
        'title' => 'Region map',
        'west' => 'Show the western half',
        'east' => 'Show the eastern half',
        'close' => 'Close',
        'stage' => [
            'free' => 'Free',
            'camp' => 'Newly established',
            'developing' => 'Under development',
            'complete' => 'Fully developed',
        ],
        'relation' => [
            'own' => 'Your base',
            'ally' => 'Ally',
            'neutral' => 'Neutral',
        ],
    ],
    'mission' => [
        'colonize' => [
            'name' => 'Establish Base',
            'no_ship' => 'It is not possible to establish a base without an Amphibious Assault Ship.'
        ]
    ],

    // ── discovery ──
    'discovery' => [
        'locked' => 'You haven\'t unlocked the research for discovery missions yet.\\n',
    ],
];
