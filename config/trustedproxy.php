<?php

return [
    // Addresses of the proxies in front of the server, separated by commas, or * for any. Without them,
    // all players behind a proxy seem to have the same address.
    'proxies' => env('TRUSTED_PROXIES'),
];
