<?php

namespace OGame\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use OGame\Models\Enums\PlanetType;
use OGame\Models\Planet;
use OGame\Models\User;

/**
 * Describes other players to the interface, always in the same way.
 */
class CommanderStateService
{
    /**
     * @param Collection<int, User>|BaseCollection<int, User> $users
     * @param array<int, int>|null $visible Players who let this one see whether they are online, or null for all
     * @return array<int, array<string, mixed>> By the id of the player
     */
    public function describe(Collection|BaseCollection $users, array|null $visible = null): array
    {
        $users = (new Collection($users->all()))->unique('id')->loadMissing(['alliance', 'highscore']);

        // The oldest base is the first one of the player.
        $homes = Planet::whereIn('user_id', $users->modelKeys())
            ->where('planet_type', PlanetType::Planet->value)
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'galaxy', 'system', 'planet'])
            ->keyBy('user_id');

        $commanders = [];
        foreach ($users as $user) {
            $home = $homes->get($user->id);
            $isVisible = $visible === null || in_array($user->id, $visible, true);

            $commanders[$user->id] = [
                'id' => $user->id,
                'name' => $user->username,
                'rank' => $user->highscore?->general_rank,
                'points' => (int)$user->highscore?->general,
                'alliance' => $user->alliance === null ? null : ['id' => $user->alliance->id, 'tag' => $user->alliance->alliance_tag],
                'home' => $home === null ? null : "{$home->galaxy}:{$home->system}:{$home->planet}",
                'vacation' => (bool)$user->vacation_mode,
                'online' => $isVisible ? $user->isOnline() : null,
                'seen' => $isVisible ? (int)$user->time : null,
            ];
        }

        return $commanders;
    }
}
