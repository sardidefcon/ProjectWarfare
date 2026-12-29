<?php

namespace OGame\Services;

use Exception;
use OGame\Enums\CharacterClass;

/**
 * Describes to the interface what a commander spends Influence on: the class, the officers and the shop.
 */
class StaffStateService
{
    private const array OFFICERS = ['commander', 'admiral', 'engineer', 'geologist', 'technocrat'];

    /**
     * What each kind of item shortens.
     */
    private const array ITEMS = ['kraken', 'detroid', 'newtron'];

    /**
     * Minutes and price of every quality of an item.
     */
    private const array QUALITIES = [
        'bronze' => ['minutes' => 30, 'price' => 700],
        'silver' => ['minutes' => 120, 'price' => 2500],
        'gold' => ['minutes' => 360, 'price' => 7000],
    ];

    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private CharacterClassService $classes,
    ) {
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        $user = $this->player->getUser();

        return [
            ...$this->interface->frame(),
            'staff' => [
                'class' => $this->classes->getCharacterClass($user)?->value,
                'cost' => $this->classes->getChangeCost($user),
                // The first choice is free, and the next ones have this price.
                'nextCost' => CharacterClass::COLLECTOR->getChangeCost(),
                'fleetsAway' => $this->classes->hasActiveFleetMissions($user),
                'classes' => array_map($this->characterClass(...), CharacterClass::cases()),
                'officers' => array_map(fn (string $officer): array => ['key' => $officer, ...__("t_interface.staff.officers.{$officer}")], self::OFFICERS),
                'items' => array_map($this->item(...), self::ITEMS),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function characterClass(CharacterClass $class): array
    {
        $ship = ObjectService::getUnitObjectById($class->getClassShipId());

        return [
            'id' => $class->value,
            'key' => $class->getMachineName(),
            'name' => $class->getName(),
            ...__("t_interface.staff.classes.{$class->getMachineName()}"),
            'ship' => ['object' => $ship->machine_name, 'name' => $ship->title],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(string $item): array
    {
        return [
            'key' => $item,
            'name' => __("t_resources.{$item}.title"),
            'use' => __("t_interface.staff.items.{$item}"),
            'qualities' => array_map(fn (string $quality): array => ['key' => $quality, ...self::QUALITIES[$quality]], array_keys(self::QUALITIES)),
        ];
    }
}
