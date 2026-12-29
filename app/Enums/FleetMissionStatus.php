<?php

namespace OGame\Enums;

use OGame\Models\FleetMission;
use OGame\Services\PlayerService;

/**
 * Enum that represents the friendly status of a fleet mission for UI styling.
 */
enum FleetMissionStatus: string
{
    case Friendly = 'friendly';
    case Neutral = 'neutral';
    case Hostile = 'hostile';

    /**
     * How a fleet mission looks to the given player.
     */
    public static function forMission(FleetMission $mission, PlayerService $player): self
    {
        if ($mission->user_id == $player->getId()) {
            return self::Friendly;
        }

        return match ($mission->mission_type) {
            // Attack, joint attack, recon, destruction and missiles
            1, 2, 6, 9, 10 => self::Hostile,
            // Transport and joint defense
            3, 5 => self::Neutral,
            default => self::Friendly,
        };
    }
}
