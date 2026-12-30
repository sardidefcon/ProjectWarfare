<?php

namespace OGame\Console\Commands\Scheduler;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use OGame\Services\PlatformService;

/**
 * Moves the platforms of the pirates on, even if nobody is looking at the map.
 */
#[Description('Replaces the pirate platforms whose time is over and deals with the fleets that got to one.')]
#[Signature('ogamex:scheduler:advance-platforms')]
class AdvancePlatforms extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PlatformService $platforms): void
    {
        $platforms->maintain();
    }
}
