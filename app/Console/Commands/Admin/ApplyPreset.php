<?php

namespace OGame\Console\Commands\Admin;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use OGame\Enums\InstallationType;
use OGame\Models\Installation;
use OGame\Models\Planet;
use OGame\Services\InstallationPlacementService;
use OGame\Services\SeasonService;
use OGame\Services\SettingsService;
use Throwable;

/**
 * Prepares a special server, such as the beta, with the settings of config/presets.php.
 */
#[Description('Save the settings of a special server, such as the beta')]
#[Signature('ogamex:admin:preset {name : One of config/presets.php} {--starts= : First day of the season, such as 2027-01-15. Without it, today or the one it already has}')]
class ApplyPreset extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SettingsService $settings, SeasonService $seasons, InstallationPlacementService $placement): int
    {
        $name = (string)$this->argument('name');
        $preset = config("presets.{$name}");
        if (!is_array($preset)) {
            $this->error("There is no preset called {$name}. Choose one of: " . implode(', ', array_keys(config('presets'))) . '.');
            return 1;
        }

        try {
            $starts = Date::parse($this->option('starts') ?? 'today');
        } catch (Throwable) {
            $this->error('That is not a date. Write it like 2027-01-15.');
            return 1;
        }

        $continents = $preset['number_of_galaxies'] ?? $settings->numberOfGalaxies();
        $regions = $preset['systems_per_galaxy'] ?? $settings->systemsPerGalaxy();
        if (Planet::where('galaxy', '>', $continents)->orWhere('system', '>', $regions)->exists()) {
            $this->error("There are bases outside a world of {$continents} continents and {$regions} regions. Apply the preset before anybody plays.");
            return 1;
        }
        $isNewSize = $continents !== $settings->numberOfGalaxies() || $regions !== $settings->systemsPerGalaxy();

        foreach ($preset as $key => $value) {
            $settings->set($key, $value);
        }
        // Applying it again does not move a season in progress.
        if ($this->option('starts') !== null || !$seasons->hasStart()) {
            $seasons->startOn($starts);
        }

        // The mix of installations is only right for the size that the world had when they were placed.
        if ($isNewSize) {
            $placement->restart();
        }
        $placement->maintain();

        $this->table(['Setting', 'Value'], array_map(fn (string $key, int|string $value): array => [$key, $value], array_keys($preset), $preset));
        $this->table(['Installation', 'Regions'], array_map(
            fn (InstallationType $type): array => [$type->value, Installation::where('type', $type)->count()],
            InstallationType::cases(),
        ));
        $season = $seasons->shown();
        $this->info('Season ' . $season . ': from ' . Date::createFromTimestamp($seasons->startOf($season))->toDateString() . ' to ' . Date::createFromTimestamp($seasons->endOf($season))->toDateString() . '.');

        return 0;
    }
}
