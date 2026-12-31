<?php

namespace OGame\Services;

use OGame\Models\User;

/**
 * Keeps somebody from creating a lot of accounts from the same place.
 */
class RegistrationLimitService
{
    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * Whether too many accounts have been created from an address in the last day.
     */
    public function isReached(string $address): bool
    {
        $limit = $this->settings->registrationsPerAddress();
        if ($limit === 0) {
            return false;
        }

        $network = $this->network($address);

        return User::where('created_at', '>', now()->subDay())
            ->whereNotNull('register_ip')
            ->pluck('register_ip')
            ->filter(fn (string $other): bool => $this->network($other) === $network)
            ->count() >= $limit;
    }

    /**
     * With IPv6 each home has a whole network, which are the first 64 bits of the address.
     */
    private function network(string $address): string
    {
        $bytes = (string)inet_pton($address);

        return strlen($bytes) === 16 ? substr($bytes, 0, 8) : $bytes;
    }
}
