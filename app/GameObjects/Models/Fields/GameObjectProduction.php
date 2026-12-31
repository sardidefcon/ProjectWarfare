<?php

namespace OGame\GameObjects\Models\Fields;

use Closure;
use OGame\Enums\ClimateEffect;
use OGame\Enums\InstallationType;
use OGame\Models\{
    ProductionIndex,
};
use OGame\Services\{
    BoosterService,
    CharacterClassService,
    InstallationService,
    PlanetService,
    PlayerService,
};

class GameObjectProduction
{
    /**
     * Metal production formula in \Closure format.
     * The function is given two arguments and expects a float return value,
     *      which represents the Metal production amount.
     * Arguments:
     *   1. GameObjectProduction $gameObjectProduction
     *   2. int $level
     *
     * @var ?Closure
     */
    public ?Closure $metal_formula = null;

    /**
     * Crystal production formula in \Closure format.
     * The function is given two arguments and expects a float return value,
     *      which represents the Crystal production amount.
     * Arguments:
     *   1. GameObjectProduction $gameObjectProduction
     *   2. int $level
     *
     * @var ?Closure
     */
    public ?Closure $crystal_formula = null;

    /**
     * Deuterium production formula in \Closure format.
     * The function is given two arguments and expects a float return value,
     *      which represents the Deuterium production amount.
     * Arguments:
     *   1. GameObjectProduction $gameObjectProduction
     *   2. int $level
     *
     * @var ?Closure
     */
    public ?Closure $deuterium_formula = null;

    /**
     * Energy production formula in \Closure format.
     * The function is given two arguments and expects a float return value,
     *      which represents the Energy production amount.
     * Arguments:
     *   1. GameObjectProduction $gameObjectProduction
     *   2. int $level
     *
     * @var ?Closure
     */
    public ?Closure $energy_formula = null;

    /**
     * The planet the object production calculation applies to
     *
     * @var PlanetService
     */
    public PlanetService $planetService;

    /**
     * The player the $planetService belongs to
     *
     * @var PlayerService
     */
    public PlayerService $playerService;

    /**
     * The character class service for bonus calculations
     *
     * @var CharacterClassService|null
     */
    public ?CharacterClassService $characterClassService = null;

    /**
     * The Universe speed, set by a server admin.
     *
     * @var int
     */
    public int $universe_speed = 1;

    /**
     * The player's plasma technology level.
     *
     * @var int
     */
    private int $plasma_technology_level = 0;

    /**
     * Calculates the production index, a listing of production values from each source
     *
     * @param int $level
     *  The building level
     *
     * @param float $building_percentage
     *  The production percentage of the building set by the player
     *
     * @return ProductionIndex
     */
    public function calculate(int $level, float $building_percentage = 1): ProductionIndex
    {
        $productionIndex = new ProductionIndex();

        if (empty($this->planetService) || empty($this->playerService)) {
            return $productionIndex;
        }

        $this->calculateMine($productionIndex, $level, $building_percentage);
        // climate bonus is counted toward the mine's income
        //    all other multiplier (plasma, officers) applies on top of climate bonus
        //    therefore, this value needs to be calculated right before other bonuses
        $this->calculateClimate($productionIndex);
        $this->calculatePlasmaTech($productionIndex);
        $this->calculateEngineer($productionIndex);
        $this->calculateGeologist($productionIndex);
        $this->calculateCharacterClass($productionIndex);
        $this->calculateCrawlerProduction($productionIndex);
        $this->calculateCommandingStaff($productionIndex);
        $this->calculateItems($productionIndex);
        $this->calculateInstallation($productionIndex);
        $this->calculateTotal($productionIndex);

        return $productionIndex;
    }

    /**
     * Calculates Mine production only, without any bonuses.
     *
     * @param ProductionIndex $productionIndex
     * @param int $level
     * @param float $building_percentage
     * @return void
     */
    private function calculateMine(ProductionIndex $productionIndex, int $level, float $building_percentage = 1): void
    {
        if ($this->metal_formula) {
            $productionIndex->mine->metal->set(
                $this->metal_formula->__invoke($this, $level)
                * $building_percentage
                * $this->universe_speed
            );
        }

        if ($this->crystal_formula) {
            $productionIndex->mine->crystal->set(
                $this->crystal_formula->__invoke($this, $level)
                * $building_percentage
                * $this->universe_speed
            );
        }

        if ($this->deuterium_formula) {
            $productionIndex->mine->deuterium->set(
                $this->deuterium_formula->__invoke($this, $level)
                * $building_percentage
                * $this->universe_speed
            );
        }

        if ($this->energy_formula) {
            $productionIndex->mine->energy->set(
                $this->energy_formula->__invoke($this, $level)
                * $building_percentage
            );

            // Negative energy is consumption, which depends on the climate.
            if ($productionIndex->mine->energy->get() < 0) {
                $productionIndex->mine->energy->set(
                    $productionIndex->mine->energy->get() * $this->planetService->getClimateMultiplier(ClimateEffect::Consumption)
                );
            }
        }
    }

