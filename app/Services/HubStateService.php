<?php

namespace OGame\Services;

use Exception;

/**
 * Describes to the interface the Rapid Deployment Hub of an outpost: which ships can leave and where to.
 */
class HubStateService
{
    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private FleetStateService $fleets,
        private JumpGateService $hubs,
    ) {
    }

    /**
     * Without a hub at the current base, its state is null.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        return [...$this->interface->frame(), 'hub' => $this->hub()];
    }

    /**
     * @return array<string, mixed>|null
     * @throws Exception
     */
    private function hub(): array|null
    {
        $outpost = $this->player->planets->current();
        $level = $outpost->isMoon() ? $outpost->getObjectLevel('jump_gate') : 0;
        if ($level < 1) {
            return null;
        }

        $targets = [];
        foreach ($this->hubs->getAllTargetMoons($this->player, $outpost) as $target) {
            $targets[] = [
                'id' => $target['moon']->getPlanetId(),
                'wait' => $target['cooldown_remaining'],
                // Both hubs rest as long as the smaller one needs.
                'rest' => $this->hubs->calculateCooldown(min($level, $target['moon']->getObjectLevel('jump_gate'))),
            ];
        }

        return [
            'level' => $level,
            'wait' => $this->hubs->getRemainingCooldown($outpost),
            'usual' => $this->hubs->getDefaultTarget($outpost, $this->player)?->getPlanetId(),
            'targets' => $targets,
            'ships' => $this->fleets->ships($outpost),
        ];
    }
}
