<?php

return [
    // Space Dock Building
    'space_dock' => [
        'name' => 'Dry Dock',
        'description' => 'Damaged fleets can be repaired in the Dry Dock.',
        'description_long' => 'The Dry Dock offers the possibility to repair ships destroyed in battle which left a damaged fleet behind. The repair time takes a maximum of 12 hours, but it takes at least 30 minutes until the ships can be put back into service.

Since the Dry Dock floats off the coast, it does not require a building plot.',
        'requirements' => 'Requires Naval Arsenal level 2',
        'field_consumption' => 'Does not consume building plots (floats off the coast)',

        // Space Dock Interface
        'wreck_field_section' => 'Damaged Fleet',
        'no_wreck_field' => 'No damaged fleet available at this location.',
        'wreck_field_info' => 'A damaged fleet is available containing ships that can be repaired.',
        'ships_available' => 'Ships available for repair: {count}',
        'repair_capacity' => 'Repair capacity based on Dry Dock level {level}',

        // Repair Actions
        'start_repair' => 'Start repairing damaged fleet',
        'repair_in_progress' => 'Repairs in progress',
        'repair_completed' => 'Repairs completed',
        'deploy_ships' => 'Deploy repaired ships',
        'burn_wreck_field' => 'Scuttle damaged fleet',

        // Repair Information
        'repair_time' => 'Estimated repair time: {time}',
        'repair_progress' => 'Repair progress: {progress}%',
        'completion_time' => 'Completion: {time}',
        'auto_deploy_warning' => 'Ships will be automatically deployed {hours} hours after repair completion if not manually deployed.',

        // Level Effects
        'level_effects' => [
            'repair_speed' => 'Repair speed increased by {bonus}%',
            'capacity_increase' => 'Maximum repairable ships increased',
        ],

        // Status Messages
        'status' => [
            'no_dock' => 'Dry Dock required to repair damaged fleets',
            'level_too_low' => 'Dry Dock level 1 required to repair damaged fleets',
            'no_wreck_field' => 'No damaged fleet available',
            'repairing' => 'Currently repairing damaged fleet',
            'ready_to_deploy' => 'Repairs completed, ships ready for deployment',
        ],
    ],

    // General Facilities Messages
    'actions' => [
        'build' => 'Build',
        'upgrade' => 'Upgrade to level {level}',
        'downgrade' => 'Downgrade to level {level}',
        'demolish' => 'Demolish',
        'cancel' => 'Cancel',
    ],

    // Requirements
    'requirements' => [
        'met' => 'Requirements met',
        'not_met' => 'Requirements not met',
        'research' => 'Research: {requirement}',
        'building' => 'Building: {requirement} level {level}',
    ],

    // Resources
    'cost' => [
        'metal' => 'Materials: {amount}',
        'crystal' => 'Components: {amount}',
        'deuterium' => 'Fuel: {amount}',
        'energy' => 'Electricity: {amount}',
        'dark_matter' => 'Influence: {amount}',
        'total' => 'Total cost: {amount}',
    ],

    // Time
    'construction_time' => 'Construction time: {time}',
    'upgrade_time' => 'Upgrade time: {time}',
];