    /**
     * Calculates Plasma Technology's production bonus amount
     * Plasma Technology affects mine and climate bonus.
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculatePlasmaTech(ProductionIndex $productionIndex): void
    {
        $this->plasma_technology_level = $this->playerService->getResearchLevel('plasma_technology');

        if ($this->metal_formula && $productionIndex->mine->metal->get() > 0) {
            $productionIndex->plasma_technology->metal->set(
                floor(
                    ($productionIndex->mine->metal->get() + $productionIndex->climate->metal->get())
                    * 0.01 * $this->plasma_technology_level
                )
            );
        }

        if ($this->crystal_formula && $productionIndex->mine->crystal->get() > 0) {
            $productionIndex->plasma_technology->crystal->set(
                floor(
                    ($productionIndex->mine->crystal->get() + $productionIndex->climate->crystal->get())
                    * 0.0066 * $this->plasma_technology_level
                )
            );
        }

        if ($this->deuterium_formula && $productionIndex->mine->deuterium->get() > 0) {
            $productionIndex->plasma_technology->deuterium->set(
                floor(
                    ($productionIndex->mine->deuterium->get() + $productionIndex->climate->deuterium->get())
                    * 0.0033 * $this->plasma_technology_level
                )
            );
        }
    }

    /**
     * Calculates the change in mine production caused by the climate of the base.
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateClimate(ProductionIndex $productionIndex): void
    {
        // Only applies to production. A Thermal Power Plant burns the same fuel in every climate.
        if ($productionIndex->mine->crystal->get() > 0) {
            $productionIndex->climate->crystal->set(
                floor($productionIndex->mine->crystal->get() * ($this->planetService->getClimateMultiplier(ClimateEffect::Components) - 1))
            );
        }

        if ($productionIndex->mine->deuterium->get() > 0) {
            $productionIndex->climate->deuterium->set(
                floor($productionIndex->mine->deuterium->get() * ($this->planetService->getClimateMultiplier(ClimateEffect::Fuel) - 1))
            );
        }
    }

    /**
     * Calculates Engineer bonus
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateEngineer(ProductionIndex $productionIndex): void
    {
        if (!$this->playerService->hasEngineer()) {
            return;
        }

        // do not apply bonus to consumption
        if ($productionIndex->mine->energy->get() > 0) {
            $productionIndex->engineer->energy->set(
                floor($productionIndex->mine->energy->get() * 0.1)
            );
        }
    }

    /**
     * Calculates Geologist bonus
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateGeologist(ProductionIndex $productionIndex): void
    {
        if (!$this->playerService->hasGeologist()) {
            return;
        }

        if ($productionIndex->mine->metal->get() > 0) {
            $productionIndex->geologist->metal->set(
                floor(
                    ($productionIndex->mine->metal->get() + $productionIndex->climate->metal->get())
                    * 0.1
                )
            );
        }

        if ($productionIndex->mine->crystal->get() > 0) {
            $productionIndex->geologist->crystal->set(
                floor(
                    ($productionIndex->mine->crystal->get() + $productionIndex->climate->crystal->get())
                    * 0.1
                )
            );
        }

        if ($productionIndex->mine->deuterium->get() > 0) {
            $productionIndex->geologist->deuterium->set(
                floor(
                    ($productionIndex->mine->deuterium->get() + $productionIndex->climate->deuterium->get())
                    * 0.1
                )
            );
        }
    }

    /**
     * Calculates Character Class bonus
     * - Collector: +25% mines, +10% energy
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateCharacterClass(ProductionIndex $productionIndex): void
    {
        if (!$this->characterClassService) {
            return;
        }

        $user = $this->playerService->getUser();

        // Get mine production bonus (Collector only: +25%)
        $mineBonus = $this->characterClassService->getMineProductionBonus($user);
        if ($mineBonus > 1.0) {
            if ($productionIndex->mine->metal->get() > 0) {
                $productionIndex->character_class->metal->set(
                    floor(
                        ($productionIndex->mine->metal->get() + $productionIndex->climate->metal->get())
                        * ($mineBonus - 1.0)
                    )
                );
            }

            if ($productionIndex->mine->crystal->get() > 0) {
                $productionIndex->character_class->crystal->set(
                    floor(
                        ($productionIndex->mine->crystal->get() + $productionIndex->climate->crystal->get())
                        * ($mineBonus - 1.0)
                    )
                );
            }

            if ($productionIndex->mine->deuterium->get() > 0) {
                $productionIndex->character_class->deuterium->set(
                    floor(
                        ($productionIndex->mine->deuterium->get() + $productionIndex->climate->deuterium->get())
                        * ($mineBonus - 1.0)
                    )
                );
            }
        }

        // Get energy production bonus (Collector only: +10%)
        $energyBonus = $this->characterClassService->getEnergyProductionBonus($user);
        if ($energyBonus > 1.0 && $productionIndex->mine->energy->get() > 0) {
            $productionIndex->character_class->energy->set(
                floor($productionIndex->mine->energy->get() * ($energyBonus - 1.0))
            );
        }
    }

    /**
     * Calculates Crawler production bonus (resources only, not energy consumption)
     * Crawlers provide production bonus based on:
     * - Number of crawlers on planet
     * - Mine levels (determines max usable crawlers)
     * - Each crawler provides 0.02% bonus per resource type
     * - Collector class gets +50% crawler bonus
     *
     * Note: Energy consumption is calculated separately in getCrawlerEnergyConsumption()
     * to avoid counting it multiple times when this is called for each mine.
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateCrawlerProduction(ProductionIndex $productionIndex): void
    {
        // Get number of crawlers on planet
        $crawlerCount = $this->planetService->getObjectAmount('crawler');

        if ($crawlerCount <= 0) {
            return;
        }

        // Get crawler percentage setting (0-10, where 10 = 100%)
        $crawlerPercentage = $this->planetService->getBuildingPercent('crawler') / 10;

        // Calculate maximum usable crawlers based on mine levels
        $maxCrawlers = $this->getMaxUsableCrawlers();

        // Use the lesser of actual crawlers or max usable crawlers
        $effectiveCrawlers = min($crawlerCount, $maxCrawlers);

        if ($effectiveCrawlers <= 0) {
            return;
        }

        // Base crawler bonus: each crawler provides 0.02% bonus
        $crawlerBaseBonus = $effectiveCrawlers * 0.0002 * $crawlerPercentage;

        // Apply character class multiplier (Collector: +50% crawler effectiveness)
        if ($this->characterClassService) {
            $user = $this->playerService->getUser();
            $crawlerMultiplier = $this->characterClassService->getCrawlerBonusMultiplier($user);
            $crawlerBaseBonus *= $crawlerMultiplier;
        }

        // Apply crawler bonus to mine production
        if ($productionIndex->mine->metal->get() > 0) {
            $productionIndex->crawler->metal->set(
                floor(
                    ($productionIndex->mine->metal->get() + $productionIndex->climate->metal->get())
                    * $crawlerBaseBonus
                )
            );
        }

        if ($productionIndex->mine->crystal->get() > 0) {
            $productionIndex->crawler->crystal->set(
                floor(
                    ($productionIndex->mine->crystal->get() + $productionIndex->climate->crystal->get())
                    * $crawlerBaseBonus
                )
            );
        }

        if ($productionIndex->mine->deuterium->get() > 0) {
            $productionIndex->crawler->deuterium->set(
                floor(
                    ($productionIndex->mine->deuterium->get() + $productionIndex->climate->deuterium->get())
                    * $crawlerBaseBonus
                )
            );
        }
    }

    /**
     * Calculate crawler energy consumption
     * This is separate from production bonus to avoid counting energy multiple times.
     * Energy consumption: 50 energy per crawler at 100%, 100 energy at 150%
     *
     * @return int Negative value representing energy consumption
     */
    public function getCrawlerEnergyConsumption(): int
    {
        // Get number of crawlers on planet
        $crawlerCount = $this->planetService->getObjectAmount('crawler');

        if ($crawlerCount <= 0) {
            return 0;
        }

        // Get crawler percentage setting (0-10, where 10 = 100%)
        $crawlerPercentage = $this->planetService->getBuildingPercent('crawler') / 10;

        // Calculate maximum usable crawlers based on mine levels
        $maxCrawlers = $this->getMaxUsableCrawlers();

        // Use the lesser of actual crawlers or max usable crawlers
        $effectiveCrawlers = min($crawlerCount, $maxCrawlers);

        if ($effectiveCrawlers <= 0) {
            return 0;
        }

        // Crawlers consume energy: 50 energy per crawler at 100%
        // At overload (>100%), energy consumption scales: at 150% = 100 energy per crawler
        // Formula: base_energy * percentage + (percentage > 1 ? base_energy * (percentage - 1) : 0)
        $baseEnergy = 50;
        $energyConsumption = $baseEnergy * $crawlerPercentage;

        // Add extra energy cost for overload (>100%)
        if ($crawlerPercentage > 1.0) {
            $energyConsumption += $baseEnergy * ($crawlerPercentage - 1.0);
        }

        $energyConsumption *= $this->planetService->getClimateMultiplier(ClimateEffect::Consumption);

        return -((int)floor($effectiveCrawlers * $energyConsumption));
    }

