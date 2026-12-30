<?php

namespace OGame\Enums;

enum CharacterClass: int
{
    case COLLECTOR = 1;
    case GENERAL = 2;
    case DISCOVERER = 3;

    /**
     * Get the display name of the character class.
     */
    public function getName(): string
    {
        return match($this) {
            self::COLLECTOR => __('Industrialist'),
            self::GENERAL => __('Commodore'),
            self::DISCOVERER => __('Navigator'),
        };
    }

    /**
     * Get the machine name (CSS class) of the character class.
     */
    public function getMachineName(): string
    {
        return match($this) {
            self::COLLECTOR => 'miner',
            self::GENERAL => 'warrior',
            self::DISCOVERER => 'explorer',
        };
    }

    /**
     * Get the class-specific ship ID.
     */
    public function getClassShipId(): int
    {
        return match($this) {
            self::COLLECTOR => 217, // Crawler
            self::GENERAL => 218, // Reaper
            self::DISCOVERER => 219, // Pathfinder
        };
    }

    /**
     * Get the cost to change to this class (in Dark Matter).
     */
    public function getChangeCost(): int
    {
        return 500000;
    }
}
