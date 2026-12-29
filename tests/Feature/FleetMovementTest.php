<?php

namespace Tests\Feature;

use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\Enums\PlanetType;
use OGame\Models\Resources;
use OGame\Services\FleetMissionService;
use OGame\Services\ObjectService;
use Tests\FleetDispatchTestCase;

/**
 * Test the fleet movement page functionality.
 */
class FleetMovementTest extends FleetDispatchTestCase
{
    /**
     * @var int The mission type for the test.
     */
    protected int $missionType = 3; // Transport

    /**
     * @var string The mission name for the test, displayed in UI.
     */
    protected string $missionName = 'Transport';

    /**
     * Prepare the planet for the test so it has the required buildings and research.
     *
     * @return void
     */
    protected function basicSetup(): void
    {
        $this->planetSetObjectLevel('robot_factory', 2);
        $this->planetSetObjectLevel('shipyard', 1);
        $this->planetSetObjectLevel('research_lab', 1);
        $this->playerSetResearchLevel('energy_technology', 1);
        $this->playerSetResearchLevel('combustion_drive', 1);
        $this->planetAddUnit('small_cargo', 5);
        $this->planetAddUnit('espionage_probe', 5);
        $this->planetAddResources(new Resources(5000, 5000, 100000, 0));
    }

    /**
     * Fleets that the page hands to the interface.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fleetsOnPage(): array
    {
        return $this->interfaceState($this->get('/fleet/movement')->assertStatus(200))['fleets'];
    }

    /**
     * Send supply ships to the second planet.
     */
    private function sendSupplyShips(int $amount = 1): void
    {
        $units = new UnitCollection();
        $units->addUnit(ObjectService::getUnitObjectByMachineName('small_cargo'), $amount);
        $this->sendMissionToSecondPlanet($units, new Resources(100, 100, 0, 0));
    }

    /**
     * The page opens without fleets at sea too, and says so.
     */
    public function testFleetMovementWithoutFleets(): void
    {
        $this->get('/fleet/movement')->assertSee('data-screen="sea"', false);
        $this->assertSame([], $this->fleetsOnPage());
    }

    /**
     * Test that fleet movement page shows active fleets.
     */
    public function testFleetMovementShowsActiveFleets(): void
    {
        $this->basicSetup();
        $this->sendSupplyShips();

        [$fleet] = $this->fleetsOnPage();
        $this->assertSame('Transport', $fleet['mission']);
        $this->assertSame($this->secondPlanetService?->getPlanetName(), $fleet['to']['name']);
    }

    /**
     * Test that an own transport is not shown as a threat.
     */
    public function testFleetMovementTransportIsFriendly(): void
    {
        $this->basicSetup();
        $this->sendSupplyShips();

        $this->assertSame('friendly', $this->fleetsOnPage()[0]['status']);
    }

    /**
     * Test that own drones are not shown as a threat.
     */
    public function testFleetMovementEspionageIsFriendly(): void
    {
        $this->basicSetup();

        // Get a foreign planet to spy on
        $foreignPlanet = $this->createForeignPlanet();

        // Get espionage probe object ID
        $espionageProbe = ObjectService::getUnitObjectByMachineName('espionage_probe');

        // Send espionage mission
        $post = $this->post('/ajax/fleet/dispatch/send-fleet', [
            'galaxy' => $foreignPlanet->getPlanetCoordinates()->galaxy,
            'system' => $foreignPlanet->getPlanetCoordinates()->system,
            'position' => $foreignPlanet->getPlanetCoordinates()->position,
            'type' => PlanetType::Planet->value,
            'mission' => 6, // Espionage
            'metal' => 0,
            'crystal' => 0,
            'deuterium' => 0,
            '_token' => csrf_token(),
            'speed' => 10,
            'am' . $espionageProbe->id => 1,
        ]);
        $post->assertStatus(200);

        [$fleet] = $this->fleetsOnPage();
        $this->assertSame(6, $fleet['type']);
        $this->assertSame('friendly', $fleet['status']);
    }

    /**
     * Test that a fleet says when it will be home.
     */
    public function testFleetMovementShowsReturnTripInSameRow(): void
    {
        $this->basicSetup();
        $this->sendSupplyShips();

        [$fleet] = $this->fleetsOnPage();
        $this->assertSame($fleet['end'] - $fleet['start'], $fleet['home'] - $fleet['end']);
    }

    /**
     * Test that recall button is shown for active missions.
     */
    public function testFleetMovementShowsRecallButton(): void
    {
        $this->basicSetup();
        $this->sendSupplyShips();

        $this->assertTrue($this->fleetsOnPage()[0]['recallable']);
    }

