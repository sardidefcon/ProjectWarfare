<?php

namespace Tests\Traits;

use OGame\Enums\Officer;
use OGame\Models\UserOfficer;
use OGame\Services\OfficerService;

/**
 * Gives officers to the current user without paying for them.
 */
trait HiresOfficers
{
    protected function hireOfficers(Officer ...$officers): void
    {
        foreach ($officers as $officer) {
            UserOfficer::updateOrCreate(['user_id' => $this->currentUserId, 'officer' => $officer->value], [
                'hired_from' => (int)now()->timestamp,
                'hired_until' => (int)now()->addYear()->timestamp,
            ]);
        }

        // Contracts are only read once.
        $this->app->forgetInstance(OfficerService::class);
    }
}
