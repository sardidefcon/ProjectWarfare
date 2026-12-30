<?php

namespace OGame\Services;

use Exception;

/**
 * Describes to the interface all bases side by side, which is what the Chief of Staff keeps.
 */
class BasesStateService
{
    /**
     * Parts of the table, with the sections of objects that belong to each of them.
     */
    private const array PARTS = [
        'industry' => ['industry'],
        'harbor' => ['harbor'],
        'defenses' => ['defenses'],
        'fleet' => ['warships', 'support'],
    ];

    public function __construct(private PlayerService $player, private InterfaceStateService $interface)
    {
    }

    /**
     * Without the Chief of Staff there is no table.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        return [...$this->interface->frame(), 'table' => $this->player->hasCommander() ? $this->table() : null];
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    private function table(): array
    {
        $bases = [];
        foreach ($this->player->planets->allPlanets() as $planet) {
            foreach ($planet->hasMoon() ? [$planet, $planet->moon()] : [$planet] as $base) {
                // Only the current base is up to date.
                $base->update();
                $bases[] = $this->interface->baseReport($base);
            }
        }

        $rows = [];
        foreach (self::PARTS as $part => $groups) {
            foreach ($groups as $group) {
                foreach (InterfaceStateService::GROUPS[$group] as $machineName) {
                    // What no base can have would only be noise.
                    if (array_any($bases, fn (array $base): bool => isset($base['objects'][$machineName]))) {
                        $rows[$part][] = ['object' => $machineName, 'name' => ObjectService::getObjectByMachineName($machineName)->title];
                    }
                }
            }
        }

        return ['rows' => $rows, 'bases' => $bases];
    }
}
