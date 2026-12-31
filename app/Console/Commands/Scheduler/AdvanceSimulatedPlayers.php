<?php

namespace OGame\Console\Commands\Scheduler;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use OGame\Services\SimulatedPlayerService;

/**
 * Keeps the players run by the game alive.
 */
#[Description('Adds or removes players run by the game until there are as many as the settings ask for, and plays for the active ones.')]
#[Signature('ogamex:scheduler:advance-simulated-players')]
class AdvanceSimulatedPlayers extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SimulatedPlayerService $simulated): void
    {
        $simulated->maintain();
    }
}
