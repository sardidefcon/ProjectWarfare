<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use OGame\Enums\Climate;
use OGame\Factories\PlanetServiceFactory;
use OGame\Models\FleetMission;
use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use OGame\Services\ClimateService;
use OGame\Services\CoordinateDistanceCalculator;
use OGame\Services\SettingsService;
use OGame\Services\StartingPositionService;
use OGame\Services\WorldSizeService;
use RuntimeException;
use Tests\IsolatedAccountTestCase;

/**
 * World size, starting positions and building plots.
 */
class WorldMapTest extends IsolatedAccountTestCase
{
    /**
     * The real service: tests use a fixed starting position by default.
     */
    private function startingPosition(): StartingPositionService
    {
        return new StartingPositionService(resolve(SettingsService::class), resolve(ClimateService::class));
    }

    private function setWorldSize(int $continents, int $regions, int $locations): void
    {
        $settings = resolve(SettingsService::class);
        $settings->set('number_of_galaxies', $continents);
        $settings->set('systems_per_galaxy', $regions);
        $settings->set('positions_per_system', $locations);
    }

    public function testPlayersStartOnRandomTemperateContinent(): void
    {
        $continents = [];
        for ($i = 0; $i < 200; $i++) {
            $coordinate = $this->startingPosition()->determine();
            $this->assertSame(Climate::Temperate, resolve(ClimateService::class)->forContinent($coordinate->galaxy));
            $this->assertLessThanOrEqual(99, $coordinate->system);
            $this->assertLessThanOrEqual(10, $coordinate->position);
            $continents[$coordinate->galaxy] = true;
        }

        $this->assertCount(4, $continents, 'Every temperate continent should be used.');
    }

    public function testStartingPositionFindsLastFreeLocationAndThenFails(): void
    {
        $this->setWorldSize(4, 2, 5);
        foreach ([1, 3] as $galaxy) {
            foreach ([1, 2] as $system) {
                foreach (range(1, 5) as $position) {
                    $isTaken = Planet::where(['galaxy' => $galaxy, 'system' => $system, 'planet' => $position])->exists();
                    if (!$isTaken && [$galaxy, $system, $position] !== [3, 2, 4]) {
                        Planet::factory()->create(['user_id' => $this->currentUserId, 'galaxy' => $galaxy, 'system' => $system, 'planet' => $position]);
                    }
                }
            }
        }

        $this->assertSame('3:2:4', $this->startingPosition()->determine()->asString());

        Planet::factory()->create(['user_id' => $this->currentUserId, 'galaxy' => 3, 'system' => 2, 'planet' => 4]);
        $this->expectException(RuntimeException::class);
        $this->startingPosition()->determine();
    }

    public function testBuildingPlotsDependOnClimateOnly(): void
    {
        // A first base always gets the average of 165 plots, plus 15% on a temperate continent.
        $this->assertSame(190, $this->planetService->getPlanetFieldMax());

        $player = $this->planetService->getPlayer();
        $this->assertNotNull($player);
        $factory = resolve(PlanetServiceFactory::class);
        foreach ([1 => [161, 219], 2 => [140, 190], 4 => [140, 190]] as $galaxy => [$min, $max]) {
            foreach ([1, 5, 10] as $position) {
                $plots = $factory->createAdditionalPlanetForPlayer($player, new Coordinate($galaxy, 90, $position))->getPlanetFieldMax();
                $this->assertGreaterThanOrEqual($min, $plots);
                $this->assertLessThanOrEqual($max, $plots);
            }
        }
    }

    public function testMapWrapsAroundWithConfiguredSize(): void
    {
        $this->setWorldSize(12, 50, 15);
        $calculator = resolve(CoordinateDistanceCalculator::class);

        $this->assertSame(1, $calculator->getGalaxyDistance(1, 12));
        $this->assertSame(6, $calculator->getGalaxyDistance(1, 7));
        $this->assertSame(1, $calculator->getSystemDistance(1, 50));
        $this->assertSame(25, $calculator->getSystemDistance(1, 26));
    }

    public function testRegionListsConfiguredNumberOfLocations(): void
    {
        $this->setWorldSize(4, 99, 12);

        $response = $this->post('ajax/galaxy', ['_token' => csrf_token(), 'galaxy' => 2, 'system' => 50]);
        $response->assertOk();
        $response->assertJsonCount(12, 'system.galaxyContent');
        $this->assertStringContainsString('Arid', $response->json('system.climate'));

        // Coordinates outside the map are brought back to its edge.
        $this->post('ajax/galaxy', ['_token' => csrf_token(), 'galaxy' => 9, 'system' => 400])
            ->assertJsonPath('system.galaxy', 4)
            ->assertJsonPath('system.system', 99);
    }

    public function testExpeditionsFollowTheSizeOfTheRegion(): void
    {
        $settings = resolve(SettingsService::class);
        $this->assertSame(11, $settings->expeditionPosition());

        $debrisId = DB::table('debris_fields')->insertGetId(['galaxy' => 4, 'system' => 98, 'planet' => 11, 'metal' => 500, 'crystal' => 0, 'deuterium' => 0]);
        $mission = new FleetMission();
        $mission->user_id = $this->currentUserId;
        $mission->mission_type = 15;
        $mission->type_from = 1;
        $mission->type_to = 1;
        $mission->galaxy_to = 4;
        $mission->system_to = 98;
        $mission->position_to = 11;
        $mission->time_departure = (int)now()->timestamp;
        $mission->time_arrival = (int)now()->timestamp + 3600;
        $mission->processed = 0;
        $mission->save();

        // The expedition position itself doesn't keep a region from shrinking.
        $worldSize = resolve(WorldSizeService::class);
        $this->assertLessThanOrEqual(10, $worldSize->highestPositionInUse(11));

        $worldSize->moveExpeditionPosition(11, 16);
        $this->assertSame(16, DB::table('debris_fields')->where('id', $debrisId)->value('planet'));
        $this->assertSame(16, $mission->refresh()->position_to);
    }
}
