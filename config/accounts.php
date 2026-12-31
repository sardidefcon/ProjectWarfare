<?php

/*
 * New accounts. These are the values of a normal server: they can be changed in the admin panel
 * (Server settings) and with the presets of config/presets.php.
 */

return [
    // Whether players have to confirm their email address. The server must be able to send emails.
    'confirm_email' => 0,

    // Hours that they can play before they have to confirm it, or 0 to ask for it right away.
    'confirm_email_hours' => 24,

    // Accounts that can be created from one address of the Internet in a day, or 0 for any number.
    'registrations_per_address' => 0,
];
