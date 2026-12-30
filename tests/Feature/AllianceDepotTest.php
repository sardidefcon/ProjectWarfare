<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Factories\PlanetServiceFactory;
use OGame\Models\BuddyRequest;
use OGame\Models\FleetMission;
use OGame\Models\Resources;
use OGame\Models\User;
use Tests\IsolatedAccountTestCase;

/**
 * The page of the Allied Supply Depot.
 */
class AllianceDepotTest extends IsolatedAccountTestCase
{
    /**
     * Without the building there is nothing to show, and outposts never have one.
     */
    public function testNoDepot(): void
    {
        $this->assertNull($this->depot());

        $this->planetSetObjectLevel('alliance_depot', 1);
        $this->assertSame(['level' => 1, 'maxHours' => 32, 'fleets' => []], $this->depot());

        $moon = resolve(PlanetServiceFactory::class)->createMoonForPlanet($this->planetService, 2000000, 20);
        $this->get('/overview?cp=' . $moon->getPlanetId())->assertOk();
        $this->assertNull($this->depot());
    }

    /**
     * Allied fleets at the base and at its outpost are shown with what they use.
     */
    public function testFleets(): void
    {
        $this->planetSetObjectLevel('alliance_depot', 1);
        $moon = resolve(PlanetServiceFactory::class)->createMoonForPlanet($this->planetService, 2000000, 20);
        $ally = User::factory()->create();
        $here = $this->hold($ally->id, $this->planetService->getPlanetId(), ['cruiser' => 2, 'espionage_probe' => 3]);
        $above = $this->hold($ally->id, $moon->getPlanetId(), ['battle_ship' => 1]);

        $fleets = $this->depot()['fleets'] ?? [];
        $this->assertSame([$here, $above], array_column($fleets, 'id'));
        $this->assertSame($ally->username, $fleets[0]['commander']);
        $this->assertSame(['cruiser' => 2, 'espionage_probe' => 3], array_column($fleets[0]['ships'], 'amount', 'object'));
        $this->assertSame(603, $fleets[0]['fuelInTenHours']);
        $this->assertTrue($fleets[1]['canExtend']);

        // Supplies reach the outpost as well, but only for comrades.
        $this->planetAddResources(new Resources(0, 0, 1000, 0));
        $order = ['fleet_mission_id' => $above, 'extension_hours' => 2];
        $this->postJson('/ajax/alliance-depot/send-supply-rocket', $order)->assertOk()->assertJsonPath('success', false);

        $request = new BuddyRequest();
        $request->forceFill(['sender_user_id' => $ally->id, 'receiver_user_id' => $this->currentUserId, 'status' => BuddyRequest::STATUS_ACCEPTED])->save();
        $this->postJson('/ajax/alliance-depot/send-supply-rocket', $order)->assertOk()->assertJsonPath('success', true)->assertJsonPath('deuterium_cost', 120);
        $this->assertSame($fleets[1]['leaves'] + 7200, $this->depot()['fleets'][1]['leaves'] ?? null);
    }

    /**
     * @param array<string, int> $ships
     */
    private function hold(int $userId, int $baseId, array $ships): int
    {
        $now = (int)Date::now()->timestamp;
        $mission = new FleetMission();
        $mission->forceFill([
            'user_id' => $userId, 'mission_type' => 5, 'planet_id_from' => $this->secondPlanetService?->getPlanetId(), 'planet_id_to' => $baseId,
            'galaxy_to' => 1, 'system_to' => 1, 'position_to' => 1, 'type_to' => 1, 'type_from' => 1,
            'time_departure' => $now - 7200, 'time_holding' => 7200, 'time_arrival' => $now + 3600,
            ...$ships,
        ])->save();

        return $mission->id;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function depot(): array|null
    {
        return $this->interfaceState($this->get('/depot')->assertOk())['depot'];
    }
}