    /**
     * Test that recall button works from fleet movement page.
     */
    public function testFleetMovementRecallWorks(): void
    {
        $this->basicSetup();

        // Assert we start with 5 small cargo
        $response = $this->get('/shipyard');
        $this->assertObjectLevelOnPage($response, 'small_cargo', 5);

        // Send fleet to the second planet
        $unitCollection = new UnitCollection();
        $unitCollection->addUnit(ObjectService::getUnitObjectByMachineName('small_cargo'), 1);
        $this->sendMissionToSecondPlanet($unitCollection, new Resources(100, 100, 0, 0));

        // Get fleet mission ID
        $fleetMissionService = resolve(FleetMissionService::class, ['player' => $this->planetService->getPlayer()]);
        $fleetMission = $fleetMissionService->getActiveFleetMissionsForCurrentPlayer()->first();
        if ($fleetMission === null) {
            $this->fail('Fleet mission not found.');
        }

        // Advance time by 1 minute
        $this->travel(1)->minutes();

        // Recall the fleet
        $response = $this->post('/ajax/fleet/dispatch/recall-fleet', [
            'fleet_mission_id' => $fleetMission->id,
            '_token' => csrf_token(),
        ]);
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Fleet movement page should show return mission
        [$fleet] = $this->fleetsOnPage();
        $this->assertTrue($fleet['returning']);
        $this->assertFalse($fleet['recallable']);
        $this->assertNull($fleet['home']);
    }

    /**
     * Test that fleets to a base are marked as such.
     */
    public function testFleetMovementShowsPlanetIcons(): void
    {
        $this->basicSetup();
        $this->sendSupplyShips();

        $this->assertSame(PlanetType::Planet->value, $this->fleetsOnPage()[0]['to']['type']);
    }

    /**
     * Test that fleets to an outpost are marked as such.
     */
    public function testFleetMovementShowsMoonIcons(): void
    {
        $this->basicSetup();

        // Send fleet to the moon
        $unitCollection = new UnitCollection();
        $unitCollection->addUnit(ObjectService::getUnitObjectByMachineName('small_cargo'), 1);

        $coordinates = $this->moonService->getPlanetCoordinates();
        $this->dispatchFleet($coordinates, $unitCollection, new Resources(100, 100, 0, 0), PlanetType::Moon);

        $this->assertSame(PlanetType::Moon->value, $this->fleetsOnPage()[0]['to']['type']);
    }

    /**
     * Test that fleet movement page shows fleet unit count and details.
     */
    public function testFleetMovementShowsFleetDetails(): void
    {
        $this->basicSetup();
        $this->sendSupplyShips(3);

        [$fleet] = $this->fleetsOnPage();
        $this->assertSame([['object' => 'small_cargo', 'name' => 'Supply Ship', 'amount' => 3]], $fleet['units']);
        $this->assertEquals([100, 100], array_slice($fleet['cargo'], 0, 2));
    }

    /**
     * Test that multiple active fleets are shown.
     */
    public function testFleetMovementShowsMultipleFleets(): void
    {
        $this->basicSetup();

        // Increase fleet slots by setting computer technology
        $this->playerSetResearchLevel('computer_technology', 5);

        // Send first fleet
        $unitCollection1 = new UnitCollection();
        $unitCollection1->addUnit(ObjectService::getUnitObjectByMachineName('small_cargo'), 1);
        $this->sendMissionToSecondPlanet($unitCollection1, new Resources(100, 0, 0, 0));

        // Send second fleet to moon
        $unitCollection2 = new UnitCollection();
        $unitCollection2->addUnit(ObjectService::getUnitObjectByMachineName('small_cargo'), 1);
        $coordinates = $this->moonService->getPlanetCoordinates();
        $this->dispatchFleet($coordinates, $unitCollection2, new Resources(0, 100, 0, 0), PlanetType::Moon);

        $this->assertEqualsCanonicalizing(
            [$this->secondPlanetService?->getPlanetName(), $this->moonService->getPlanetName()],
            array_column(array_column($this->fleetsOnPage(), 'to'), 'name')
        );
    }

    /**
     * Test that return trip is not shown as separate row.
     */
    public function testFleetMovementReturnTripNotSeparateRow(): void
    {
        $this->basicSetup();
        $this->sendSupplyShips();

        $this->assertCount(1, $this->fleetsOnPage());
    }

    /**
     * Test that fleet slots info is shown on movement page.
     */
    public function testFleetMovementShowsFleetSlots(): void
    {
        $this->basicSetup();
        $this->sendSupplyShips();

        $state = $this->interfaceState($this->get('/fleet/movement'));
        $this->assertSame(1, $state['fleetSlots']['used']);
        $this->assertGreaterThanOrEqual(1, $state['fleetSlots']['max']);
    }

    /**
     * Regression test for #1446: /fleet/movement must not 500 when a moon destruction fleet is active.
     */
    public function testFleetMovementShowsMoonDestructionMission(): void
    {
        $this->missionType = 9; // Moon Destruction

        $this->planetAddUnit('deathstar', 1);
        $this->playerSetResearchLevel('computer_technology', 5);
        $this->planetAddResources(new Resources(0, 0, 100000, 0));

        $unitCollection = new UnitCollection();
        $unitCollection->addUnit(ObjectService::getUnitObjectByMachineName('deathstar'), 1);
        $this->sendMissionToOtherPlayerMoon($unitCollection, new Resources(0, 0, 0, 0));

        $this->assertSame('Outpost Strike', $this->fleetsOnPage()[0]['mission']);
    }
}