    /**
     * Calculate maximum usable crawlers based on mine levels.
     * Formula: max crawlers = (metal mine level + crystal mine level + deuterium mine level) * 8
     *
     * @return int
     */
    private function getMaxUsableCrawlers(): int
    {
        $metalMineLevel = $this->planetService->getObjectLevel('metal_mine');
        $crystalMineLevel = $this->planetService->getObjectLevel('crystal_mine');
        $deuteriumMineLevel = $this->planetService->getObjectLevel('deuterium_synthesizer');

        return ($metalMineLevel + $crystalMineLevel + $deuteriumMineLevel) * 8;
    }

    /**
     * Calculates Commanding Staff bonus
     * Commanding Staff is activated when a player has all officers activated
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateCommandingStaff(ProductionIndex $productionIndex): void
    {
        if (!$this->playerService->hasCommandingStaff()) {
            return;
        }

        if ($productionIndex->mine->metal->get() > 0) {
            $productionIndex->commanding_staff->metal->set(
                floor(
                    ($productionIndex->mine->metal->get() + $productionIndex->climate->metal->get())
                    * 0.02
                )
            );
        }

        if ($productionIndex->mine->crystal->get() > 0) {
            $productionIndex->commanding_staff->crystal->set(
                floor(
                    ($productionIndex->mine->crystal->get() + $productionIndex->climate->crystal->get())
                    * 0.02
                )
            );
        }

        if ($productionIndex->mine->deuterium->get() > 0) {
            $productionIndex->commanding_staff->deuterium->set(
                floor(
                    ($productionIndex->mine->deuterium->get() + $productionIndex->climate->deuterium->get())
                    * 0.02
                )
            );
        }

        if ($productionIndex->mine->energy->get() > 0) {
            $productionIndex->commanding_staff->energy->set(
                floor($productionIndex->mine->energy->get() * 0.02)
            );
        }
    }

    /**
     * Calculates active item bonuses
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateItems(ProductionIndex $productionIndex): void
    {
        $boosters = resolve(BoosterService::class);

        foreach (['metal', 'crystal', 'deuterium'] as $resource) {
            $produced = $productionIndex->mine->{$resource}->get() + $productionIndex->climate->{$resource}->get();
            if ($productionIndex->mine->{$resource}->get() > 0) {
                $productionIndex->items->{$resource}->set(floor($produced * $boosters->percent($this->planetService->getPlanetId(), $resource) / 100));
            }
        }
    }

    /**
     * Calculates what the mine or the nuclear plant of the region adds
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateInstallation(ProductionIndex $productionIndex): void
    {
        $installations = resolve(InstallationService::class);

        foreach (['metal', 'crystal'] as $resource) {
            if ($productionIndex->mine->{$resource}->get() > 0) {
                $produced = $productionIndex->mine->{$resource}->get() + $productionIndex->climate->{$resource}->get();
                $productionIndex->installation->{$resource}->set(floor($produced * $installations->mining($this->planetService, $resource) / 100));
            }
        }

        // do not apply bonus to consumption
        if ($productionIndex->mine->energy->get() > 0) {
            $productionIndex->installation->energy->set(
                floor($productionIndex->mine->energy->get() * $installations->effect($this->planetService, InstallationType::NuclearPlant) / 100)
            );
        }
    }

    /**
     * Calculates total production, sum of all production + bonuses.
     *
     * @param ProductionIndex $productionIndex
     * @return void
     */
    private function calculateTotal(ProductionIndex $productionIndex): void
    {
        $productionIndex->total->add($productionIndex->basic);
        $productionIndex->total->add($productionIndex->mine);
        $productionIndex->total->add($productionIndex->plasma_technology);
        $productionIndex->total->add($productionIndex->climate);
        $productionIndex->total->add($productionIndex->engineer);
        $productionIndex->total->add($productionIndex->geologist);
        $productionIndex->total->add($productionIndex->character_class);
        $productionIndex->total->add($productionIndex->crawler);
        $productionIndex->total->add($productionIndex->commanding_staff);
        $productionIndex->total->add($productionIndex->items);
        $productionIndex->total->add($productionIndex->installation);
    }
}
