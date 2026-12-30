<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use OGame\Factories\GameMessageFactory;
use OGame\Factories\PlayerServiceFactory;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\DebrisField;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetMission;
use OGame\Models\Highscore;
use OGame\Models\Message;
use OGame\Models\PiratePlatform;
use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\Services\FleetMissionService;
use OGame\Services\ObjectService;
use OGame\Services\PlatformService;
use OGame\Services\SettingsService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\IsolatedAccountTestCase;

/**
 * Oil platforms taken by the pirates of the Black Tide.
 */
class PlatformTest extends IsolatedAccountTestCase
{
    private const int ATTACK = 1;
    private const int RECON = 6;

    private PlatformService $platforms;
    private SettingsService $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->platforms = resolve(PlatformService::class);
        $this->settings = resolve(SettingsService::class);
        // Only the platforms that each test puts on the map.
        // Only what each test is about gives or takes Influence.
        config(['missions.week.influence' => 0]);
        $this->settings->set('platform_regions', 0);
        $this->settings->set('fleet_speed_war', 1);
        $this->settings->set('battle_engine', 'rust');
        FleetMission::whereNotNull('platform_id')->delete();
        PiratePlatform::query()->delete();
        DebrisField::where('planet', $this->settings->platformPosition())->delete();

        $this->switchToFirstPlanet();
        $this->planetAddResources(new Resources(0, 0, 1000000, 0));
    }

    private function platform(int $level = 1, int $days = 3, int|null $userId = null): PiratePlatform
    {
        $coordinates = $this->planetService->getPlanetCoordinates();

        return $this->platforms->create($coordinates->galaxy, $coordinates->system, $level, (int)Date::now()->timestamp + $days * 86400, $userId);
    }

    /**
     * @param array<string, int> $ships
     * @return array<string, int|string|null>
     */
    private function order(array $ships, int $mission): array
    {
        $coordinates = $this->planetService->getPlanetCoordinates();
        $units = [];
        foreach ($ships as $machineName => $amount) {
            $units['am' . ObjectService::getUnitObjectByMachineName($machineName)->id] = $amount;
        }

        return [
            'galaxy' => $coordinates->galaxy,
            'system' => $coordinates->system,
            'position' => $this->settings->platformPosition(),
            'type' => PlanetType::Platform->value,
            'mission' => $mission,
            'speed' => 10,
            '_token' => csrf_token(),
            ...$units,
        ];
    }

    /**
     * @param array<string, int> $ships
     */
    private function send(array $ships, int $mission = self::ATTACK): FleetMission
    {
        foreach ($ships as $machineName => $amount) {
            $this->planetAddUnit($machineName, $amount);
        }
        $this->post('/ajax/fleet/dispatch/send-fleet', $this->order($ships, $mission))->assertOk()->assertJson(['success' => true]);

        return FleetMission::where('user_id', $this->currentUserId)->whereNull('parent_id')->latest('id')->firstOrFail();
    }

    private function arrive(FleetMission $mission): void
    {
        $this->travelTo(Date::createFromTimestamp($mission->time_arrival + 1));
        $this->get('/overview')->assertOk();
    }

    private function lastMessage(string $key): Message
    {
        return Message::where('user_id', $this->currentUserId)->where('key', $key)->latest('id')->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function details(string $key): array
    {
        return GameMessageFactory::createGameMessage($this->lastMessage($key))->getDetails() ?? [];
    }

    private function region(): TestResponse
    {
        $coordinates = $this->planetService->getPlanetCoordinates();

        return $this->post('/ajax/galaxy', ['galaxy' => $coordinates->galaxy, 'system' => $coordinates->system, '_token' => csrf_token()])->assertOk();
    }

    private function wreckage(): int
    {
        $coordinates = $this->planetService->getPlanetCoordinates();

        return $this->platforms->wreckage($coordinates->galaxy)[$coordinates->system] ?? 0;
    }

    public function testEveryContinentHasItsShareOfPlatforms(): void
    {
        $this->settings->set('platform_regions', 5);
        $this->assertSame(0, Artisan::call('ogamex:scheduler:advance-platforms'));

        $share = intdiv($this->settings->systemsPerGalaxy(), 5);
        $platforms = PiratePlatform::all();
        $this->assertCount($share * $this->settings->numberOfGalaxies(), $platforms);
        $this->assertSame([$share], $platforms->countBy('galaxy')->unique()->values()->all());
        $this->assertCount($platforms->count(), $platforms->unique(fn (PiratePlatform $platform): string => "{$platform->galaxy}:{$platform->system}"));

        // A platform that was destroyed is not replaced until its time is over.
        $gone = $platforms->firstOrFail();
        $gone->update(['destroyed_at' => Date::now()->timestamp]);
        $this->platforms->maintain();
        $this->assertSame($platforms->count(), PiratePlatform::count());

        $this->travelTo(Date::createFromTimestamp($gone->expires_at));
        $this->platforms->maintain();
        $this->assertSame($share, PiratePlatform::where('galaxy', $gone->galaxy)->where('expires_at', '>', $gone->expires_at)->count());
    }

    public function testMapShowsLevelButNotGarrison(): void
    {
        $platform = $this->platform(4);
        $expected = [
            'region' => $platform->system,
            'location' => $this->settings->platformPosition(),
            'level' => 4,
            'expiresAt' => $platform->expires_at,
            'fuel' => 250000,
            'influence' => 250,
            'maxPoints' => null,
            'tooStrong' => false,
        ];

        $this->assertSame([$expected], $this->get("ajax/continent?continent={$platform->galaxy}")->assertOk()->json('platforms'));
        $region = $this->region()->json('system.platform');
        $this->assertSame($expected, $region);
        $this->assertSame(['src', 'left', 'top', 'width', 'label'], array_keys($this->region()->json('system.offshore')));
    }

    public function testTrainingPlatformIsOnlyForOnePlayer(): void
    {
        $platform = $this->platform(userId: User::factory()->create()->id);

        $this->assertSame([], $this->get("ajax/continent?continent={$platform->galaxy}")->json('platforms'));
        $this->assertNull($this->region()->json('system.platform'));
        $this->planetAddUnit('light_fighter', 1);
        $this->post('/ajax/fleet/dispatch/send-fleet', $this->order(['light_fighter' => 1], self::ATTACK))->assertJson(['success' => false]);

        $platform->update(['user_id' => $this->currentUserId]);
        $this->assertSame(1, $this->region()->json('system.platform.level'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function engines(): array
    {
        return ['rust' => ['rust'], 'php' => ['php']];
    }

    #[DataProvider('engines')]
    public function testWhoeverDestroysAPlatformTakesEverythingThatFits(string $engine): void
    {
        $this->settings->set('battle_engine', $engine);
        $platform = $this->platform(1);
        $platform->update(['influence' => 250]);
        $influence = User::findOrFail($this->currentUserId)->dark_matter;

        $mission = $this->send(['battle_ship' => 20]);
        $this->assertSame($platform->id, $mission->platform_id);
        $this->arrive($mission);

        $platform->refresh();
        $this->assertSame($mission->time_arrival, $platform->destroyed_at);
        $this->assertSame($this->currentUserId, $platform->destroyed_by);
        $this->assertSame($influence + 250, User::findOrFail($this->currentUserId)->dark_matter);

        $report = $this->details('battle_report');
        $this->assertSame('attacker', $report['winner']);
        $this->assertSame([0, 0, 5000], $report['loot']);
        $this->assertSame(250, $report['influence']);
        $this->assertSame(['name' => 'Platform, level 1', 'coordinates' => $report['place']['coordinates'], 'type' => PlanetType::Platform->value], $report['place']);
        $this->assertSame('Black Tide', $report['defender']['name']);
        $this->assertSame(['armed_boat'], array_column($report['defender']['units'], 'object'));
        $this->assertSame([], $report['repaired']);
        $this->assertSame([], $report['wreck']);
        $this->assertSame(0, $report['outpostChance']);

        // The wreckage stays there for anyone, although the platform is gone.
        $this->assertSame(array_sum($report['debris']), $this->wreckage());
        $this->assertGreaterThan(0, $this->wreckage());
        $this->assertNull($this->region()->json('system.platform'));

        $return = FleetMission::where('parent_id', $mission->id)->firstOrFail();
        // Half of the fuel of the trip comes back with any attack.
        $this->assertSame((int)(5000 + $mission->deuterium_consumption / 2), (int)$return->deuterium);
        $this->arrive($return);
        $this->assertSame(20, Planet::findOrFail($this->currentPlanetId)->battle_ship);
    }

    public function testSmallShipsLeavePartOfTheFuel(): void
    {
        $this->platform(1);
        $this->arrive($this->send(['light_fighter' => 60]));

        $this->assertLessThanOrEqual(3000, $this->details('battle_report')['loot'][2]);
    }

    public function testAFailedAttackWeakensThePlatform(): void
    {
        $platform = $this->platform(5);
        $before = $platform->units;
        $this->arrive($this->send(['battle_ship' => 60]));

        $platform->refresh();
        $this->assertNull($platform->destroyed_at);
        $this->assertSame(1000000, $platform->fuel);
        $this->assertLessThan($before['armed_boat'], $platform->units['armed_boat']);
        $this->assertSame([0, 0, 0], $this->details('battle_report')['loot']);
    }

    public function testFleetFindsThePlatformInFlames(): void
    {
        $this->platform(1);
        $this->planetAddUnit('light_fighter', 1);
        $first = $this->send(['battle_ship' => 20]);
        $this->travel(10)->seconds();
        $second = $this->send(['battle_ship' => 5]);
        $this->arrive($second);

        $this->assertNotNull(FleetMission::findOrFail($first->id)->processed);
        $message = GameMessageFactory::createGameMessage($this->lastMessage('platform_destroyed'));
        $this->assertStringContainsString('in flames, sinking', $message->getBody());
        $this->assertStringContainsString('Salvage Ships', $message->getBody());
        $this->assertStringNotContainsString('undefined', $message->getBody());
        $return = FleetMission::where('parent_id', $second->id)->firstOrFail();
        $this->assertSame(5, $return->battle_ship);
        $this->assertSame(1, Message::where('user_id', $this->currentUserId)->where('key', 'battle_report')->count());
    }

    public function testFleetFindsThePlatformAbandoned(): void
    {
        $platform = $this->platform(1);
        $mission = $this->send(['espionage_probe' => 1], self::RECON);
        $platform->update(['expires_at' => $mission->time_arrival - 1]);
        $this->arrive($mission);

        $this->assertStringContainsString('already gone', GameMessageFactory::createGameMessage($this->lastMessage('platform_abandoned'))->getBody());
        $this->assertSame(1, FleetMission::where('parent_id', $mission->id)->firstOrFail()->espionage_probe);
    }

    public function testTheFirstToArriveFightsFirstEvenIfOffline(): void
    {
        $platform = $this->platform(1);
        $rival = $this->createForeignPlanet();
        $rival->addUnit('battle_ship', 20);
        $rival->addResources(new Resources(0, 0, 1000000, 0));
        $rivalId = (int)$rival->getPlayer()?->getId();

        $mission = $this->send(['battle_ship' => 20]);
        $target = $this->order([], self::ATTACK);
        $units = new UnitCollection();
        $units->addUnit(ObjectService::getUnitObjectByMachineName('battle_ship'), 20);
        $player = resolve(PlayerServiceFactory::class)->make($rivalId);
        $theirs = resolve(FleetMissionService::class, ['player' => $player])->createNewFromPlanet(
            $rival,
            new Coordinate((int)$target['galaxy'], (int)$target['system'], (int)$target['position']),
            PlanetType::Platform,
            self::ATTACK,
            $units,
            new Resources(0, 0, 0, 0),
            10,
        );
        FleetMission::whereKey($theirs->id)->update(['time_arrival' => $mission->time_arrival - 5]);
        $this->arrive($mission);

        $this->assertSame($rivalId, $platform->refresh()->destroyed_by);
        $this->assertSame(1, FleetMission::where('parent_id', $theirs->id)->count());
        $this->assertSame($this->currentUserId, $this->lastMessage('platform_destroyed')->user_id);
    }

    public function testArrivalsAreSettledWhenSomeoneLooksAtTheMap(): void
    {
        $platform = $this->platform(1);
        $mission = $this->send(['battle_ship' => 20]);
        $this->travelTo(Date::createFromTimestamp($mission->time_arrival + 1));
        $this->platforms->maintain();

        $this->assertNotNull($platform->refresh()->destroyed_at);
        $this->platforms->maintain();
        $this->assertSame(1, FleetMission::where('parent_id', $mission->id)->count());
    }

    public function testLowLevelsAreForPlayersWithFewPoints(): void
    {
        $this->platform(1);
        Highscore::updateOrCreate(['player_id' => $this->currentUserId], ['general' => config('platforms.levels.1.max_points') + 1]);
        $this->planetAddUnit('light_fighter', 5);
        $this->planetAddUnit('espionage_probe', 5);

        $attack = $this->post('/ajax/fleet/dispatch/check-target', $this->order(['light_fighter' => 5], self::ATTACK))->assertOk();
        $this->assertFalse($attack->json('orders.1'));
        $this->assertSame('pirate', $attack->json('relation'));
        $this->assertSame('Platform, level 1', $attack->json('targetPlanet.name'));
        $this->assertStringContainsString('1,000 points', array_column($attack->json('missions'), 'reason', 'type')[self::ATTACK]);
        $this->post('/ajax/fleet/dispatch/send-fleet', $this->order(['light_fighter' => 5], self::ATTACK))->assertJson(['success' => false]);

        // Anyone can have a look.
        $this->post('/ajax/fleet/dispatch/send-fleet', $this->order(['espionage_probe' => 5], self::RECON))->assertJson(['success' => true]);
    }

    public function testReconnaissanceShowsTheGarrison(): void
    {
        $platform = $this->platform(3);
        $this->playerSetResearchLevel('espionage_technology', 10);
        $this->arrive($this->send(['espionage_probe' => 10], self::RECON));

        $report = $this->details('espionage_report');
        $this->assertSame('Platform, level 3', $report['place']['name']);
        $this->assertSame('Black Tide', $report['player']);
        $this->assertSame([0, 0, 75000], $report['stock']);
        $garrison = [...array_column($report['ships'], 'amount', 'object'), ...array_column($report['defenses'], 'amount', 'object')];
        $this->assertEqualsCanonicalizing($platform->units, $garrison);
        $this->assertSame([], $report['buildings']);
        $this->assertNotSame([], $report['research']);
    }

    public function testPiratesShootDownDronesOfPlayersWithoutExperience(): void
    {
        $platform = $this->platform(5);
        $before = $platform->units;
        $this->arrive($mission = $this->send(['espionage_probe' => 3], self::RECON));

        $this->assertSame(0, FleetMission::where('parent_id', $mission->id)->count());
        $this->assertSame('recon', $this->details('espionage_report')['kind']);
        $this->lastMessage('fleet_lost_contact');
        $this->assertEquals($before, $platform->refresh()->units);
    }

    public function testNobodyElseCanHaveTheUnitsOfThePirates(): void
    {
        foreach (ObjectService::getPirateObjects() as $unit) {
            $this->assertNotContains($unit, ObjectService::getUnitObjects());
            $this->post('/shipyard/add-buildrequest', ['_token' => csrf_token(), 'technologyId' => $unit->id, 'amount' => 1]);
        }
        $this->assertDatabaseMissing('unit_queues', ['planet_id' => $this->currentPlanetId]);

        $this->platform(1);
        $this->post('/ajax/fleet/dispatch/send-fleet', $this->order(['armed_boat' => 5], self::ATTACK))->assertUnprocessable();
    }

    public function testFleetListNamesThePlatform(): void
    {
        $this->platform(2);
        $this->send(['light_fighter' => 3]);

        $fleet = $this->interfaceState($this->get('/fleet/movement'))['fleets'][0];
        $this->assertSame('Platform, level 2', $fleet['to']['name']);
        $this->assertFalse($fleet['canInvite']);
    }
}
