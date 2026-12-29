<?php

return [
    // Wreck Field Information and Status
    'wreck_field' => 'Damaged Fleet',
    'wreck_field_formed' => 'Damaged fleet has formed at coordinates {coordinates}',
    'wreck_field_expired' => 'Damaged fleet has expired',
    'wreck_field_burned' => 'Damaged fleet has been scuttled',

    // Wreck Field Conditions
    'formation_conditions' => 'A damaged fleet forms when at least {min_resources} resources are lost and at least {min_percentage}% of the defending fleet is destroyed.',
    'resources_lost' => 'Resources lost: {amount}',
    'fleet_percentage' => 'Fleet destroyed: {percentage}%',

    // Repair Information
    'repair_time' => 'Repair time',
    'repair_progress' => 'Repair progress',
    'repair_completed' => 'Repair completed',
    'repairs_underway' => 'Repairs underway',
    'repair_duration_min' => 'Minimum repair time: {minutes} minutes',
    'repair_duration_max' => 'Maximum repair time: {hours} hours',
    'repair_speed_bonus' => 'Dry Dock level {level} provides {bonus}% repair speed bonus',

    // Ships in Wreck Field
    'ships_in_wreck_field' => 'Ships in damaged fleet',
    'ship_type' => 'Ship type',
    'quantity' => 'Quantity',
    'repairable' => 'Repairable',
    'total_ships' => 'Total ships: {count}',

    // Actions
    'start_repairs' => 'Start repairs',
    'complete_repairs' => 'Complete repairs',
    'burn_wreck_field' => 'Scuttle damaged fleet',
    'cancel_repairs' => 'Cancel repairs',

    // Action Messages
    'repair_started' => 'Repairs have started. Completion time: {time}',
    'repairs_completed' => 'All repairs have been completed. Ships are ready for deployment.',
    'wreck_field_burned_success' => 'Damaged fleet has been successfully scuttled.',
    'cannot_repair' => 'This damaged fleet cannot be repaired.',
    'cannot_burn' => 'This damaged fleet cannot be scuttled while repairs are in progress.',

    // Galaxy View
    'wreck_field_icon' => 'WF',
    'wreck_field_tooltip' => 'Damaged Fleet ({time_remaining} remaining)',
    'click_to_repair' => 'Click to go to Dry Dock for repairs',
    'no_wreck_field' => 'No damaged fleet',

    // Space Dock Integration
    'space_dock_required' => 'Dry Dock level 1 is required to repair damaged fleets.',
    'space_dock_level' => 'Dry Dock level: {level}',
    'upgrade_space_dock' => 'Upgrade Dry Dock to repair more ships',
    'repair_capacity_reached' => 'Maximum repair capacity reached. Upgrade Dry Dock to increase capacity.',

    // Battle Reports
    'wreck_field_section' => 'Damaged Fleet Information',
    'ships_available_for_repair' => 'Ships available for repair: {count}',
    'wreck_field_resources' => 'Damaged fleet contains approximately {value} resources worth of ships.',

    // Admin Settings
    'settings_title' => 'Damaged Fleet Settings',
    'enabled_description' => 'Damaged fleets allow recovery of destroyed ships through the Dry Dock building. Ships can be repaired if the destruction meets certain criteria.',
    'percentage_setting' => 'Destroyed ships in damaged fleet:',
    'min_resources_setting' => 'Minimum destruction for damaged fleets:',
    'min_fleet_percentage_setting' => 'Minimum fleet destruction percentage:',
    'lifetime_setting' => 'Damaged fleet lifetime (hours):',
    'repair_max_time_setting' => 'Maximum repair time (hours):',
    'repair_min_time_setting' => 'Minimum repair time (minutes):',

    // Errors and Warnings
    'error_no_wreck_field' => 'No damaged fleet found at this location.',
    'error_not_owner' => 'You do not own this damaged fleet.',
    'error_already_repairing' => 'Repairs are already in progress.',
    'error_no_ships' => 'No ships available for repair.',
    'error_space_dock_required' => 'Dry Dock level 1 is required to repair damaged fleets.',
    'error_cannot_collect_late_added' => 'Ships added during ongoing repairs cannot be collected manually. You must wait until all repairs are automatically completed.',
    'warning_auto_return' => 'Repaired ships will be automatically returned to service {hours} hours after repair completion.',

    // Time Remaining
    'time_remaining' => '{hours}h {minutes}m remaining',
    'expires_soon' => 'Expires soon',
    'repair_time_remaining' => 'Repair completion: {time}',

    // Status Messages
    'status_active' => 'Active',
    'status_repairing' => 'Repairing',
    'status_completed' => 'Completed',
    'status_burned' => 'Burned',
    'status_expired' => 'Expired',

    // Action Results
    'repairs_started' => 'Repairs started successfully',
    'all_ships_deployed' => 'All ships have been put back into service',
    'no_ships_ready' => 'No ships ready for collection',
    'repairs_not_started' => 'Repairs have not been started yet',
];
