<?php

namespace OGame\Enums;

use Illuminate\Support\Facades\Date;

/**
 * Why a player is not there, which everybody can see on the map: on vacation (v), away for a week (i)
 * or for four (I).
 */
enum Absence: string
{
    case Vacation = 'vacation';
    case Inactive = 'inactive';
    case LongInactive = 'long_inactive';

    /** Days without coming back after which a player counts as inactive. */
    public const int DAYS = 7;

    public const int LONG_DAYS = 28;

    /**
     * What matters the most to the others: nobody can attack a player on vacation, however long they have been away.
     *
     * @param int $seen when the player was last in the game
     */
    public static function of(int $seen, bool $isOnVacation): self|null
    {
        $days = ((int)Date::now()->timestamp - $seen) / 86400;

        return match (true) {
            $isOnVacation => self::Vacation,
            $days >= self::LONG_DAYS => self::LongInactive,
            $days >= self::DAYS => self::Inactive,
            default => null,
        };
    }
}
