<?php

namespace OGame\Services;

use Illuminate\Support\Facades\Date;
use OGame\Models\User;

/**
 * Keeps much stronger players away from those who are starting, as in OGame. It depends on the points of both:
 * below a first limit, nobody with five times more can attack, and below a second one, nobody with ten times more.
 */
class NewbieProtectionService
{
    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * Whether the points of a player keep another one away.
     */
    public function covers(int $points, int $attackerPoints): bool
    {
        $ratio = $this->ratio($points);

        return $ratio !== null && $attackerPoints > $points * $ratio;
    }

    /**
     * Whether a player cannot be attacked, spied on or hit by missiles by another one.
     */
    public function isProtected(PlayerService $player, PlayerService $from): bool
    {
        return !$player->equals($from)
            && $this->canBeProtected($player->getUser())
            && $this->covers($player->getCachedGeneralScore(), $from->getCachedGeneralScore());
    }

    /**
     * Whether attacking a much stronger player costs the attacker their own protection.
     */
    public function isAtStake(PlayerService $attacker, PlayerService $target): bool
    {
        // Those who are away cannot answer, and those run by the game never do.
        return $this->settings->protectionLostDays() > 0
            && !$target->isInactive()
            && !$target->getUser()->isSimulated()
            && $this->isProtected($attacker, $target);
    }

    /**
     * Those who are away lose their protection until they come back. Players run by the game are there to be attacked.
     */
    public function canBeProtected(User $user): bool
    {
        return !$user->isInactive() && !$user->isOutlaw() && !$user->isSimulated();
    }

    /**
     * Has to be called with each attack that starts.
     */
    public function attacked(PlayerService $attacker, PlayerService $target): void
    {
        if ($this->isAtStake($attacker, $target)) {
            $attacker->getUser()->outlaw_until = Date::now()->addDays($this->settings->protectionLostDays());
            $attacker->getUser()->save();
        }
    }

    /**
     * Why a player cannot be attacked, or null if the protection has nothing against it.
     */
    public function reason(PlayerService $player, PlayerService $from): string|null
    {
        return $this->isProtected($player, $from)
            ? (string)__('t_interface.ui.protection.reason', ['ratio' => $this->ratio($player->getCachedGeneralScore())])
            : null;
    }

    /**
     * What to know before attacking a player: why it is not possible, what it costs, or null.
     */
    public function notice(PlayerService $player, PlayerService $from): string|null
    {
        return $this->reason($player, $from)
            ?? ($this->isAtStake($from, $player) ? (string)__('t_interface.ui.protection.at_stake', ['days' => $this->settings->protectionLostDays()]) : null);
    }

    /**
     * How many times more points somebody needs to be kept away, or null if the player has too many to be protected.
     */
    private function ratio(int $points): int|null
    {
        return match (true) {
            $this->settings->protectionPoints() === 0 => null,
            $points < $this->settings->protectionPoints() => $this->settings->protectionRatio(),
            $points < $this->settings->protectionPointsLate() => $this->settings->protectionRatioLate(),
            default => null,
        };
    }
}
