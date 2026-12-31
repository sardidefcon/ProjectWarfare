<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use OGame\Models\Auction;
use OGame\Models\BuildingQueue;
use OGame\Models\DebrisField;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetMission;
use OGame\Models\PiratePlatform;
use OGame\Models\PlayerMission;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\Services\MissionService;
use OGame\Services\ObjectService;
use OGame\Services\PlanetService;
use OGame\Services\PlatformService;
use OGame\Services\SettingsService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\IsolatedAccountTestCase;

/**
 * Missions of the day and of the week. Every test begins on a Monday at midnight.
 */
class MissionTest extends IsolatedAccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $settings = resolve(SettingsService::class);
        $settings->set('platform_regions', 0);
        $settings->set('fleet_speed_war', 1);
        $settings->set('fleet_speed_peaceful', 1);
    }

    /**
     * Test that a player who is starting only gets what is possible, and the others later.
     */
    public function testBeginnersGetWhatTheyCanDo(): void
    {
        $missions = $this->missions();
        $this->assertSame(['login'], array_column($missions['day']['missions'], 'kind'));
        $this->assertSame(['upgrade'], array_column($missions['week']['missions'], 'kind'));
        $this->assertSame([3, 5], [$missions['day']['locked'], $missions['week']['locked']]);

        $this->planetSetObjectLevel('robot_factory', 2);
        $this->planetSetObjectLevel('shipyard', 2);
        $this->planetSetObjectLevel('research_lab', 1);
        $missions = $this->missions();
        $this->assertSame(['login', 'defenses'], array_column($missions['day']['missions'], 'kind'));
        $this->assertEqualsCanonicalizing(['upgrade', 'research', 'defense_cost'], array_column($missions['week']['missions'], 'kind'));
        $this->assertSame([2, 3], [$missions['day']['locked'], $missions['week']['locked']]);
    }

    /**
     * Test that a player with everything gets a full set, which stays the same all day.
     */
    public function testEveryDayAndWeekHasItsOwnMissions(): void
    {
        $this->develop();
        $missions = $this->missions();

        $this->assertSame([0, 0], [$missions['day']['locked'], $missions['week']['locked']]);
        foreach (['day' => 4, 'week' => 6] as $period => $amount) {
            $kinds = array_column($missions[$period]['missions'], 'kind');
            $this->assertCount($amount, $kinds);
            $this->assertSame($kinds, array_unique($kinds));
        }

        $this->travel(23)->hours();
        $this->assertSame(array_column($missions['week']['missions'], 'id'), array_column($this->missions()['week']['missions'], 'id'));
        $this->assertSame(array_column($missions['day']['missions'], 'id'), array_column($this->missions()['day']['missions'], 'id'));

        $this->travel(7)->days();
        $this->assertSame([], array_intersect(array_column($missions['week']['missions'], 'id'), array_column($this->missions()['week']['missions'], 'id')));
    }

    /**
     * Test that playing gives merits to collect once a day, and that vacations bring no missions.
     */
    public function testPlayingEachDay(): void
    {
        $this->missions();
        $this->missions();
        $this->assertSame(0, $this->merits());
        $this->collectAll();
        $this->assertSame(60, $this->merits());

        $this->travel(1)->days();
        $this->missions();
        $this->collectAll();
        $this->assertSame(120, $this->merits());

        User::whereKey($this->currentUserId)->update(['vacation_mode' => true]);
        $this->travel(4)->days();
        $this->assertTrue($this->missions()['paused']);
        $this->assertSame(120, $this->merits());
    }

    /**
     * Test that the missions of the day wait for three days, and that the oldest go first.
     */
    public function testMissionsWaitForThreeDays(): void
    {
        config(['missions.day.goals' => ['defenses' => 5]]);
        $this->develop();
        $this->missions();
        $this->collectAll();
        $this->travel(5)->days();

        $day = $this->missions()['day']['missions'];
        $this->assertSame(['login', 'defenses', 'defenses', 'defenses'], array_column($day, 'kind'));
        $this->assertSame([false, false, true, true], array_column($day, 'waiting'));

        // Eight defenses: five for the oldest mission and three for the next one.
        $this->addDefenseBuildRequest('rocket_launcher', 8);
        $progress = PlayerMission::where('user_id', $this->currentUserId)->where('kind', 'defenses')->orderBy('starts_at')->pluck('progress')->all();
        $this->assertSame([0, 5, 3, 0], $progress);
        $this->collectAll();
        $this->assertSame(60 * 2 + 80, $this->merits());
    }

    /**
     * Test that a reward can be collected once, only when it is done and only by its player.
     */
    public function testRewardsAreCollectedOnce(): void
    {
        config(['missions.day.goals' => ['defenses' => 5]]);
        $this->develop();
        [$login, $defenses] = $this->missions()['day']['missions'];
        $this->assertSame([true, false], [$login['ready'], $defenses['ready']]);
        $this->assertSame([$login['id']], $this->ready());

        $this->collect($defenses['id'])->assertStatus(400);
        $this->collect($login['id'])->assertOk();
        $this->collect($login['id'])->assertStatus(400);
        $this->assertSame(60, $this->merits());
        $this->assertSame([], $this->ready());
        $this->assertFalse($this->missions()['day']['missions'][0]['ready']);

        $other = PlayerMission::whereKey($login['id'])->firstOrFail()->replicate();
        $other->user_id = $this->createUser()->id;
        $other->claimed_at = null;
        $other->save();
        $this->collect($other->id)->assertStatus(400);
        $this->assertSame(60, $this->merits());
    }

    /**
     * Test that a reward which was won is never lost: not with the day, the week, the clean-up or a vacation.
     */
    public function testRewardsWaitForever(): void
    {
        config(['missions.day.goals' => ['defenses' => 5], 'missions.week.goals' => ['upgrade' => 1]]);
        $this->develop();
        $influence = $this->influence();
        $this->missions();
        $this->addDefenseBuildRequest('rocket_launcher', 5);
        $this->addResourceBuildRequest('metal_mine');
        $won = $this->ready();
        $this->assertCount(3, $won);

        $this->travel(config('missions.keep_days') + 10)->days();
        $missions = $this->missions();
        $this->assertSame([], array_diff($won, $this->ready()));
        $this->assertSame([], array_diff($won, array_column([...$missions['day']['missions'], ...$missions['week']['missions']], 'id')));

        User::whereKey($this->currentUserId)->update(['vacation_mode' => true]);
        $this->assertSame([], $this->ready());
        $this->collect($won[0])->assertStatus(400);
        User::whereKey($this->currentUserId)->update(['vacation_mode' => false]);

        foreach ($won as $mission) {
            $this->collect($mission)->assertOk();
        }
        $this->assertSame([60 + 80 + 600, $influence + 250], [$this->merits(), $this->influence()]);

        // Once collected, they are cleaned up like the others.
        $this->travel(1)->days();
        $this->missions();
        $this->assertSame(0, PlayerMission::whereKey($won)->count());
    }

    /**
     * Test that the week gives a reward for four of its missions, and nothing for the others.
     */
    public function testFourMissionsAreEnoughForAWeek(): void
    {
        config(['missions.day.goals' => []]);
        $this->develop();
        $influence = $this->influence();
        $this->missions();

        $service = resolve(MissionService::class);
        $player = $this->planetService->getPlayer();
        $this->assertNotNull($player);
        $kinds = PlayerMission::where('user_id', $this->currentUserId)->where('period', 'week')->orderBy('slot')->pluck('goal', 'kind')->all();
        foreach ($kinds as $kind => $goal) {
            $service->record($player, [$kind => $goal]);
        }

        $this->assertSame($influence, $this->influence());
        $this->collectAll();
        $this->assertSame(60 + 4 * 600, $this->merits());
        $this->assertSame($influence + 4 * 250, $this->influence());
        $this->assertSame(4, $this->missions()['week']['done']);
        $this->assertSame([0, 0], PlayerMission::where('user_id', $this->currentUserId)->where('period', 'week')->whereNull('done_at')->pluck('progress')->all());
    }

    /**
     * Test that buildings and researches count when they begin, even if they are cancelled.
     */
    public function testUpgradesCountWhenTheyBegin(): void
    {
        config(['missions.week.goals' => ['upgrade' => 2, 'research' => 1]]);
        $this->develop();

        $this->addResourceBuildRequest('metal_mine');
        $this->assertSame(1, $this->progress('upgrade'));
        $order = BuildingQueue::where('planet_id', $this->currentPlanetId)->latest('id')->firstOrFail();
        $this->cancelResourceBuildRequest($order->object_id, $order->id);
        $this->assertSame(1, $this->progress('upgrade'));

        // Demolishing is not an upgrade.
        $this->post('/resources/downgrade', ['_token' => csrf_token(), 'technologyId' => ObjectService::getObjectByMachineName('metal_mine')->id, 'mode' => 3]);
        $this->assertTrue((bool)BuildingQueue::where('planet_id', $this->currentPlanetId)->latest('id')->firstOrFail()->is_downgrade);
        $this->assertSame(1, $this->progress('upgrade'));

        $this->addResearchBuildRequest('energy_technology');
        $this->assertSame(1, $this->progress('research'));
        $this->collectAll();
        $this->assertSame(60 + 600, $this->merits());
    }

    /**
     * Test that orders count with their amount and their price, and that satellites are not ships.
     */
    public function testOrdersOfUnits(): void
    {
        config(['missions.day.goals' => ['ships' => 3], 'missions.week.goals' => ['ship_cost' => 'production', 'defense_cost' => 'production']]);
        $this->develop();
        $this->missions();
        $goal = PlayerMission::where('user_id', $this->currentUserId)->where('kind', 'ship_cost')->firstOrFail()->goal;
        $player = $this->planetService->getPlayer();
        $this->assertNotNull($player);
        $this->assertSame(resolve(MissionService::class)->dailyProduction($player), $goal);
        PlayerMission::where('user_id', $this->currentUserId)->where('period', 'week')->update(['goal' => 1000000]);

        $this->addShipyardBuildRequest('solar_satellite', 5);
        $this->assertSame(0, $this->progress('ships'));

        $this->addShipyardBuildRequest('small_cargo', 2);
        $this->addDefenseBuildRequest('rocket_launcher', 3);
        $this->assertSame([2, 8000, 6000], [$this->progress('ships'), $this->progress('ship_cost'), $this->progress('defense_cost')]);
    }

    public function testBids(): void
    {
        config(['missions.day.goals' => ['bid' => 1], 'market.auction.minimum.bronze' => 5000]);
        $this->develop();
        $this->get('/merchant/auction')->assertOk();
        $auction = Auction::whereNull('closed_at')->latest('id')->firstOrFail();
        $this->post('/merchant/auction/bid', ['_token' => csrf_token(), 'auction' => $auction->id, 'metal' => $auction->minimum, 'crystal' => 0, 'deuterium' => 0]);

        $this->assertSame(1, $this->progress('bid'));
    }

    /**
     * Test that one mission a day can be changed, for another one that the player can do.
     */
    public function testChangingAMission(): void
    {
        config(['missions.day.missions' => 2, 'missions.day.goals' => ['defenses' => 5, 'ships' => 3, 'spy' => 1]]);
        $this->develop();
        $day = $this->missions()['day']['missions'];
        [$login, $first, $second] = $day;

        $this->change($login['id'])->assertStatus(400);
        $this->change($first['id'])->assertOk();
        $left = array_diff(['defenses', 'ships', 'spy'], array_column($day, 'kind'));
        $this->assertSame([...$left, $second['kind']], array_slice(array_column($this->missions()['day']['missions'], 'kind'), 1));

        $this->change($second['id'])->assertStatus(400)->assertJson(['message' => __('t_interface.missions.already_changed')]);
        $this->travel(1)->days();
        $this->assertTrue($this->missions()['canChange']);

        // Those of the week and those of other players cannot be changed.
        $this->change($this->missions()['week']['missions'][0]['id'])->assertStatus(400);
        $other = PlayerMission::whereKey($second['id'])->firstOrFail()->replicate();
        $other->user_id = $this->createUser()->id;
        $other->save();
        $this->change($other->id)->assertStatus(400)->assertJson(['message' => __('t_interface.missions.not_open')]);
    }

    /**
     * Test that fleets count when they have done their work, and not if they are called back.
     */
    #[DataProvider('fleets')]
    public function testFleets(string $kind, int $mission, string $ship): void
    {
        config(['missions.day.goals' => [$kind => 1], 'missions.week.goals' => ['transport_amount' => 'production', 'win' => 1]]);
        $this->develop();
        $this->missions();
        [$position, $type] = $this->target($kind);

        $fleet = $this->send($mission, $ship, $position, $type);
        $this->post('/ajax/fleet/dispatch/recall-fleet', ['_token' => csrf_token(), 'fleet_mission_id' => $fleet->id])->assertOk();
        $this->travel(5)->hours();
        $this->missions();
        $this->assertSame(0, $this->progress($kind));

        $fleet = $this->send($mission, $ship, $position, $type);
        $this->travelTo(Date::createFromTimestamp($fleet->time_arrival + $fleet->time_holding + 1));
        $this->missions();
        $this->assertSame(1, $this->progress($kind));
        $this->assertSame($kind === 'transport' ? 1000 : 0, $this->progress('transport_amount'));
    }

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function fleets(): array
    {
        return [
            'transport' => ['transport', 3, 'small_cargo'],
            'deployment' => ['deploy', 4, 'small_cargo'],
            'reconnaissance' => ['spy', 6, 'espionage_probe'],
            'salvage' => ['recycle', 8, 'recycler'],
            'expedition' => ['expedition', 15, 'small_cargo'],
        ];
    }

    /**
     * Test that a battle against the pirates counts, for the day on which it was.
     */
    public function testWinningABattle(): void
    {
        config(['missions.day.goals' => [], 'missions.week.goals' => ['win' => 1]]);
        $this->develop();
        $this->travel(6)->days();
        $this->travel(20)->hours();
        $this->missions();
        [$position, $type] = $this->target('win');
        $fleet = $this->send(1, 'battle_ship', $position, $type, 20);
        $this->assertLessThan(Date::now()->startOfWeek()->addWeek()->timestamp, $fleet->time_arrival);

        // The player comes back in the next week, but the battle was in this one.
        $this->travel(1)->days();
        $this->missions();
        $done = PlayerMission::where('user_id', $this->currentUserId)->where('period', 'week')->orderBy('starts_at')->get();
        $this->assertSame([1, 0], $done->pluck('progress')->all());
        $this->assertSame($fleet->time_arrival, $done->firstOrFail()->done_at);
    }

    /**
     * Test that every mission has its texts and a picture, and that its link works.
     */
    public function testEveryMissionCanBeShown(): void
    {
        config(['missions.day.missions' => 8, 'missions.week.missions' => 8, 'market.auction.minimum.bronze' => 5000]);
        $this->develop();
        $missions = $this->missions();
        $pictures = File::get(resource_path('js/stratcom/missions.js'));

        foreach (['day' => 9, 'week' => 8] as $period => $amount) {
            $this->assertCount($amount, $missions[$period]['missions']);
            foreach ($missions[$period]['missions'] as ['kind' => $kind, 'name' => $name, 'use' => $use, 'url' => $url]) {
                $this->assertStringNotContainsString('t_interface', $name . $use);
                $this->assertStringNotContainsString(':', $name);
                $this->assertStringContainsString("    {$kind}: ", $pictures);
                if ($kind !== 'login') {
                    $this->get($url)->assertOk();
                }
            }
        }
    }

    /**
     * A base that can do every mission.
     */
    private function develop(): void
    {
        $this->planetAddResources(new Resources(1000000, 1000000, 1000000, 0));
        foreach (['metal_mine' => 12, 'crystal_mine' => 12, 'solar_plant' => 18, 'robot_factory' => 4, 'shipyard' => 4, 'research_lab' => 4] as $building => $level) {
            $this->planetSetObjectLevel($building, $level);
        }
        foreach (['energy_technology' => 2, 'combustion_drive' => 6, 'impulse_drive' => 2, 'espionage_technology' => 4, 'shielding_technology' => 2, 'astrophysics' => 1] as $research => $level) {
            $this->playerSetResearchLevel($research, $level);
        }
        $this->planetService->updateResourceProductionStats();
    }

    /**
     * Where a fleet goes for each kind of mission.
     *
     * @return array{int, PlanetType}
     */
    private function target(string $kind): array
    {
        $coordinates = $this->planetService->getPlanetCoordinates();
        $platform = resolve(SettingsService::class)->platformPosition();

        if (in_array($kind, ['spy', 'win'])) {
            PiratePlatform::where('galaxy', $coordinates->galaxy)->where('system', $coordinates->system)->delete();
            resolve(PlatformService::class)->create($coordinates->galaxy, $coordinates->system, 1, (int)Date::now()->addDays(3)->timestamp);

            return [$platform, PlanetType::Platform];
        }
        if ($kind === 'recycle') {
            $field = new DebrisField();
            [$field->galaxy, $field->system, $field->planet] = [$coordinates->galaxy, $coordinates->system, $coordinates->position];
            [$field->metal, $field->crystal, $field->deuterium] = [5000, 5000, 0];
            $field->save();

            return [$coordinates->position, PlanetType::DebrisField];
        }
        if ($kind === 'expedition') {
            return [resolve(SettingsService::class)->expeditionPosition(), PlanetType::Planet];
        }

        return [0, PlanetType::Planet];
    }

    /**
     * @param int $position Location in the same region, or 0 for the other base of the player.
     */
    private function send(int $mission, string $ship, int $position, PlanetType $type, int $amount = 1): FleetMission
    {
        $this->planetAddUnit($ship, $amount);
        $home = $this->planetService;
        $target = $position === 0 ? $this->secondPlanetService : $home;
        $this->assertInstanceOf(PlanetService::class, $target);
        $coordinates = $target->getPlanetCoordinates();

        $this->post('/ajax/fleet/dispatch/send-fleet', [
            'galaxy' => $coordinates->galaxy,
            'system' => $coordinates->system,
            'position' => $position ?: $coordinates->position,
            'type' => $type->value,
            'mission' => $mission,
            'speed' => 10,
            'metal' => $mission === 3 ? 1000 : 0,
            'crystal' => 0,
            'deuterium' => 0,
            'holdingtime' => $mission === 15 ? 1 : 0,
            'am' . ObjectService::getUnitObjectByMachineName($ship)->id => $amount,
            '_token' => csrf_token(),
        ])->assertOk()->assertJson(['success' => true]);

        return FleetMission::where('user_id', $this->currentUserId)->whereNull('parent_id')->latest('id')->firstOrFail();
    }

    private function change(int $mission): TestResponse
    {
        return $this->post('/rewards/change', ['_token' => csrf_token(), 'mission' => $mission], ['Accept' => 'application/json']);
    }

    private function collect(int $mission): TestResponse
    {
        return $this->postJson('/rewards/collect', ['_token' => csrf_token(), 'mission' => $mission]);
    }

    private function collectAll(): void
    {
        foreach ($this->ready() as $mission) {
            $this->collect($mission)->assertOk();
        }
    }

    /**
     * Missions whose reward is waiting, as every screen gets them.
     *
     * @return array<int, int>
     */
    private function ready(): array
    {
        return array_column($this->interfaceState($this->get('/rewards'))['missionsReady'], 'id');
    }

    /**
     * @return array<string, mixed>
     */
    private function missions(): array
    {
        return $this->interfaceState($this->get('/rewards')->assertOk())['staff']['missions'];
    }

    private function progress(string $kind): int
    {
        return (int)PlayerMission::where('user_id', $this->currentUserId)->where('kind', $kind)->sum('progress');
    }

    private function merits(): int
    {
        return (int)User::whereKey($this->currentUserId)->value('merits');
    }

    private function influence(): int
    {
        return (int)User::whereKey($this->currentUserId)->value('dark_matter');
    }
}
