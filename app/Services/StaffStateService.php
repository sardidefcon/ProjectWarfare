<?php

namespace OGame\Services;

use Exception;
use OGame\Enums\CharacterClass;
use OGame\Enums\Officer;
use OGame\Models\User;

/**
 * Describes to the interface what a commander spends Influence on: the class, the officers and the shop,
 * and the missions and the season pass that share the screen with them.
 */
class StaffStateService
{
    /**
     * Name that the interface uses for what an item shortens.
     */
    private const array QUEUES = ['building' => 'build', 'unit' => 'units', 'research' => 'research'];

    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private CharacterClassService $classes,
        private OfficerService $officers,
        private SettingsService $settings,
        private ItemService $items,
        private BoosterService $boosters,
        private SupplyService $supplies,
        private MarketStateService $market,
        private MissionStateService $missions,
        private StoryStateService $story,
        private SeasonStateService $season,
    ) {
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        $user = $this->player->getUser();
        $planet = $this->player->planets->current();
        // The end of an auction can bring resources back, so it comes before the frame.
        $market = $this->market->summary();

        return [
            ...$this->interface->frame(),
            'market' => $market,
            'staff' => [
                'class' => $this->classes->getCharacterClass($user)?->value,
                'cost' => $this->classes->getChangeCost($user),
                // The first choice is free, and the next ones have this price.
                'nextCost' => CharacterClass::COLLECTOR->getChangeCost(),
                'fleetsAway' => $this->classes->hasActiveFleetMissions($user),
                'classes' => $this->classes(),
                'officers' => [$this->everyone(), ...array_map($this->officer(...), Officer::cases())],
                'periods' => $this->periods(),
                'missions' => $this->missions->page(),
                'story' => $this->story->page(),
                'season' => $this->season->page(),
                'items' => array_map(fn (int|string $item): array => $this->item((string)$item), array_keys(config('staff.items'))),
                'supplies' => array_map(fn (string $resource): array => ['resource' => $resource, 'offers' => $this->supplies->offers($planet, $resource)], ['metal', 'crystal', 'deuterium']),
                'packs' => config('staff.packs'),
            ],
        ];
    }

    /**
     * What each class brings.
     *
     * @return array<int, array<string, mixed>>
     */
    public function classes(): array
    {
        return array_map($this->characterClass(...), CharacterClass::cases());
    }

    /**
     * @return array<string, mixed>
     */
    private function characterClass(CharacterClass $class): array
    {
        $ship = ObjectService::getUnitObjectById($class->getClassShipId());
        // What a Navigator finds grows with the speed of the server as well, which is not so for the others.
        $explorer = new User();
        $explorer->character_class = CharacterClass::DISCOVERER->value;
        $finds = $this->classes->getExpeditionResourceMultiplier($explorer, $this->settings->economySpeed()) - 1;

        return [
            'id' => $class->value,
            'key' => $class->getMachineName(),
            'name' => $class->getName(),
            ...__("t_interface.staff.classes.{$class->getMachineName()}", ['finds' => '+' . round($finds * 100) . '%']),
            'ship' => ['object' => $ship->machine_name, 'name' => $ship->title],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function officer(Officer $officer): array
    {
        return [
            'key' => $officer->value,
            ...__("t_interface.staff.officers.{$officer->value}", ['slots' => $this->settings->queueSlots(true)]),
            'until' => $this->officers->activeUntil($this->player->getId(), $officer),
        ];
    }

    /**
     * All officers together, who bring something more while everyone works.
     *
     * @return array<string, mixed>
     */
    private function everyone(): array
    {
        $endings = array_map(fn (Officer $officer): int|null => $this->officers->activeUntil($this->player->getId(), $officer), Officer::cases());

        return [
            'key' => 'everyone',
            ...__('t_interface.staff.everyone'),
            'until' => in_array(null, $endings, true) ? null : min($endings),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function periods(): array
    {
        return array_map(fn (int|string $period): array => [
            'key' => $period,
            'days' => config("staff.periods.{$period}.days"),
            'price' => $this->officers->price((string)$period, false),
            'everyone' => $this->officers->price((string)$period, true),
            'separately' => $this->officers->price((string)$period, false) * count(Officer::cases()),
            'discount' => config("staff.periods.{$period}.discount"),
        ], array_keys(config('staff.periods')));
    }

    /**
     * @return array<string, mixed>
     */
    private function item(string $item): array
    {
        $effect = config("staff.items.{$item}");
        $isBooster = $this->items->isBooster($item);

        return [
            'key' => $item,
            'name' => __("t_resources.{$item}.title"),
            'use' => __("t_interface.staff.items.{$item}"),
            'queue' => self::QUEUES[$effect] ?? null,
            'active' => $isBooster ? $this->boosters->active($this->player->planets->current()->getPlanetId(), $effect) : null,
            'qualities' => array_map(fn (int|string $quality): array => ['key' => $quality, ...$this->items->figures($item, (string)$quality)], array_keys(config('staff.qualities'))),
        ];
    }
}
