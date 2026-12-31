<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use OGame\Enums\Absence;
use OGame\Enums\SimulatedState;
use OGame\Factories\PlanetServiceFactory;
use OGame\Factories\PlayerServiceFactory;
use OGame\GameMissions\MissileMission;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\ChatMessage;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetMission;
use OGame\Models\Highscore;
use OGame\Models\Message;
use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use OGame\Models\Resources;
use OGame\Models\SimulatedPlayer;
use OGame\Models\User;
use OGame\Models\UserTech;
use OGame\Services\BuddyService;
use OGame\Services\ObjectService;
use OGame\Services\PlanetService;
use OGame\Services\SettingsService;
use OGame\Services\SimulatedPlayerService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\IsolatedAccountTestCase;

/**
 * Players run by the game, to be attacked and looted.
 */
class SimulatedPlayerTest extends IsolatedAccountTestCase
{
    private const int ATTACK = 1;
    private const int RECON = 6;

    private SimulatedPlayerService $simulated;
    private SettingsService $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->simulated = resolve(SimulatedPlayerService::class);
        $this->settings = resolve(SettingsService::class);
        $this->settings->set('economy_speed', 5);
        $this->settings->set('fleet_speed_war', 1);
        $this->settings->set('battle_engine', 'php');
    }

    private function add(SimulatedState $state, int $level = 3): SimulatedPlayer
    {
        $player = $this->simulated->create($state, $level);
        $this->assertNotNull($player);

        return $player;
    }

    private function baseOf(SimulatedPlayer $player): Planet
    {
        return Planet::where('user_id', $player->user_id)->orderBy('id')->firstOrFail();
    }

    private function service(Planet $base): PlanetService
    {
        $service = resolve(PlanetServiceFactory::class)->make($base->id, true);
        $this->assertNotNull($service);

        return $service;
    }

    public function testTheSettingDecidesHowManyThereAre(): void
    {
        $this->assertSame(0, Artisan::call('ogamex:simulated-players', ['amount' => 20]));

        $amounts = SimulatedPlayer::all()->countBy(fn (SimulatedPlayer $player): string => $player->state->value)->all();
        ksort($amounts);
        $this->assertSame(['active' => 6, 'inactive' => 7, 'long_inactive' => 5, 'vacation' => 2], $amounts);

        $this->assertSame(0, Artisan::call('ogamex:simulated-players', ['amount' => 10]));
        $this->assertSame(10, SimulatedPlayer::count());

        $users = SimulatedPlayer::pluck('user_id');
        $this->assertSame(0, Artisan::call('ogamex:simulated-players', ['amount' => 0]));
        $this->assertSame(0, SimulatedPlayer::count());
        $this->assertSame(0, User::whereIn('id', $users)->count());
        $this->assertSame(0, Planet::whereIn('user_id', $users)->count());

        $this->assertSame(1, Artisan::call('ogamex:simulated-players', ['amount' => 'many']));
    }

    public function testTheSchedulerFollowsTheSetting(): void
    {
        $this->settings->set('simulated_players', 4);
        $this->assertSame(0, Artisan::call('ogamex:scheduler:advance-simulated-players'));
        $this->assertSame(4, SimulatedPlayer::count());

        $this->settings->set('simulated_players', 0);
        $this->assertSame(0, Artisan::call('ogamex:scheduler:advance-simulated-players'));
        $this->assertSame(0, SimulatedPlayer::count());
    }

    /**
     * @return array<string, array{SimulatedState, Absence|null}>
     */
    public static function states(): array
    {
        return [
            'active' => [SimulatedState::Active, null],
            'inactive' => [SimulatedState::Inactive, Absence::Inactive],
            'long inactive' => [SimulatedState::LongInactive, Absence::LongInactive],
            'on vacation' => [SimulatedState::Vacation, Absence::Vacation],
        ];
    }

    #[DataProvider('states')]
    public function testTheirStateNeverChanges(SimulatedState $state, Absence|null $absence): void
    {
        $player = $this->add($state);
        $this->settings->set('simulated_players', 1);
        $this->assertSame($absence, $player->user->absence());

        // The whole beta, and more.
        for ($day = 0; $day < 30; $day++) {
            $this->travel(12)->hours();
            $this->simulated->maintain();
            $this->assertSame($absence, User::findOrFail($player->user_id)->absence(), "Half day {$day}");
            $this->travel(12)->hours();
            $this->simulated->maintain();
        }
    }

    /**
     * @return array<string, array{int}>
     */
    public static function levels(): array
    {
        $levels = [];
        foreach (range(1, 8) as $level) {
            $levels["level {$level}"] = [$level];
        }

        return $levels;
    }

    #[DataProvider('levels')]
    public function testTheirBasesCouldBeThoseOfAnybody(int $level): void
    {
        $player = $this->add(SimulatedState::Inactive, $level);
        $bases = Planet::where('user_id', $player->user_id)->orderBy('id')->get();
        $this->assertCount(1 + config("simulated.levels.{$level}.colonies"), $bases);

        foreach ($bases as $index => $base) {
            $service = $this->service($base);
            $this->assertGreaterThanOrEqual(0, $service->energy()->get(), "Energy of base {$index}");
            $this->assertLessThanOrEqual($service->getPlanetFieldMax(), $service->getBuildingCount());
            $this->assertGreaterThan(0, $base->metal_production);
            $this->assertGreaterThan(0, $base->metal);
            $this->assertLessThanOrEqual($base->metal_max, $base->metal);

            $baseLevel = $index === 0 ? $level : max(1, $level - 2);
            foreach (array_keys(config("simulated.levels.{$baseLevel}.units") + config("simulated.levels.{$baseLevel}.buildings")) as $object) {
                $this->assertTrue(ObjectService::objectRequirementsMet((string)$object, $service), "{$object} at level {$baseLevel}");
            }
            foreach (array_keys(config("simulated.levels.{$level}.research")) as $research) {
                if ($index === 0) {
                    $this->assertTrue(ObjectService::objectRequirementsMet((string)$research, $service), "{$research} at level {$level}");
                }
            }
        }
    }

    public function testInactivePlayersKeepProducing(): void
    {
        $player = $this->add(SimulatedState::Inactive, 4);
        $base = $this->baseOf($player);
        Planet::whereKey($base->id)->update(['metal' => 0]);

        $this->travel(5)->hours();
        $service = $this->service($base);
        $service->update();

        $this->assertGreaterThan(4 * $base->metal_production, $service->metal()->get());
    }

    public function testActivePlayersRepairAndGrow(): void
    {
        $player = $this->add(SimulatedState::Active, 2);
        $base = $this->baseOf($player);
        $defenses = $base->rocket_launcher;
        Planet::whereKey($base->id)->update(['rocket_launcher' => 0]);

        $this->simulated->visit($player);
        $repaired = $base->refresh()->rocket_launcher;
        $this->assertGreaterThan(0, $repaired);
        $this->assertLessThan($defenses, $repaired);

        // At five times the speed, 14 days are enough to get to the middle of the way.
        $this->travel(14)->days();
        for ($visit = 0; $visit < 8; $visit++) {
            $player->update(['grows_at' => $player->level < 5 ? 1 : $player->grows_at]);
            $this->simulated->visit($player);
        }
        $this->assertSame(5, $player->refresh()->level);
        $this->assertSame(17, $base->refresh()->metal_mine);
        $this->assertSame(8, UserTech::where('user_id', $player->user_id)->firstOrFail()->laser_technology);
        $this->assertSame(2, Planet::where('user_id', $player->user_id)->count());
        $this->assertSame((int)Date::now()->timestamp, (int)$player->user->refresh()->time);
    }

    public function testThoseWhoAreAwayDoNotRepairAnything(): void
    {
        $player = $this->add(SimulatedState::Inactive, 4);
        $this->settings->set('simulated_players', 1);
        $base = $this->baseOf($player);
        Planet::whereKey($base->id)->update(['rocket_launcher' => 0]);

        $this->travel(3)->days();
        $this->simulated->maintain();

        $this->assertSame(0, $base->refresh()->rocket_launcher);
        $this->assertSame(4, $player->refresh()->level);
    }

    public function testNobodyCanEnterWithTheirAccount(): void
    {
        $player = $this->add(SimulatedState::Active);
        $player->user->forceFill(['password' => bcrypt('known')])->save();
        auth()->logout();

        $this->post('/login', ['email' => $player->user->email, 'password' => 'known', '_token' => csrf_token()]);

        $this->assertGuest();
        $this->assertFalse($player->user->canBeImpersonated());
    }

    public function testNoMailIsSentToThem(): void
    {
        $player = $this->add(SimulatedState::Active);

        $this->assertStringEndsWith('.invalid', $player->user->email);
        $this->assertNull($player->user->routeNotificationFor('mail'));
        $this->assertNotNull(User::findOrFail($this->currentUserId)->routeNotificationFor('mail'));
    }

    public function testTheyCannotBeContacted(): void
    {
        $player = $this->add(SimulatedState::Active);

        $this->postJson('/chat/send', ['playerId' => $player->user_id, 'text' => 'Hello', '_token' => csrf_token()])->assertStatus(422);
        $this->assertSame(0, ChatMessage::where('recipient_id', $player->user_id)->count());

        $this->assertCount(0, resolve(BuddyService::class)->searchUsers($player->user->username, $this->currentUserId));
        $this->expectExceptionMessage(__('t_buddies.error.cannot_send_to_user'));
        resolve(BuddyService::class)->sendRequest($this->currentUserId, $player->user_id);
    }

    public function testTheyHavePointsButNoRank(): void
    {
        $player = $this->add(SimulatedState::Inactive, 6);
        Artisan::call('ogamex:scheduler:generate-highscores');
        Artisan::call('ogamex:scheduler:generate-highscore-ranks');

        $score = Highscore::where('player_id', $player->user_id)->firstOrFail();
        $this->assertGreaterThan(1000, $score->general);
        $this->assertNull($score->general_rank);
        $ranks = Highscore::whereNotNull('general_rank')->where('general_rank', '>', 0)->orderBy('general_rank')->pluck('general_rank')->all();
        $this->assertSame(range(1, count($ranks)), array_map(intval(...), $ranks));
    }

    public function testTheMapShowsTheirStateAndWhoRunsThem(): void
    {
        $player = $this->add(SimulatedState::LongInactive);
        $base = $this->baseOf($player);

        $bases = $this->get("ajax/continent?continent={$base->galaxy}")->assertOk()->json('bases');
        $found = array_values(array_filter($bases, fn (array $one): bool => $one['region'] === $base->system && $one['location'] === $base->planet));
        $this->assertSame('long_inactive', $found[0]['absence']);

        $row = $this->rowOf($base);
        $this->assertSame('long_inactive', $row['player']['absence']);
        $this->assertTrue($row['player']['isSimulated']);
        $this->assertFalse($row['player']['actions']['message']['available']);
        $this->assertFalse($row['player']['actions']['highscore']['available']);

        $this->settings->set('simulated_players_marked', 0);
        $this->assertFalse($this->rowOf($base)['player']['isSimulated']);
    }

    /**
     * @return array<string, mixed>
     */
    private function rowOf(Planet $base): array
    {
        $rows = $this->post('ajax/galaxy', ['galaxy' => $base->galaxy, 'system' => $base->system, '_token' => csrf_token()])->assertOk()->json('system.galaxyContent');

        return array_column($rows, null, 'position')[$base->planet];
    }

    public function testTheyCanBeAttackedAndLooted(): void
    {
        $this->planetAddUnit('cruiser', 200);
        $this->planetAddUnit('large_cargo', 100);
        $this->planetAddResources(new Resources(0, 0, 5000000, 0));
        $player = $this->add(SimulatedState::Inactive, 3);
        $base = $this->baseOf($player);
        $stock = $base->metal;

        $mission = $this->attack($base)->json();
        $this->assertTrue($mission['success'], json_encode($mission) ?: '');

        // While the fleet is on its way, its target stays on the map.
        $this->assertSame(0, Artisan::call('ogamex:simulated-players', ['amount' => 0]));
        $this->assertSame(1, SimulatedPlayer::count());

        $this->travel(10)->days();
        $this->get('/overview')->assertOk();
        $this->travel(10)->days();
        $this->get('/overview')->assertOk();

        $return = FleetMission::whereNotNull('parent_id')->where('user_id', $this->currentUserId)->firstOrFail();
        $this->assertGreaterThan(0, $return->metal);
        $this->assertGreaterThan(0, $stock);
        $this->assertGreaterThan(0, Message::where('user_id', $this->currentUserId)->whereNotNull('battle_report_id')->count());
        $this->assertSame(0, Message::where('user_id', $player->user_id)->count());

        // Their account can go, and the report of the battle can still be read.
        $this->assertSame(0, Artisan::call('ogamex:simulated-players', ['amount' => 0]));
        $this->assertSame(0, SimulatedPlayer::count());
        $this->get('/messages')->assertOk();
    }

    private function attack(Planet $base, int $mission = self::ATTACK): TestResponse
    {
        $units = $mission === self::ATTACK ? ['cruiser' => 200, 'large_cargo' => 100] : ['espionage_probe' => 1];
        $order = [];
        foreach ($units as $name => $amount) {
            $order['am' . ObjectService::getUnitObjectByMachineName($name)->id] = $amount;
        }

        return $this->post('/ajax/fleet/dispatch/send-fleet', [
            'galaxy' => $base->galaxy, 'system' => $base->system, 'position' => $base->planet, 'type' => 1, 'mission' => $mission, 'speed' => 10,
            'metal' => 0, 'crystal' => 0, 'deuterium' => 0, '_token' => csrf_token(), ...$order,
        ]);
    }

    public function testThoseOnVacationAreSafe(): void
    {
        $this->planetAddUnit('cruiser', 200);
        $this->planetAddUnit('large_cargo', 100);
        $this->planetAddUnit('espionage_probe', 5);
        $this->planetAddResources(new Resources(0, 0, 5000000, 0));
        $base = $this->baseOf($this->add(SimulatedState::Vacation));

        $this->assertFalse($this->attack($base)->json('success'));
        $this->assertFalse($this->attack($base, self::RECON)->json('success'));
        $this->assertFalse($this->rowOf($base)['actions']['canEspionage']);

        $this->assertSame([0, 0, 0], [(int)$base->metal_production, (int)$base->crystal_production, (int)$base->deuterium_production]);

        $stock = $base->metal;
        $this->travel(2)->days();
        $service = $this->service($base);
        $service->update();
        $this->assertEqualsWithDelta($stock, $service->metal()->get(), 1);
    }

    public function testMissilesDoNotReachThoseOnVacation(): void
    {
        $this->playerSetResearchLevel('impulse_drive', 4);
        $this->planetAddUnit('interplanetary_missile', 2);
        $player = $this->add(SimulatedState::Vacation);
        $base = $this->baseOf($player);
        $home = $this->planetService->getPlanetCoordinates();
        $free = array_values(array_diff(range(1, 10), Planet::where('galaxy', $home->galaxy)->where('system', $home->system)->pluck('planet')->all()))[0];
        Planet::whereKey($base->id)->update(['galaxy' => $home->galaxy, 'system' => $home->system, 'planet' => $free]);
        $base->refresh();

        $isPossible = fn (): bool => resolve(MissileMission::class)
            ->isMissionPossible($this->planetService, new Coordinate($home->galaxy, $home->system, $free), PlanetType::Planet, new UnitCollection())->possible;
        $launch = fn (): TestResponse => $this->postJson('/ajax/galaxy/missile-attack', [
            'galaxy' => $home->galaxy, 'system' => $home->system, 'position' => $free, 'type' => 1, 'missile_count' => 1, 'target_priority' => 0,
        ]);
        $this->assertFalse($this->rowOf($base)['actions']['canMissileAttack']);
        $this->assertFalse($isPossible());
        $launch()->assertStatus(400);

        User::whereKey($player->user_id)->update(['vacation_mode' => false]);
        $this->app->forgetInstance(PlayerServiceFactory::class);
        $this->app->forgetInstance(PlanetServiceFactory::class);
        $this->assertTrue($isPossible());
        $this->assertTrue($this->rowOf($base)['actions']['canMissileAttack']);
        $launch()->assertOk();
    }

    public function testTheyLeaveRoomForRealPlayers(): void
    {
        $this->settings->set('systems_per_galaxy', 10);
        $this->settings->set('simulated_players', 500);
        config(['simulated.states' => ['inactive' => ['share' => 1, 'levels' => [1 => 1]]]]);
        $this->simulated->settle(80);

        $most = Planet::whereIn('user_id', SimulatedPlayer::select('user_id'))->selectRaw('COUNT(*) AS amount')->groupBy('galaxy', 'system')->pluck('amount')->max();
        $this->assertLessThanOrEqual($this->settings->positionsPerSystem() - config('simulated.free_locations'), $most);
    }

    public function testTheFirstRealPlayerIsStillTheAdministrator(): void
    {
        $player = $this->add(SimulatedState::Active);

        $this->assertFalse($player->user->hasRole('admin'));
        $this->assertSame(0, $player->user->darkMatterTransactions()->count());
    }
}
