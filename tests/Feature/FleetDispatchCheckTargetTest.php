<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\FleetMission;
use OGame\Models\Resources;
use OGame\Services\ObjectService;
use Tests\FleetDispatchTestCase;

/**
 * Test FleetController dispatchCheckTarget API response.
 */
class FleetDispatchCheckTargetTest extends FleetDispatchTestCase
{
    protected int $missionType = 3;

    protected string $missionName = 'Transport';

    /**
     * Prepare the planet for the test.
     */
    protected function basicSetup(): void
    {
        $this->planetSetObjectLevel('shipyard', 1);
        $this->playerSetResearchLevel('combustion_drive', 1);
        $this->planetAddUnit('small_cargo', 5);
        $this->planetAddUnit('espionage_probe', 3);
    }

    /**
     * Test API returns both cargo and fuel capacity for all ships.
     */
    public function testDispatchCheckTargetCapacityFields(): void
    {
        $this->basicSetup();

        $response = $this->post('/ajax/fleet/dispatch/check-target', [
            'galaxy' => 1,
            'system' => 1,
            'position' => 5,
            'type' => 1,
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        // All ships must have both capacity fields
        foreach ($data['shipsData'] as $shipId => $shipData) {
            $this->assertArrayHasKey('baseFuelCapacity', $shipData);
            $this->assertArrayHasKey('baseCargoCapacity', $shipData);
        }

        // Small cargo: equal capacities (backward compatibility)
        $this->assertEquals(5000, $data['shipsData'][202]['baseCargoCapacity']);
        $this->assertEquals(5000, $data['shipsData'][202]['baseFuelCapacity']);

        // Espionage probe: cargo=0, fuel=5
        $this->assertEquals(0, $data['shipsData'][210]['baseCargoCapacity']);
        $this->assertEquals(5, $data['shipsData'][210]['baseFuelCapacity']);
    }

    /**
     * Ask about a trip of supply ships to the second planet.
     *
     * @param array<string, int> $data
     */
    private function askAboutTrip(array $data = []): TestResponse
    {
        $target = $this->secondPlanetService?->getPlanetCoordinates() ?? $this->fail('Second planet not found.');

        return $this->post('/ajax/fleet/dispatch/check-target', [
            'galaxy' => $target->galaxy,
            'system' => $target->system,
            'position' => $target->position,
            'type' => 1,
            ...$data,
        ])->assertOk();
    }

    /**
     * Without ships there is nothing to say about the trip, but there is about the destination.
     */
    public function testNoTripWithoutShips(): void
    {
        $this->basicSetup();

        $this->askAboutTrip()->assertJsonPath('trip', null)->assertJsonPath('relation', 'own');
    }

    /**
     * What the player sees before sending a fleet has to be what happens afterwards.
     */
    public function testTripMatchesTheFleetThatIsSent(): void
    {
        $this->basicSetup();
        $this->planetAddResources(new Resources(0, 0, 100000, 0));

        $trip = $this->askAboutTrip(['am202' => 3, 'mission' => 3])->json('trip');
        $this->assertSame(15000, $trip['cargo']);
        $this->assertSame(range(10, 100, 10), array_column($trip['speeds'], 'speed'));

        $units = new UnitCollection();
        $units->addUnit(ObjectService::getUnitObjectByMachineName('small_cargo'), 3);
        $this->sendMissionToSecondPlanet($units, new Resources(0, 0, 0, 0));

        $mission = FleetMission::latest('id')->firstOrFail();
        $fullSpeed = end($trip['speeds']);
        $this->assertSame($fullSpeed['duration'], $mission->time_arrival - $mission->time_departure);
        $this->assertEquals($fullSpeed['fuel'], $mission->deuterium_consumption);
    }

    /**
     * Every mission is listed, and the impossible ones say why when the server knows.
     */
    public function testMissionsAreListedWithReasons(): void
    {
        $this->basicSetup();

        $missions = array_column($this->askAboutTrip(['am202' => 1])->json('missions'), null, 'type');
        $this->assertCount(10, $missions);
        $this->assertTrue($missions[3]['possible']);
        $this->assertTrue($missions[4]['possible']);
        $this->assertFalse($missions[1]['possible']);
        $this->assertFalse($missions[7]['possible']);
    }
}
