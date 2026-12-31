<?php

namespace OGame\Console\Commands\Admin;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use OGame\Enums\SimulatedState;
use OGame\Models\SimulatedPlayer;
use OGame\Services\SettingsService;
use OGame\Services\SimulatedPlayerService;

/**
 * Sets how many players run by the game there are, or shows them.
 */
#[Description('Set how many players run by the game there are (0 removes them all), or list them.')]
#[Signature('ogamex:simulated-players {amount? : How many there should be. Without it, nothing changes}')]
class SimulatedPlayers extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SimulatedPlayerService $simulated, SettingsService $settings): int
    {
        $amount = $this->argument('amount');
        if ($amount !== null) {
            $amount = filter_var($amount, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => SimulatedPlayerService::MOST]]);
            if ($amount === false) {
                $this->error('The amount has to be a number from 0 to ' . SimulatedPlayerService::MOST . '.');

                return self::FAILURE;
            }

            $settings->set('simulated_players', $amount);
            if (!$simulated->settle()) {
                $this->warn('They are being changed by another process. The scheduler will do the rest.');
            }
        }

        $players = SimulatedPlayer::with('user')->orderBy('state')->orderBy('level')->get();
        $this->table(['Name', 'State', 'Level'], $players->map(fn (SimulatedPlayer $player): array => [$player->user->username, $player->state->value, $player->level])->all());
        $this->info($players->count() . ' of ' . $settings->simulatedPlayers() . ' players: ' . implode(', ', array_map(
            fn (SimulatedState $state): string => $players->where('state', $state)->count() . ' ' . $state->value,
            SimulatedState::cases()
        )));
        if ($players->count() > $settings->simulatedPlayers()) {
            $this->warn('The ones left have fleets on their way. The scheduler removes them as soon as those are back.');
        } elseif ($players->count() < $settings->simulatedPlayers()) {
            $this->warn('There is no room for more on the map.');
        }

        return self::SUCCESS;
    }
}
