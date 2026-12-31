<?php

namespace OGame\Services;

use Exception;

/**
 * Describes to the interface what the player can change about their account.
 */
class AccountStateService
{
    public function __construct(private PlayerService $player, private InterfaceStateService $interface, private CosmeticService $cosmetics)
    {
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        $nextChange = $this->player->getLastUsernameChange()?->addWeek();

        return [
            ...$this->interface->frame(),
            'account' => [
                'name' => $this->player->getUsername(false),
                'looks' => $this->cosmetics->owned($this->player->getId()),
                'email' => $this->player->getEmail(),
                'nameFrom' => $nextChange === null || $nextChange->isPast() ? null : (int)$nextChange->timestamp,
                'drones' => $this->player->getEspionageProbesAmount(),
                'vacation' => [
                    'active' => $this->player->isInVacationMode(),
                    'until' => $this->player->getVacationModeUntil() === null ? null : (int)$this->player->getVacationModeUntil()->timestamp,
                    'canStart' => $this->player->canActivateVacationMode(),
                    'canEnd' => $this->player->canDeactivateVacationMode(),
                ],
            ],
        ];
    }
}
