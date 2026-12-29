<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use OGame\Enums\Climate;
use OGame\Enums\ClimateEffect;
use OGame\Models\Planet\Coordinate;
use OGame\Services\ClimateService;
use Tests\UnitTestCase;

class ClimateServiceTest extends UnitTestCase
{
    use DatabaseTransactions;

    private ClimateService $climateService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settingsService->set('economy_speed', 1);
        $this->settingsService->set('number_of_galaxies', 8);
        $this->settingsService->set('systems_per_galaxy', 99);
        $this->createAndSetUserTechModel(['plasma_technology' => 0]);
        $this->climateService = resolve(ClimateService::class);
    }

    public function testClimatePattern(): void
    {
        $this->assertSame([1, 3, 5, 7], $this->climateService->continentsWith(Climate::Temperate));
        $this->assertSame([2, 6], $this->climateService->continentsWith(Climate::Arid));
        $this->assertSame([4, 8], $this->climateService->continentsWith(Climate::Arctic));
    }

    public function testTemperaturesStayWithinClimateRange(): void
    {
        foreach (range(1, 8) as $galaxy) {
            [$lowest, $highest] = config('climate.temperatures.' . $this->climateService->forContinent($galaxy)->value);
            foreach (range(1, 99) as $system) {
                $temperatures = $this->climateService->temperatures(new Coordinate($galaxy, $system, 1));
                $this->assertGreaterThanOrEqual($lowest, $temperatures['min']);
                $this->assertLessThanOrEqual($highest, $temperatures['max']);
                $this->assertGreaterThanOrEqual(-40, $temperatures['min']);
                $this->assertLessThanOrEqual(50, $temperatures['max']);
            }
        }
    }

    /**
     * Temperate continents warm up towards the arid neighbour, whichever side it is on.
     */
    public function testTemperatureFollowsNeighbouringContinents(): void
    {
        $min = fn (int $galaxy, int $system): int => $this->climateService->temperatures(new Coordinate($galaxy, $system, 1))['min'];

        $this->assertLessThan($min(1, 99), $min(1, 1)); // arctic 8 below, arid 2 above
        $this->assertGreaterThan($min(3, 99), $min(3, 1)); // arid 2 below, arctic 4 above
        $this->assertGreaterThan($min(2, 1), $min(2, 50));
        $this->assertLessThan($min(4, 1), $min(4, 50));
    }

    public function testProductionByClimate(): void
    {
        $expected = [
            // Continent => [fuel, components, solar park, floating solar array, electricity use of a foundry]
            1 => [343, 519, 518, 31, -260],
            2 => [445, 415, 648, 38, -260],
            4 => [343, 674, 311, 18, -286],
        ];

        foreach ($expected as $galaxy => [$fuel, $components, $solarPark, $solarArray, $consumption]) {
            $this->createAndSetPlanetModel(['galaxy' => $galaxy, 'solar_plant' => 30, 'solar_satellite_percent' => 10]);

            $this->assertEquals($fuel, $this->planetService->getObjectProduction('deuterium_synthesizer', 10, true)->deuterium->get(), "Fuel on continent $galaxy");
            $this->assertEquals($components, $this->planetService->getObjectProduction('crystal_mine', 10, true)->crystal->get(), "Components on continent $galaxy");
            $this->assertEquals(779, $this->planetService->getObjectProduction('metal_mine', 10, true)->metal->get(), "Materials on continent $galaxy");
            $this->assertEquals($solarPark, $this->planetService->getObjectProduction('solar_plant', 10, true)->energy->get(), "Solar Park on continent $galaxy");
            $this->assertEquals($solarArray, $this->planetService->getObjectProduction('solar_satellite', 1, true)->energy->get(), "Floating Solar Array on continent $galaxy");
            $this->assertEquals($consumption, $this->planetService->getObjectProduction('metal_mine', 10, true)->energy->get(), "Consumption on continent $galaxy");
        }
    }

    /**
     * The fuel bonus is for production: burning fuel must not cost more on an arid continent.
     */
    public function testFuelBurnedByPowerPlantIgnoresClimate(): void
    {
        $this->createAndSetPlanetModel(['galaxy' => 1, 'fusion_plant_percent' => 10]);
        $temperate = $this->planetService->getObjectProduction('fusion_plant', 10, true)->deuterium->get();
        $this->createAndSetPlanetModel(['galaxy' => 2, 'fusion_plant_percent' => 10]);
        $arid = $this->planetService->getObjectProduction('fusion_plant', 10, true)->deuterium->get();

        $this->assertLessThan(0, $temperate);
        $this->assertEquals($temperate, $arid);
    }

    /**
     * No location of a region produces more than another one.
     */
    public function testPositionDoesNotAffectProduction(): void
    {
        foreach (range(1, 10) as $position) {
            $this->createAndSetPlanetModel(['planet' => $position, 'metal_mine' => 10, 'crystal_mine' => 10, 'deuterium_synthesizer' => 10, 'solar_plant' => 20]);
            $production[] = [
                $this->planetService->getMetalProductionPerHour(),
                $this->planetService->getCrystalProductionPerHour(),
                $this->planetService->getDeuteriumProductionPerHour(),
                $this->planetService->getPlanetTempMin(),
            ];
        }

        $this->assertCount(1, array_unique($production, SORT_REGULAR));
    }

    public function testServerCanOverrideEffects(): void
    {
        $this->settingsService->set(ClimateService::settingKey(Climate::Arid, ClimateEffect::Fuel), 50);

        $this->assertSame(1.5, $this->climateService->multiplier(Climate::Arid, ClimateEffect::Fuel));
    }
}
