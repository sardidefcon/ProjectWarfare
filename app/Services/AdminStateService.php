<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Facades\Date;
use OGame\GameObjects\Models\Abstracts\GameObject;
use OGame\Models\Ban;

/**
 * Describes the administration of the server to the interface.
 */
class AdminStateService
{
    /** Its pages, by the route that leads there. */
    public const array SCREENS = [
        'shortcuts' => 'admin.developershortcuts.index',
        'settings' => 'admin.serversettings.index',
        'fleets' => 'admin.fleettiming.index',
        'rules' => 'admin.rules.index',
        'server' => 'admin.server-administration.index',
    ];

    private const array ORDERS = [
        'save-settings' => 'admin.serversettings.update',
        'save-rules' => 'admin.rules.update',
        'arrive' => 'admin.fleettiming.fast-forward',
        'arrive-all' => 'admin.fleettiming.fast-forward-all',
        'hurry' => 'admin.fleettiming.reduce',
        'ban' => 'admin.server-administration.ban',
        'unban' => 'admin.server-administration.unban',
        'save-detection' => 'admin.server-administration.detection-settings',
        'dismiss' => 'admin.server-administration.dismiss',
        'look-again' => 'admin.server-administration.clear-cache',
        'attack-block' => 'admin.server-administration.attack-block',
        'save-stuck' => 'admin.server-administration.stuck-missions.settings',
        'process' => 'admin.server-administration.stuck-missions.process',
        'recover' => 'admin.server-administration.stuck-missions.recover-homeworld',
        'change-base' => 'admin.developershortcuts.update',
        'resources' => 'admin.developershortcuts.update-resources',
        'places' => 'admin.developershortcuts.create-at-coords',
        'wreckage' => 'admin.developershortcuts.create-debris',
        'influence' => 'admin.developershortcuts.update-dark-matter',
        'impersonate' => 'admin.developershortcuts.impersonate',
    ];

    public function __construct(
        private InterfaceStateService $interface,
        private SettingsService $settings,
        private ServerSettingsFormService $form,
        private AdminMissionService $missions,
        private AccountWatchService $watch,
        private PlayerService $player,
    ) {
    }

    /**
     * @param string $screen one of SCREENS
     * @param int $userId only the fleets of this player, or 0 for all
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(string $screen, int $userId = 0, int $page = 1): array
    {
        return [
            ...$this->interface->frame(),
            'admin' => [
                'screen' => $screen,
                'screens' => array_map(fn (string $route): string => route($route), self::SCREENS),
                'orders' => array_map(fn (string $route): string => route($route), self::ORDERS),
                'text' => __('t_admin'),
                ...match ($screen) {
                    'settings' => ['sections' => $this->form->sections()],
                    'rules' => ['texts' => $this->texts()],
                    'fleets' => $this->missions->running($userId, $page),
                    'server' => $this->server(),
                    default => $this->shortcuts(),
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function texts(): array
    {
        return [
            'rules_content' => $this->settings->rulesContent(),
            'legal_content' => $this->settings->legalContent(),
            'privacy_policy_content' => $this->settings->privacyPolicyContent(),
            'terms_content' => $this->settings->termsContent(),
            'contact_content' => $this->settings->contactContent(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function server(): array
    {
        $blockedUntil = (int)$this->settings->get('attack_block_until', 0);
        $isBlocked = $blockedUntil > now()->timestamp;
        $isActive = fn (Ban $ban): bool => !$ban->canceled && ($ban->banned_until === null || $ban->banned_until->isFuture());

        return [
            // The date is written in the time of the server, so it is also shown that way.
            'attackBlock' => [
                'until' => $isBlocked ? $blockedUntil : null,
                'date' => $isBlocked ? Date::createFromTimestamp($blockedUntil, config('app.timezone'))->format('Y-m-d') : '',
                'time' => $isBlocked ? Date::createFromTimestamp($blockedUntil, config('app.timezone'))->format('H:i') : '',
                'now' => now()->format('H:i'),
            ],
            'shared' => $this->watch->sharedAddresses(),
            'suspects' => $this->watch->suspects(),
            'dismissed' => $this->watch->dismissedCount(),
            'detection' => $this->watch->settings(),
            'stuck' => $this->missions->stuck(),
            'hoursLate' => $this->missions->hoursLate(),
            // Those that count right now, and then the latest of the others.
            'bans' => Ban::with('user')->latest()->latest('id')
                ->where(fn ($query) => $query->where('canceled', false)->where(fn ($query) => $query->whereNull('banned_until')->orWhere('banned_until', '>', now())))
                ->get()
                ->merge(Ban::with('user')->latest()->latest('id')->limit(30)->get())
                ->map(fn (Ban $ban): array => [
                    'id' => $ban->id,
                    'userId' => $ban->user_id,
                    'player' => $ban->user->username,
                    'reason' => $ban->reason,
                    'since' => $ban->created_at?->timestamp,
                    'until' => $ban->banned_until?->timestamp,
                    'canceled' => $ban->canceled,
                    'active' => $isActive($ban),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * What can be changed about the current base and its player, and how it is now.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    private function shortcuts(): array
    {
        $base = $this->player->planets->current();
        $coordinates = $base->getPlanetCoordinates();
        $list = fn (array $objects, callable $amount): array => array_map(fn (GameObject $object): array => [
            'id' => $object->id,
            'object' => $object->machine_name,
            'name' => $object->title,
            'amount' => $amount($object),
        ], array_values($objects));

        return [
            'at' => ['galaxy' => $coordinates->galaxy, 'system' => $coordinates->system, 'position' => $coordinates->position],
            'expeditionPosition' => $this->settings->expeditionPosition(),
            'units' => $list(ObjectService::getUnitObjects(), fn (GameObject $unit): int => $base->getObjectAmount($unit->machine_name)),
            'buildings' => $list([...ObjectService::getBuildingObjects(), ...ObjectService::getStationObjects()], fn (GameObject $building): int => $base->getObjectLevel($building->machine_name)),
            'research' => $list(ObjectService::getResearchObjects(), fn (GameObject $research): int => $this->player->getResearchLevel($research->machine_name)),
            'freeClasses' => (bool)$this->settings->get('dev_free_class_changes', 0),
        ];
    }
}
