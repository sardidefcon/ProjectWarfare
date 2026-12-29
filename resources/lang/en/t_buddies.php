<?php

return [
    // Error messages
    'error' => [
        'cannot_send_to_self' => 'Cannot send comrade request to yourself.',
        'user_not_found' => 'User not found.',
        'cannot_send_to_admin' => 'Cannot send comrade requests to administrators.',
        'cannot_send_to_user' => 'Cannot send comrade request to this user.',
        'already_buddies' => 'You are already buddies with this user.',
        'request_exists' => 'A comrade request already exists between these users.',
        'request_not_found' => 'Comrade request not found.',
        'not_authorized_accept' => 'You are not authorized to accept this request.',
        'not_authorized_reject' => 'You are not authorized to reject this request.',
        'not_authorized_cancel' => 'You are not authorized to cancel this request.',
        'already_processed' => 'This request has already been processed.',
        'relationship_not_found' => 'Comrade relationship not found.',
        'cannot_ignore_self' => 'Cannot ignore yourself.',
        'already_ignored' => 'Player is already ignored.',
        'not_in_ignore_list' => 'Player is not in your ignored list.',
        'send_request_failed' => 'Failed to send comrade request.',
        'ignore_player_failed' => 'Failed to ignore player.',
        'delete_buddy_failed' => 'Failed to delete comrade',
        'search_too_short' => 'Too few characters! Please put in at least 2 characters.',
        'invalid_action' => 'Invalid action',
    ],

    // Success messages
    'success' => [
        'request_sent' => 'Comrade request sent successfully!',
        'request_cancelled' => 'Comrade request cancelled successfully.',
        'request_accepted' => 'Comrade request accepted!',
        'request_rejected' => 'Comrade request rejected',
        'request_accepted_symbol' => '✓ Comrade request accepted',
        'request_rejected_symbol' => '✗ Comrade request rejected',
        'buddy_deleted' => 'Comrade deleted successfully!',
        'player_ignored' => 'Player ignored successfully!',
        'player_unignored' => 'Player unignored successfully.',
    ],

    // UI labels and titles
    'ui' => [
        'page_title' => 'Buddies',
        'my_buddies' => 'My buddies',
        'ignored_players' => 'Ignored Players',
        'buddy_request' => 'comrade request',
        'buddy_request_title' => 'Comrade request',
        'buddy_request_to' => 'Comrade request to',
        'buddy_requests' => 'Comrade requests',
        'new_buddy_request' => 'New comrade request',
        'write_message' => 'Write message',
        'send_message' => 'Send message',
        'send' => 'send',
        'search_placeholder' => 'Search...',
        'no_buddies_found' => 'No buddies found',
        'no_buddy_requests' => 'You currently have no comrade requests.',
        'no_requests_sent' => 'You have not sent any comrade requests.',
        'no_ignored_players' => 'No ignored players',
        'requests_received' => 'requests received',
        'requests_sent' => 'requests sent',
        'new' => 'new',
        'new_label' => 'New',
        'from' => 'From:',
        'to' => 'To:',
        'online' => 'online',
        'status_on' => 'On',
        'status_off' => 'Off',
        'received_request_from' => 'You have received a new comrade request from',
        'buddy_request_to_player' => 'Comrade request to player',
        'ignore_player_title' => 'Ignore player',
    ],

    // Actions
    'action' => [
        'accept_request' => 'Accept comrade request',
        'reject_request' => 'Reject comrade request',
        'withdraw_request' => 'Withdraw comrade request',
        'delete_buddy' => 'Delete comrade',
        'confirm_delete_buddy' => 'Do you really want to delete your comrade',
        'add_as_buddy' => 'Add as comrade',
        'ignore_player' => 'Are you sure you want to ignore',
        'remove_from_ignore' => 'Remove from ignore list',
        'report_message' => 'Report this message to a game operator?',
    ],

    // Table headers
    'table' => [
        'id' => 'ID',
        'name' => 'Name',
        'points' => 'Points',
        'rank' => 'Rank',
        'alliance' => 'Alliance',
        'coords' => 'Coords',
        'actions' => 'Actions',
    ],

    // Common
    'common' => [
        'yes' => 'yes',
        'no' => 'No',
        'caution' => 'Caution',
    ],
];
