<?php

namespace OGame\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use OGame\Models\BuddyRequest;
use OGame\Models\Enums\PlanetType;
use OGame\Models\IgnoredPlayer;
use OGame\Models\Planet;
use OGame\Models\User;

/**
 * Describes other players to the interface, always in the same way.
 */
class CommanderStateService
{
    public function __construct(private BuddyService $buddies, private CosmeticService $cosmetics, private SettingsService $settings)
    {
    }

    /**
     * Adds what each player is to this one: a comrade, ignored or just another player.
     *
     * @param array<int, array<string, mixed>> $commanders By the id of the player
     * @return array<int, array<string, mixed>>
     */
    public function relate(array $commanders, int $userId): array
    {
        $comrades = $this->buddies->getBuddies($userId)
            ->map(fn (BuddyRequest $request): int => $request->sender_user_id === $userId ? $request->receiver_user_id : $request->sender_user_id)
            ->all();
        $ignored = $this->buddies->getIgnoredPlayers($userId)->map(fn (IgnoredPlayer $entry): int => $entry->ignored_user_id)->all();

        return array_map(fn (array $commander): array => [
            ...$commander,
            'relation' => in_array($commander['id'], $comrades, true) ? 'comrade' : (in_array($commander['id'], $ignored, true) ? 'ignored' : 'other'),
        ], $commanders);
    }

    /**
     * @param Collection<int, User>|BaseCollection<int, User> $users
     * @param array<int, int>|null $visible Players who let this one see whether they are online, or null for all
     * @return array<int, array<string, mixed>> By the id of the player
     */
    public function describe(Collection|BaseCollection $users, array|null $visible = null): array
    {
        $users = (new Collection($users->all()))->unique('id')->loadMissing(['alliance', 'highscore', 'simulation']);

        // The oldest base is the first one of the player.
        $homes = Planet::whereIn('user_id', $users->modelKeys())
            ->where('planet_type', PlanetType::Planet->value)
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'galaxy', 'system', 'planet'])
            ->keyBy('user_id');

        $isMarked = $this->settings->simulatedPlayersMarked();
        $commanders = [];
        foreach ($users as $user) {
            $home = $homes->get($user->id);
            $isVisible = $visible === null || in_array($user->id, $visible, true);

            $commanders[$user->id] = [
                'id' => $user->id,
                'name' => $user->username,
                'look' => $this->cosmetics->look($user),
                'rank' => $user->highscore?->general_rank,
                'points' => (int)$user->highscore?->general,
                'alliance' => $user->alliance === null ? null : ['id' => $user->alliance->id, 'tag' => $user->alliance->alliance_tag],
                'home' => $home === null ? null : "{$home->galaxy}:{$home->system}:{$home->planet}",
                'absence' => $user->absence()?->value,
                // Nobody would answer. Whether they are told why depends on the settings.
                'reachable' => !$user->isSimulated(),
                'simulated' => $isMarked && $user->isSimulated(),
                'online' => $isVisible ? $user->isOnline() : null,
                'seen' => $isVisible ? (int)$user->time : null,
            ];
        }

        return $commanders;
    }
}
