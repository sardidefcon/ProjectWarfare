<?php

namespace OGame\Services;

use Exception;
use OGame\GameObjects\Models\Enums\GameObjectType;
use OGame\Models\ProductionIndex;
use OGame\Models\Resources;

/**
 * Describes to the interface what every plant of a base produces and how hard it works.
 */
class ProductionStateService
{
    /**
     * Bonuses that add to what the plants produce on their own.
     */
    private const array BONUSES = ['plasma_technology', 'climate', 'character_class', 'geologist', 'engineer', 'commanding_staff', 'items', 'installation'];

    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private CharacterClassService $classes,
        private SettingsService $settings,
    ) {
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        $planet = $this->player->planets->current();

        $plants = [];
        $sum = new ProductionIndex();
        foreach (ObjectService::getGameObjectsWithProduction() as $object) {
            $level = $planet->getObjectLevel($object->machine_name);
            $production = $planet->getObjectProductionIndex($object, $level);
            $sum->add($production);

            $plants[] = [
                'object' => $object->machine_name,
                'id' => $object->id,
                'name' => $object->title,
                'level' => $level,
                'isUnit' => in_array($object->type, [GameObjectType::Ship, GameObjectType::Defense], true),
                'amounts' => $this->amounts($production->mine),
                'percentage' => $planet->getBuildingPercent($object->machine_name) * 10,
                'max' => 100,
            ];
        }
        $plants[] = $this->vehicles($planet, $sum);

        return [
            ...$this->interface->frame(),
            'production' => [
                'factor' => $planet->getResourceProductionFactor(),
                'plants' => $plants,
                'basic' => $this->amounts($planet->getPlanetBasicIncome()),
                'bonuses' => array_values(array_filter(
                    array_map(fn (string $bonus): array => ['key' => $bonus, 'amounts' => $this->amounts($sum->{$bonus})], self::BONUSES),
                    fn (array $bonus): bool => array_filter($bonus['amounts']) !== [],
                )),
            ],
        ];
    }

    /**
     * The Engineering Vehicles raise what the plants produce, so they are not among the objects with a production.
     *
     * @return array<string, mixed>
     */
    private function vehicles(PlanetService $planet, ProductionIndex $sum): array
    {
        $object = ObjectService::getUnitObjectByMachineName('crawler');

        // Their electricity counts once and not for every plant.
        $production = ObjectService::getGameObjectsWithProductionByMachineName('metal_mine')->production;
        $production->planetService = $planet;
        $production->playerService = $this->player;
        $production->characterClassService = $this->classes;
        $production->universe_speed = $this->settings->economySpeed();
        $sum->crawler->energy->set($production->getCrawlerEnergyConsumption());

        $levels = array_sum(array_map($planet->getObjectLevel(...), ['metal_mine', 'crystal_mine', 'deuterium_synthesizer']));

        return [
            'object' => $object->machine_name,
            'id' => $object->id,
            'name' => $object->title,
            'level' => $planet->getObjectAmount('crawler'),
            'isUnit' => true,
            'useful' => $levels * 8,
            'amounts' => $this->amounts($sum->crawler),
            'percentage' => $planet->getBuildingPercent('crawler') * 10,
            'max' => $this->classes->getMaxCrawlerOverload($this->player->getUser()),
        ];
    }

    /**
     * Materials, components, fuel and electricity per hour. What is used is negative.
     *
     * @return array<int, int>
     */
    private function amounts(Resources $resources): array
    {
        return array_map(fn (float|int $amount): int => (int)round($amount), [
            $resources->metal->get(),
            $resources->crystal->get(),
            $resources->deuterium->get(),
            $resources->energy->get(),
        ]);
    }
}
