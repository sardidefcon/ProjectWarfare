<?php

namespace OGame\Http\Controllers\Admin;

use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use OGame\Factories\PlayerServiceFactory;
use OGame\Http\Controllers\OGameController;
use OGame\Models\Ban;
use OGame\Models\FleetMission;
use OGame\Models\User;
use OGame\Services\AccountWatchService;
use OGame\Services\AdminStateService;
use OGame\Services\FleetMissionService;
use OGame\Services\SettingsService;
use RuntimeException;
use Throwable;

class ServerAdministrationController extends OGameController
{
    /**
     * Shows what needs attention on the server: accounts, bans and missions.
     *
     * @throws Exception
     */
    public function index(AdminStateService $state): View
    {
        return view('ingame.base')->with(['page' => 'admin', 'screen' => 'server', 'state' => $state->page('server')]);
    }

    /**
     * Saves the server-wide attack block end time.
     */
    public function saveAttackBlock(Request $request): RedirectResponse
    {
        $request->validate([
            'attack_block_until_date' => ['nullable', 'date_format:Y-m-d'],
            'attack_block_until_time' => ['nullable', 'date_format:H:i'],
            'attack_block_until' => ['nullable', 'string', 'max:32'],
            'clear_attack_block' => ['nullable', 'boolean'],
        ]);

        $settingsService = resolve(SettingsService::class);
        $untilInput = $this->attackBlockUntilInput($request);

        if ($request->boolean('clear_attack_block') || empty($untilInput)) {
            $settingsService->set('attack_block_until', 0);

            return redirect()->route('admin.server-administration.index')
                ->with('status', __('t_admin.done.attack_block_cleared'));
        }

        $until = $this->parseAttackBlockUntil((string) $untilInput);
        if ($until === null) {
            return redirect()->route('admin.server-administration.index')
                ->with('error', __('t_admin.done.attack_block_format'));
        }

        if ($until->timestamp <= time()) {
            $settingsService->set('attack_block_until', 0);

            return redirect()->route('admin.server-administration.index')
                ->with('error', __('t_admin.done.attack_block_past'));
        }

        $settingsService->set('attack_block_until', (int) $until->timestamp);

        return redirect()->route('admin.server-administration.index')
            ->with('status', __('t_admin.done.attack_block_saved'));
    }

    /**
     * Returns the attack block end value from the date/time picker fields or legacy single field.
     */
    private function attackBlockUntilInput(Request $request): string
    {
        $date = (string) $request->input('attack_block_until_date', '');
        $time = (string) $request->input('attack_block_until_time', '');

        if ($date !== '' || $time !== '') {
            return trim($date . ' ' . ($time !== '' ? $time : '00:00'));
        }

        return (string) $request->input('attack_block_until', '');
    }

