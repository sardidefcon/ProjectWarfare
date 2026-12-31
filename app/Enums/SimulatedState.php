<?php

namespace OGame\Enums;

/**
 * What a player run by the game pretends to be. It never changes.
 */
enum SimulatedState: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case LongInactive = 'long_inactive';
    case Vacation = 'vacation';

    /**
     * Least and most days since the player was last seen.
     *
     * @return array{int, int}
     */
    public function daysAway(): array
    {
        return match ($this) {
            self::Active => [0, 0],
            self::Inactive => [Absence::DAYS + 1, Absence::LONG_DAYS - 2],
            self::LongInactive => [Absence::LONG_DAYS + 2, Absence::LONG_DAYS + 60],
            self::Vacation => [1, Absence::DAYS - 2],
        };
    }
}
