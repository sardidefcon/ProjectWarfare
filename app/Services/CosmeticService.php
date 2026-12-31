<?php

namespace OGame\Services;

use Exception;
use OGame\Models\User;
use OGame\Models\UserCosmetic;

/**
 * What players win to show to others: portraits, frames, titles, emblems and flags. It never changes the game.
 */
class CosmeticService
{
    /**
     * Columns of the player with what they are wearing.
     */
    public const array KINDS = ['avatar', 'frame', 'title', 'emblem', 'flag'];

    /**
     * Gives something to a player for good. Having it already changes nothing.
     */
    public function give(int $userId, string $kind, string $name): void
    {
        UserCosmetic::insertOrIgnore(['user_id' => $userId, 'kind' => $kind, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * What a player can wear, by kind. Everybody has the first portraits.
     *
     * @return array<string, array<int, string>>
     */
    public function owned(int $userId): array
    {
        $won = UserCosmetic::where('user_id', $userId)->get()->groupBy('kind');

        $owned = [];
        foreach (self::KINDS as $kind) {
            // In the order of the list, and only what still exists.
            $owned[$kind] = array_values(array_intersect(config("cosmetics.{$kind}"), $won->get($kind)?->pluck('name')->all() ?? []));
        }
        $owned['avatar'] = [...config('avatars'), ...$owned['avatar']];

        return $owned;
    }

    /**
     * Puts something on, or takes it off without a name. There is always a portrait.
     *
     * @throws Exception
     */
    public function wear(User $user, string $kind, string|null $name): void
    {
        if ($name === null ? $kind === 'avatar' : !in_array($name, $this->owned($user->id)[$kind], true)) {
            throw new Exception(__('t_interface.season.not_owned'));
        }

        $user->forceFill([$kind => $name])->save();
    }

    /**
     * What a player shows to the others.
     *
     * @return array<string, string|null>
     */
    public function look(User $user): array
    {
        return [
            'avatar' => $user->avatar,
            'frame' => $user->frame,
            'title' => $user->title,
            'emblem' => $user->emblem,
            'flag' => $user->flag,
        ];
    }
}