    /**
     * Parses the attack block end time from the admin form.
     */
    private function parseAttackBlockUntil(string $value): Carbon|null
    {
        foreach (['d.m.Y H:i:s', 'd.m.Y H:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i'] as $format) {
            try {
                $parsed = Date::createFromFormat($format, $value);
                if ($parsed !== false) {
                    return $parsed;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * Saves bot detection threshold settings.
     */
    public function saveDetectionSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'bot_detection_lookback_days'               => ['required', 'integer', 'min:1', 'max:90'],
            'bot_detection_active_hours'                => ['required', 'integer', 'min:1', 'max:24'],
            'bot_detection_missions_per_slot_per_day'   => ['required', 'integer', 'min:1'],
            'bot_detection_min_missions_floor'          => ['required', 'integer', 'min:0'],
            'bot_detection_expedition_gap_seconds'      => ['required', 'integer', 'min:1'],
            'bot_detection_expedition_min_occurrences'  => ['required', 'integer', 'min:1'],
            'bot_detection_attack_reaction_seconds'     => ['required', 'integer', 'min:1'],
            'bot_detection_attack_reaction_min_occurrences' => ['required', 'integer', 'min:1'],
        ], [], __('t_admin.fields'));

        $settingsService = resolve(SettingsService::class);

        foreach ($request->only([
            'bot_detection_lookback_days',
            'bot_detection_active_hours',
            'bot_detection_missions_per_slot_per_day',
            'bot_detection_min_missions_floor',
            'bot_detection_expedition_gap_seconds',
            'bot_detection_expedition_min_occurrences',
            'bot_detection_attack_reaction_seconds',
            'bot_detection_attack_reaction_min_occurrences',
        ]) as $key => $value) {
            $settingsService->set($key, (string) $value);
        }

        resolve(AccountWatchService::class)->forget();

        return redirect()->route('admin.server-administration.index')
            ->with('status', __('t_admin.done.saved'));
    }

    /**
     * Puts a shared address or a suspicious account aside. It stays that way until somebody resets the setting.
     */
    public function dismiss(Request $request, AccountWatchService $watch): RedirectResponse
    {
        $request->validate([
            'type'  => ['required', 'string', 'in:shared_ip,bot_suspect'],
            'value' => ['required', 'string'],
        ]);

        $watch->dismiss($request->input('type') === 'shared_ip', $request->input('value'));

        return redirect()->route('admin.server-administration.index')
            ->with('status', __('t_admin.done.dismissed'));
    }

    /**
     * Forgets what was found, so that it is looked up again.
     */
    public function clearCache(AccountWatchService $watch): RedirectResponse
    {
        $watch->forget();

        return redirect()->route('admin.server-administration.index')
            ->with('status', __('t_admin.done.looked_again'));
    }

    /**
     * Saves the stuck-mission display settings.
     */
    public function saveStuckMissionSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'stuck_missions_min_overdue_hours' => ['required', 'integer', 'min:0', 'max:720'],
        ], [], __('t_admin.fields'));

        resolve(SettingsService::class)->set(
            'stuck_missions_min_overdue_hours',
            (string) $request->input('stuck_missions_min_overdue_hours')
        );

        return redirect()->route('admin.server-administration.index')
            ->with('status', __('t_admin.done.saved'));
    }

    /**
     * Attempts to process a single overdue mission through the normal mission pipeline.
     */
    public function processStuckMission(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mission_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $message = '';

            DB::transaction(function () use ($validated, &$message) {
                /** @var FleetMission|null $mission */
                $mission = FleetMission::query()
                    ->where('id', $validated['mission_id'])
                    ->where('processed', 0)
                    ->where('canceled', 0)
                    ->lockForUpdate()
                    ->first();

                if ($mission === null) {
                    throw new RuntimeException(__('t_admin.done.mission_over'));
                }

                $player = resolve(PlayerServiceFactory::class)->make($mission->user_id, true);
                $fleetMissionService = resolve(FleetMissionService::class, ['player' => $player]);
                $fleetMissionService->updateMission($mission);

                $mission->refresh();
                if (!$mission->processed) {
                    throw new RuntimeException(__('t_admin.done.mission_remains'));
                }

                $message = __('t_admin.done.processed', ['id' => $mission->id]);
            });

            return redirect()->route('admin.server-administration.index')
                ->with('status', $message);
        } catch (Throwable $e) {
            return redirect()->route('admin.server-administration.index')
                ->with('error', __('t_admin.done.not_processed', ['id' => $validated['mission_id'], 'reason' => $e->getMessage()]));
        }
    }

    /**
     * Recovers a stuck mission by crediting its fleet and cargo to the player's first planet.
     */
    public function recoverStuckMissionToHomeworld(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mission_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $message = '';

            DB::transaction(function () use ($validated, &$message) {
                /** @var FleetMission|null $mission */
                $mission = FleetMission::query()
                    ->where('id', $validated['mission_id'])
                    ->where('processed', 0)
                    ->where('canceled', 0)
                    ->lockForUpdate()
                    ->first();

                if ($mission === null) {
                    throw new RuntimeException(__('t_admin.done.mission_over'));
                }

                $player = resolve(PlayerServiceFactory::class)->make($mission->user_id, true);
                $homeworld = $player->planets->first();
                if ($homeworld === null) {
                    throw new RuntimeException(__('t_admin.done.no_main_base'));
                }

                $fleetMissionService = resolve(FleetMissionService::class, ['player' => $player]);
                $homeworld->addUnits($fleetMissionService->getFleetUnits($mission));

                $resources = $fleetMissionService->getResources($mission);
                if ($resources->any()) {
                    $homeworld->addResources($resources);
                }

                $mission->processed = 1;
                $mission->save();

                $message = __('t_admin.done.recovered', ['id' => $mission->id, 'place' => $homeworld->getPlanetCoordinates()->asString()]);
            });

            return redirect()->route('admin.server-administration.index')
                ->with('status', $message);
        } catch (Throwable $e) {
            return redirect()->route('admin.server-administration.index')
                ->with('error', __('t_admin.done.not_recovered', ['id' => $validated['mission_id'], 'reason' => $e->getMessage()]));
        }
    }

    /**
     * Bans a user.
     */
    public function ban(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => ['required', 'string', 'exists:users,username'],
            'reason'   => ['required', 'string', 'max:1000'],
            'duration' => ['required', 'in:86400,259200,604800,2592000,permanent'],
        ], [], __('t_admin.fields'));

        /** @var User $user */
        $user = User::where('username', $request->input('username'))->firstOrFail();

        if ($user->hasRole('admin')) {
            return redirect()->route('admin.server-administration.index')
                ->with('error', __('t_admin.done.ban_admin'));
        }

        $bannedUntil = null;

        if ($request->input('duration') !== 'permanent') {
            $bannedUntil = now()->addSeconds((int) $request->input('duration'));
        }

        Ban::create([
            'user_id'      => $user->id,
            'reason'       => $request->input('reason'),
            'banned_until' => $bannedUntil,
            'canceled'     => false,
        ]);

        // Temporary bans activate vacation mode so the account is protected while the
        // player is away. Permanent bans do not — the account is forfeit anyway.
        // This bypasses canActivateVacationMode() (which blocks when fleets are in transit)
        // — bans take precedence. Fleets already in transit will still complete.
        // Vacation mode persists after unban; the player must disable it manually.
        if ($bannedUntil !== null) {
            $playerService = resolve(PlayerServiceFactory::class)->make($user->id);
            $playerService->activateVacationMode();
        }

        return redirect()->route('admin.server-administration.index')
            ->with('status', __('t_admin.done.banned', ['name' => $user->username]));
    }

    /**
     * Unbans a user by canceling their active ban record.
     */
    public function unban(Request $request): RedirectResponse
    {
        $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        /** @var User $user */
        $user = User::findOrFail($request->input('user_id'));

        $activeBan = $user->currentBan();
        if ($activeBan) {
            $activeBan->update([
                'canceled'   => true,
                'canceled_at' => now(),
            ]);

            // Lift the 48h minimum-vacation restriction that was imposed by the ban
            // so the player can leave vacation mode immediately after being unbanned.
            // The vacation_mode flag itself is left ON — the player chooses when to
            // disable it; we only release the time-lock that the ban introduced.
            if ($user->vacation_mode && $user->vacation_mode_until !== null && now()->lessThan($user->vacation_mode_until)) {
                $user->vacation_mode_until = now();
                $user->save();
            }
        }

        return redirect()->route('admin.server-administration.index')
            ->with('status', __('t_admin.done.unbanned', ['name' => $user->username]));
    }
}
