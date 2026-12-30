<?php

namespace OGame\Http\Controllers\Admin;

use Cache;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use OGame\Enums\Climate;
use OGame\Enums\ClimateEffect;
use OGame\Enums\HighscoreTypeEnum;
use OGame\GameConstants\UniverseConstants;
use OGame\Http\Controllers\OGameController;
use OGame\Models\Planet;
use OGame\Services\AdminStateService;
use OGame\Services\ClimateService;
use OGame\Services\ServerSettingsFormService;
use OGame\Services\SettingsService;
use OGame\Services\WorldSizeService;

class ServerSettingsController extends OGameController
{
    /**
     * Shows the settings of the server.
     *
     * @throws Exception
     */
    public function index(AdminStateService $state): View
    {
        return view('ingame.base')->with(['page' => 'admin', 'screen' => 'settings', 'state' => $state->page('settings')]);
    }

    /**
     * Updates the server settings.
     */
    public function update(SettingsService $settingsService, ServerSettingsFormService $form): RedirectResponse
    {
        $worldSize = $this->validateWorldSize($settingsService);
        $climateEffects = $this->validateClimateEffects();
        $form->save(request()->validate($form->rules(), [], __('t_admin.fields')));

        $settingsService->set('number_of_galaxies', $worldSize['number_of_galaxies']);
        $settingsService->set('systems_per_galaxy', $worldSize['systems_per_galaxy']);
        $expeditionPosition = $settingsService->expeditionPosition();
        $settingsService->set('positions_per_system', $worldSize['positions_per_system']);
        resolve(WorldSizeService::class)->moveExpeditionPosition($expeditionPosition, $settingsService->expeditionPosition());
        foreach ($climateEffects as $key => $percent) {
            $settingsService->set($key, $percent);
        }

        // Clear highscore cache when admin visibility setting changes
        $this->clearHighscoreCache();

        return redirect()->route('admin.serversettings.index')->with('success', __('t_admin.done.saved'));
    }

    /**
     * Validate the size of the world. It can't leave existing bases or fleets outside the map.
     *
     * @return array{number_of_galaxies: int, systems_per_galaxy: int, positions_per_system: int}
     */
    private function validateWorldSize(SettingsService $settingsService): array
    {
        $current = [
            'number_of_galaxies' => $settingsService->numberOfGalaxies(),
            'systems_per_galaxy' => $settingsService->systemsPerGalaxy(),
            'positions_per_system' => $settingsService->positionsPerSystem(),
        ];
        $size = [
            'number_of_galaxies' => (int)request('number_of_galaxies', $current['number_of_galaxies']),
            'systems_per_galaxy' => (int)request('systems_per_galaxy', $current['systems_per_galaxy']),
            'positions_per_system' => (int)request('positions_per_system', $current['positions_per_system']),
        ];

        $planets = Planet::query()->toBase()->selectRaw('MAX(galaxy) AS galaxy, MAX(`system`) AS `system`')->first();
        $highestPosition = resolve(WorldSizeService::class)->highestPositionInUse($settingsService->expeditionPosition());

        // What stays the same does not get in the way of saving the other settings.
        Validator::make($size, array_intersect_key([
            // Climates repeat in a fixed pattern, so the split is only fair for multiples of it.
            'number_of_galaxies' => ['integer', 'max:' . UniverseConstants::MAX_GALAXY_COUNT, 'multiple_of:' . count(config('climate.pattern')), 'min:' . max(1, (int)$planets?->galaxy)],
            'systems_per_galaxy' => ['integer', 'max:' . UniverseConstants::MAX_SYSTEM_COUNT, 'min:' . max(UniverseConstants::MIN_SYSTEM_COUNT, (int)$planets?->system)],
            'positions_per_system' => ['integer', 'max:' . UniverseConstants::MAX_PLANET_POSITION, 'min:' . max(UniverseConstants::MIN_POSITION_COUNT, $highestPosition)],
        ], array_diff_assoc($size, $current)), [], __('t_admin.fields'))->validate();

        return $size;
    }

    /**
     * Validate the climate effects that were submitted.
     *
     * @return array<string, int> percentages by setting key
     */
    private function validateClimateEffects(): array
    {
        $effects = [];
        $rules = [];
        $names = [];
        foreach (Climate::cases() as $climate) {
            foreach (ClimateEffect::cases() as $effect) {
                $key = ClimateService::settingKey($climate, $effect);
                if (request()->has($key)) {
                    $effects[$key] = request($key);
                    $rules[$key] = ['required', 'integer', 'min:-90', 'max:500'];
                    $names[$key] = $climate->getName() . ' - ' . $effect->getName();
                }
            }
        }

        return array_map(intval(...), Validator::make($effects, $rules, [], $names)->validate());
    }

    /**
     * Clear all highscore-related cache entries.
     */
    private function clearHighscoreCache(): void
    {
        // Clear player count cache for both admin visible states
        Cache::forget('highscore-player-count-0');
        Cache::forget('highscore-player-count-1');

        // Clear highscore list cache for all types and pages (up to 100 pages should cover most cases)
        foreach (HighscoreTypeEnum::cases() as $type) {
            for ($page = 1; $page <= 100; $page++) {
                Cache::forget(sprintf('highscores-%s-%d-0', $type->name, $page));
                Cache::forget(sprintf('highscores-%s-%d-1', $type->name, $page));
            }
        }
    }
}
