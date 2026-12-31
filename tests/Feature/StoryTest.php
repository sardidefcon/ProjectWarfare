<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use OGame\Models\DebrisField;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetMission;
use OGame\Models\PiratePlatform;
use OGame\Models\Planet;
use OGame\Models\Resources;
use OGame\Models\StoryStep;
use OGame\Models\User;
use OGame\Models\UserItem;
use OGame\Models\UserOfficer;
use OGame\Services\ObjectService;
use OGame\Services\PlatformService;
use OGame\Services\SettingsService;
use OGame\Services\StoryService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\IsolatedAccountTestCase;

/**
 * The campaign of Captain Varga. The player begins with a single base, like everyone.
 */
class StoryTest extends IsolatedAccountTestCase
{
    private const int ATTACK = 1;
    private const int TRANSPORT = 3;
    private const int RECON = 6;
    private const int RECYCLE = 8;

    protected int $userPlanetAmount = 1;
    protected int $defaultComputerTechnologyLevel = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['story.enabled' => true, 'missions.week.influence' => 0]);
        $settings = resolve(SettingsService::class);
        $settings->set('platform_regions', 0);
        $settings->set('fleet_speed_war', 1);
        $settings->set('fleet_speed_peaceful', 1);
        $settings->set('battle_engine', 'rust');
    }

    /**
     * Test that a new player has everything ahead, and that every objective says where to go.
     */
    public function testBeginning(): void
    {
        $state = $this->campaign();
        $story = $state['staff']['story'];

        $this->assertSame([0, 34], [$state['story']['done'], $state['story']['total']]);
        $this->assertCount(8, $story['chapters']);
        $this->assertFalse($story['finished']);
        $this->assertFalse($story['officerWaiting']);
        foreach ($story['chapters'] as $chapter) {
            $this->assertNotEmpty($chapter['reward']);
            foreach ($chapter['objectives'] as $objective) {
                $this->assertNotEmpty($objective['text']);
                $this->assertSame($objective['key'] === 'drill', $objective['url'] === null);
                if ($objective['url'] !== null) {
                    $this->get($objective['url'])->assertOk();
                }
            }
        }
    }

    /**
     * Test that a server can go without the campaign.
     */
    public function testServersCanTurnItOff(): void
    {
        config(['story.enabled' => false]);
        $this->planetSetObjectLevel('solar_plant', 2);
        $state = $this->campaign();

        $this->assertNull($state['story']);
        $this->assertNull($state['staff']['story']);
        $this->assertSame(0, StoryStep::where('user_id', $this->currentUserId)->count());
    }

    /**
     * Test that a reward waits until the player collects it, and that it can be collected only once.
     */
    public function testRewardsAreCollectedOnce(): void
    {
        $this->claim('mine')->assertStatus(400);
        $this->planetSetObjectLevel('solar_plant', 2);
        $this->planetSetObjectLevel('metal_mine', 2);
        $before = $this->stock();
        $story = $this->story();
        $this->assertSame([2, 2], [$story['done'], $story['log']['waiting']]);
        $this->assertSame([true, true, false, false, false], array_column($story['log']['chapter']['objectives'], 'waiting'));
        $this->assertSame($before, $this->stock());

        $this->claim('mine')->assertOk()->assertJson(['words' => []]);
        $this->assertSame($before[0] + 300, $this->stock()[0]);
        $this->claim('mine')->assertStatus(400);
        $this->claim('nothing')->assertStatus(400);
        $this->claim('')->assertStatus(422);
        $this->assertSame($before[0] + 300, $this->stock()[0]);
        $this->assertSame(1, $this->story()['log']['waiting']);

        // What was done stays done.
        $this->planetSetObjectLevel('solar_plant', 0);
        $this->assertTrue($this->isDone('solar'));
        $this->claim('solar')->assertOk();
        $this->assertContains('Raise the Mine to level 2', array_column($this->story()['last'], 'name'));
    }

    /**
     * Test that Varga greets each player once, and that beginners and veterans have the same missions.
     */
    public function testWelcome(): void
    {
        $story = $this->story();
        $this->assertNull($story['guide']);
        $this->assertNotEmpty($story['welcome']['lines']);
        $this->assertNotEmpty($story['welcome']['opening']);

        $this->guide(true);
        $beginner = $this->story();
        $this->assertTrue($beginner['guide']);
        $this->assertNull($beginner['welcome']);

        // They can change their mind.
        $this->guide(false);
        $veteran = $this->story();
        $this->assertFalse($veteran['guide']);
        $this->assertNull($veteran['welcome']);
        $this->assertSame($beginner['log'], $veteran['log']);
        $this->postJson('/rewards/guide', ['_token' => csrf_token()])->assertStatus(422);
    }

    /**
     * Test that Varga speaks when a chapter ends, but only to those who want it.
     */
    public function testWordsOfVarga(): void
    {
        $this->finish(1);
        $this->finish(2);
        $this->campaign();
        $this->guide(true);
        $this->claim('solar')->assertJson(['words' => []]);
        $this->claim('chapter-1')->assertJson(['words' => [__('t_story.chapters.1.closing'), __('t_story.chapters.3.opening')]]);
        $this->guide(false);
        $this->claim('chapter-2')->assertJson(['words' => []]);
    }

    /**
     * Test that the rewards of other chapters are not lost from sight.
     */
    public function testRewardsOfOtherChapters(): void
    {
        $this->finish(1);
        $log = $this->story()['log'];
        $this->assertSame([1, true, []], [$log['chapter']['number'], $log['chapter']['waiting'], $log['others']]);
        $this->assertSame(6, $log['waiting']);

        // The next chapter starts once the chest of this one is open.
        $this->claim('chapter-1')->assertOk();
        $log = $this->story()['log'];
        $this->assertSame(2, $log['chapter']['number']);
        $this->assertSame(['solar', 'mine', 'electronics', 'refinery', 'production'], array_column($log['others'], 'step'));
    }

    /**
     * Test that the resources of the first chapter are enough for everything in it and for the next buildings.
     */
    public function testNobodyGetsStuckInTheFirstChapter(): void
    {
        $have = [500, 500, 0];
        $pay = function (string $object, int $level) use (&$have): void {
            $price = ObjectService::getObjectRawPrice($object, $level);
            $have = [$have[0] - $price->metal->get(), $have[1] - $price->crystal->get(), $have[2] - $price->deuterium->get()];
            // The player can wait a while for Materials, never for Fuel.
            $this->assertGreaterThanOrEqual(-100, $have[0], "{$object} {$level}");
            $this->assertGreaterThanOrEqual(0, min($have[1], $have[2]), "{$object} {$level}");
        };
        $get = function (array $reward) use (&$have): void {
            $have = [$have[0] + ($reward['metal'] ?? 0), $have[1] + ($reward['crystal'] ?? 0), $have[2] + ($reward['deuterium'] ?? 0)];
        };
        $story = resolve(StoryService::class);

        $pay('solar_plant', 1);
        $pay('metal_mine', 1);
        $pay('solar_plant', 2);
        $get($story->reward('solar'));
        $pay('metal_mine', 2);
        $get($story->reward('mine'));
        $pay('crystal_mine', 1);
        $get($story->reward('electronics'));
        $pay('solar_plant', 3);
        $pay('deuterium_synthesizer', 1);
        $get($story->reward('refinery'));
        $get($story->reward('production'));
        $get($story->reward('chapter-1'));
        $pay('robot_factory', 1);
        $pay('research_lab', 1);
        $get($story->reward('laboratory'));
        $pay('energy_technology', 1);

        // From here on, Materials and Components come with time. Fuel hardly does, so there has to be
        // enough of it for everything until the first Supply Ship.
        $have = [PHP_INT_MAX, PHP_INT_MAX, $have[2]];
        $get(['deuterium' => $story->reward('chapter-2')['deuterium']]);
        $pay('robot_factory', 2);
        $pay('shipyard', 1);
        $get(['deuterium' => $story->reward('arsenal')['deuterium']]);
        $pay('combustion_drive', 1);
        $pay('shipyard', 2);
        $pay('combustion_drive', 2);
    }

    /**
     * Test that looking at the production counts once there is electricity.
     */
    public function testProductionNeedsElectricity(): void
    {
        $this->get('/resources/settings')->assertOk();
        $this->assertFalse($this->isDone('production'));

        $this->planetSetObjectLevel('solar_plant', 1);
        $this->planetSetObjectLevel('metal_mine', 5);
        $this->get('/resources/settings')->assertOk();
        $this->assertFalse($this->isDone('production'));

        $this->planetSetObjectLevel('solar_plant', 8);
        $this->get('/resources/settings')->assertOk();
        $this->assertTrue($this->isDone('production'));
    }

    /**
     * Test that a chapter gives its reward when all of its objectives are done, whatever comes first.
     */
    public function testChapterReward(): void
    {
        $this->planetSetObjectLevel('robot_factory', 1);
        $this->planetSetObjectLevel('research_lab', 1);
        $this->planetSetObjectLevel('crystal_store', 1);
        $this->campaign();
        $before = $this->stock();
        $this->assertSame(0, $this->items('newtron', 'bronze'));

        $this->playerSetResearchLevel('energy_technology', 1);
        $chapter = $this->campaign()['staff']['story']['chapters'][1];
        $this->assertSame([true, true], [$chapter['done'], $chapter['waiting']]);
        $this->assertSame($before, $this->stock());
        $this->claim('chapter-2')->assertOk();
        $this->assertSame([$before[0] + 2000, $before[1] + 600, $before[2] + 600], $this->stock());
        $this->assertSame(1, $this->items('newtron', 'bronze'));
        $this->assertSame('A growing base', $this->story()['last'][2]['name']);
    }

    /**
     * Test that screens and orders count.
     */
    #[DataProvider('screens')]
    public function testScreensCount(string $url, string $objective): void
    {
        $this->assertFalse($this->isDone($objective));
        $this->get($url)->assertOk();
        $this->assertTrue($this->isDone($objective));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function screens(): array
    {
        return [
            'map' => ['/galaxy', 'map'],
            'market' => ['/market', 'market'],
            'auction' => ['/merchant/auction', 'market'],
            'officers' => ['/premium', 'officers'],
        ];
    }

    /**
     * Test that what the interface shows on its own counts, and nothing else.
     */
    public function testSeenWithoutAnotherPage(): void
    {
        $this->postJson('/rewards/seen', ['objective' => 'platform', '_token' => csrf_token()])->assertStatus(422);
        $this->postJson('/rewards/seen', ['objective' => 'climates', '_token' => csrf_token()])->assertOk();
        $this->assertTrue($this->isDone('climates'));
        $this->assertFalse($this->isDone('platform'));
    }

    /**
     * Test that the item of Varga can be used, which does its objective.
     */
    public function testItemOfVarga(): void
    {
        $this->get('/market')->assertOk();
        $this->claim('market')->assertOk();
        $this->assertSame(1, $this->items('kraken', 'bronze'));

        $this->planetAddResources(new Resources(100000, 100000, 0, 0));
        $this->post('/resources/add-buildrequest', ['technologyId' => ObjectService::getObjectByMachineName('metal_mine')->id, 'mode' => 1, '_token' => csrf_token()]);
        $this->post('/shop/use', ['item' => 'kraken', 'quality' => 'bronze', '_token' => csrf_token()])->assertOk();
        $this->assertTrue($this->isDone('item'));
    }

    /**
     * Test the way through the platform: only its player sees it, and Varga lends a ship for the wreckage.
     */
    public function testPlatformToPracticeOn(): void
    {
        $this->campaign();
        $this->assertSame(0, PiratePlatform::where('user_id', $this->currentUserId)->count());

        $this->playerSetResearchLevel('computer_technology', 3);
        $this->planetAddUnit('espionage_probe', 5);
        $this->planetAddUnit('light_fighter', 15);
        $this->planetAddUnit('small_cargo', 1);
        $this->planetAddResources(new Resources(0, 0, 100000, 0));
        $this->campaign();
        $this->campaign();
        $platform = PiratePlatform::where('user_id', $this->currentUserId)->sole();
        $coordinates = $this->planetService->getPlanetCoordinates();
        $this->assertSame([$coordinates->galaxy, $coordinates->system, 1], [$platform->galaxy, $platform->system, $platform->level]);
        $this->assertNull(resolve(PlatformService::class)->maxPoints($platform));

        $this->arrive($this->send(['espionage_probe' => 2], self::RECON, PlanetType::Platform));
        $this->assertTrue($this->isDone('scout'));
        $this->assertFalse($this->isDone('report'));
        $this->get('/messages?folder=recon')->assertOk();
        $this->assertTrue($this->isDone('report'));

        $ships = $this->planetService->getObjectAmount('recycler');
        $attack = $this->send(['light_fighter' => 15, 'small_cargo' => 1], self::ATTACK, PlanetType::Platform);
        $this->arrive($attack);
        $this->assertTrue($this->isDone('platform'));
        $this->get('/messages?folder=combat')->assertOk();
        $this->assertTrue($this->isDone('battle'));
        $this->claim('platform')->assertOk();
        $this->assertSame($ships + 1, (int)Planet::whereKey($this->currentPlanetId)->value('recycler'));

        // The platform does not come back.
        $this->campaign();
        $this->assertSame(1, PiratePlatform::where('user_id', $this->currentUserId)->count());

        $this->assertGreaterThan(0, DebrisField::where(['galaxy' => $coordinates->galaxy, 'system' => $coordinates->system, 'planet' => resolve(SettingsService::class)->platformPosition()])->sole()->metal);
        $this->arrive($this->send(['recycler' => 1], self::RECYCLE, PlanetType::DebrisField));
        $this->assertTrue($this->isDone('salvage'));
    }

    /**
     * Test that a platform which has left is replaced until the player beats one.
     */
    public function testPlatformIsReplaced(): void
    {
        $this->planetAddUnit('espionage_probe', 1);
        $this->campaign();
        $this->travel(31)->days();
        $this->campaign();

        $this->assertSame(2, PiratePlatform::where('user_id', $this->currentUserId)->count());
        $this->assertSame(1, PiratePlatform::where('user_id', $this->currentUserId)->where('expires_at', '>', Date::now()->timestamp)->count());
    }

    /**
     * Test that the drill is passed with the whole fleet at sea, and that it can be recalled afterwards.
     */
    public function testDrillPassed(): void
    {
        $this->planetAddUnit('light_fighter', 5);
        $this->planetAddUnit('recycler', 1);
        $this->planetAddUnit('espionage_probe', 3);
        $this->planetAddResources(new Resources(0, 0, 100000, 0));
        $this->order('drill')->assertOk();
        $this->order('drill')->assertStatus(400);

        $state = $this->campaign();
        $this->assertTrue($state['underAttack']);
        $fleet = $state['fleets'][0];
        $this->assertSame(['hostile', 600], [$fleet['status'], $fleet['end'] - $fleet['start']]);
        // Its link leads to the wreckage with all the ships.
        $this->assertStringContainsString('mission=8&all=1', $fleet['drill']);

        $mission = $this->send(['light_fighter' => 5, 'recycler' => 1], self::RECYCLE, PlanetType::DebrisField);
        $this->travel(601)->seconds();
        $state = $this->campaign();
        $this->assertFalse($state['underAttack']);
        $this->assertTrue($state['story']['drill']['saved']);
        $this->assertTrue($this->isDone('drill'));
        $this->assertFalse($this->isDone('recall'));

        $this->post('/ajax/fleet/dispatch/recall-fleet', ['fleet_mission_id' => $mission->id, '_token' => csrf_token()])->assertOk();
        $this->assertTrue($this->isDone('recall'));
    }

    /**
     * Test that nothing is lost when the attack finds the fleet, and that the drill can be repeated.
     */
    public function testDrillFailed(): void
    {
        $this->order('drill')->assertStatus(400);

        $this->planetAddUnit('light_fighter', 5);
        $this->order('drill')->assertOk();
        // Coming back late still counts as it was when the attack arrived.
        $this->travel(2)->days();
        $drill = $this->campaign()['story']['drill'];

        $this->assertSame([false, 5], [$drill['saved'], $drill['ships']]);
        $this->assertGreaterThan(0, $drill['exposed']);
        $this->assertFalse($this->isDone('drill'));
        $this->assertSame(5, (int)Planet::whereKey($this->currentPlanetId)->value('light_fighter'));
        $this->order('drill')->assertOk();
    }

    /**
     * Test that a fleet which was back too soon is in port, even if nobody has unloaded it yet.
     */
    public function testDrillWithTheFleetBackTooSoon(): void
    {
        $this->planetAddUnit('light_fighter', 5);
        $this->planetAddUnit('recycler', 1);
        $this->planetAddResources(new Resources(0, 0, 100000, 0));
        $this->order('drill')->assertOk();
        $mission = $this->send(['light_fighter' => 5, 'recycler' => 1], self::RECYCLE, PlanetType::DebrisField);
        $this->travel(60)->seconds();
        $this->post('/ajax/fleet/dispatch/recall-fleet', ['fleet_mission_id' => $mission->id, '_token' => csrf_token()])->assertOk();

        $this->travel(1)->hours();
        $drill = $this->campaign()['story']['drill'];
        $this->assertSame([false, 6], [$drill['saved'], $drill['ships']]);
    }

    /**
     * Test that a second base and what is sent to it count.
     */
    public function testSecondBase(): void
    {
        $this->createSecondBase();
        $this->campaign();
        $this->assertTrue($this->isDone('base'));
        // The ship that established it is gone.
        $this->assertTrue($this->isDone('assault'));

        $this->planetAddUnit('small_cargo', 1);
        $this->planetAddResources(new Resources(5000, 0, 100000, 0));
        $target = Planet::where('user_id', $this->currentUserId)->whereKeyNot($this->currentPlanetId)->sole();
        $mission = $this->send(['small_cargo' => 1], self::TRANSPORT, PlanetType::Planet, ['galaxy' => $target->galaxy, 'system' => $target->system, 'position' => $target->planet, 'metal' => 1000]);
        $this->assertFalse($this->isDone('resources'));
        $this->arrive($mission);
        $this->assertTrue($this->isDone('resources'));
    }

    /**
     * Test the end: Influence, and a week of the officer when the player says so.
     */
    public function testEnd(): void
    {
        $objectives = array_keys(resolve(StoryService::class)->objectives());
        $this->campaign();
        $this->order('officer')->assertStatus(400);

        $influence = (int)User::whereKey($this->currentUserId)->value('dark_matter');
        foreach (array_slice($objectives, 0, -1) as $objective) {
            StoryStep::firstOrCreate(['user_id' => $this->currentUserId, 'step' => $objective], ['done_at' => 1, 'rewarded' => true]);
        }
        app()->forgetInstance(StoryService::class);
        $this->assertFalse($this->campaign()['staff']['story']['finished']);

        $this->get('/premium')->assertOk();
        $state = $this->campaign();
        $this->assertTrue($state['staff']['story']['finished']);
        $this->assertTrue($state['staff']['story']['officerWaiting']);
        // It also waits in the inventory, on every page.
        $this->assertSame(7, $state['story']['officerDays']);
        $this->assertTrue($state['staff']['story']['waiting']);
        $this->assertSame($influence, $state['player']['influence']);
        $this->assertFalse($state['player']['chiefOfStaff']);

        $this->guide(true);
        $this->claim('end')->assertOk()->assertJson(['words' => __('t_story.farewell')]);
        $this->travel(20)->days();
        $this->order('officer')->assertOk();
        $this->assertSame(Date::now()->addDays(7)->timestamp, UserOfficer::where(['user_id' => $this->currentUserId, 'officer' => 'commander'])->value('hired_until'));
        $this->order('officer')->assertStatus(400);
        $state = $this->campaign();
        $this->assertTrue($state['player']['chiefOfStaff']);
        $this->assertFalse($state['staff']['story']['officerWaiting']);
        $this->assertNull($state['story']['officerDays']);
        $this->assertSame($influence + 3000, $state['player']['influence']);
    }

    /**
     * Test that the campaign waits for players on vacation.
     */
    public function testVacation(): void
    {
        $this->planetSetObjectLevel('solar_plant', 2);
        User::whereKey($this->currentUserId)->update(['vacation_mode' => true]);
        $this->assertSame(0, $this->story()['done']);
        $this->planetAddUnit('light_fighter', 5);
        $this->order('drill')->assertStatus(400);

        User::whereKey($this->currentUserId)->update(['vacation_mode' => false]);
        $this->campaign();
        $this->assertTrue($this->isDone('solar'));
        User::whereKey($this->currentUserId)->update(['vacation_mode' => true]);
        $this->claim('solar')->assertStatus(400);
    }

    /**
     * @return array<string, mixed>
     */
    private function campaign(): array
    {
        return $this->interfaceState($this->get('/rewards'));
    }

    /**
     * @return array<string, mixed>
     */
    private function story(): array
    {
        return $this->campaign()['story'];
    }

    private function isDone(string $objective): bool
    {
        return StoryStep::where(['user_id' => $this->currentUserId, 'step' => $objective])->exists();
    }

    private function items(string $item, string $quality): int
    {
        return (int)UserItem::where(['user_id' => $this->currentUserId, 'item' => $item, 'quality' => $quality])->value('amount');
    }

    /**
     * @return array{int, int, int}
     */
    private function stock(): array
    {
        $planet = Planet::whereKey($this->currentPlanetId)->sole();

        return [(int)$planet->metal, (int)$planet->crystal, (int)$planet->deuterium];
    }

    private function order(string $order): TestResponse
    {
        return $this->postJson("/rewards/{$order}", ['_token' => csrf_token()]);
    }

    private function claim(string $step): TestResponse
    {
        return $this->postJson('/rewards/claim', ['step' => $step, '_token' => csrf_token()]);
    }

    private function guide(bool $wanted): void
    {
        $this->postJson('/rewards/guide', ['guide' => $wanted, '_token' => csrf_token()])->assertOk();
    }

    /**
     * Does all the objectives of a chapter, with their rewards to collect.
     */
    private function finish(int $chapter): void
    {
        foreach (array_keys(config('story.chapters')[$chapter]['objectives']) as $objective) {
            StoryStep::firstOrCreate(['user_id' => $this->currentUserId, 'step' => $objective], ['done_at' => 1, 'rewarded' => false]);
        }
        app()->forgetInstance(StoryService::class);
    }

    /**
     * @param array<string, int> $ships
     * @param array<string, int> $more
     */
    private function send(array $ships, int $mission, PlanetType $type, array $more = []): FleetMission
    {
        $coordinates = $this->planetService->getPlanetCoordinates();
        $units = [];
        foreach ($ships as $machineName => $amount) {
            $units['am' . ObjectService::getUnitObjectByMachineName($machineName)->id] = $amount;
        }
        $this->post('/ajax/fleet/dispatch/send-fleet', [
            'galaxy' => $coordinates->galaxy,
            'system' => $coordinates->system,
            'position' => resolve(SettingsService::class)->platformPosition(),
            'type' => $type->value,
            'mission' => $mission,
            'speed' => 10,
            '_token' => csrf_token(),
            ...$units,
            ...$more,
        ])->assertOk()->assertJson(['success' => true]);

        return FleetMission::where('user_id', $this->currentUserId)->whereNull('parent_id')->latest('id')->firstOrFail();
    }

    private function arrive(FleetMission $mission): void
    {
        $this->travelTo(Date::createFromTimestamp($mission->time_arrival + 1));
        $this->get('/overview')->assertOk();
        $this->campaign();
    }

    private function createSecondBase(): void
    {
        $planet = Planet::whereKey($this->currentPlanetId)->sole()->replicate();
        $planet->planet = $planet->planet === 5 ? 6 : 5;
        $planet->save();
        $this->reloadPlayer();
    }

    private function reloadPlayer(): void
    {
        $this->get('/overview')->assertOk();
    }
}
