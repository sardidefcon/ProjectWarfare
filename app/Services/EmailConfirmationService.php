<?php

namespace OGame\Services;

use OGame\Models\User;

/**
 * On some servers players have to confirm their email address. They can play for some hours before that.
 */
class EmailConfirmationService
{
    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * Until when a player can play without confirming the address, or null if there is nothing to confirm.
     */
    public function deadline(User $user): int|null
    {
        // Administrators have to be able to come in and repair the emails.
        if (!$this->settings->confirmEmailOn() || $user->hasVerifiedEmail() || $user->hasRole('admin')) {
            return null;
        }

        return (int)$user->created_at?->timestamp + $this->settings->confirmEmailHours() * 3600;
    }

    public function isOverdue(User $user): bool
    {
        $deadline = $this->deadline($user);

        return $deadline !== null && $deadline <= now()->timestamp;
    }
}
