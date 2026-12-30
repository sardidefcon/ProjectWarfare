<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use OGame\Enums\CharacterClass;
use OGame\Enums\Officer;
use OGame\GameMissions\BattleEngine\Models\AttackerFleet;
use OGame\GameMissions\BattleEngine\Models\DefenderFleet;
use OGame\GameMissions\BattleEngine\PhpBattleEngine;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\FleetMission;
use OGame\Models\Resources;
use OGame\Models\UnitQueue;
use OGame\Models\User;
use OGame\Services\CharacterClassService;
use OGame\Services\HalvingService;
use OGame\Services\ObjectService;
use OGame\Services\SettingsService;
use Symfony\Component\HttpFoundation\Response;
use Tests\IsolatedAccountTestCase;

/**
 * Test the screens where a commander spends Influence: the class, the officers and the shop.
 */
class StaffTest extends IsolatedAccountTestCase
{
    /**
     * Test that every address opens its own part of the screen, with everything it shows.
     */
    public function testScreens(): void
    {
        foreach (['/rewards' => 'campaign', '/characterclass' => 'classes', '/premium' => 'officers', '/shop' => 'shop'] as $path => $screen) {
            $response = $this->get($path)->assertStatus(200)->assertSee('data-screen="' . $screen . '"', false);
            $staff = $this->interfaceState($response)['staff'];

            $this->assertSame(['miner', 'warrior', 'explorer'], array_column($staff['classes'], 'key'));
            $this->assertSame(['everyone', 'commander', 'admiral', 'engineer', 'geologist', 'technocrat'], array_column($staff['officers'], 'key'));
            $this->assertSame([700, 2500, 7000], array_column($staff['items'][0]['qualities'], 'price'));

            foreach ([...$staff['classes'], ...$staff['officers']] as $entry) {
                $this->assertNotEmpty($entry['strengths'], $entry['key']);
            }
            $images = [
                ...array_map(fn (string $key): string => "classes/{$key}", array_column($staff['classes'], 'key')),
                ...array_map(fn (string $key): string => "staff/{$key}", array_column($staff['officers'], 'key')),
                ...array_map(fn (array $class): string => "objects/{$class['ship']['object']}", $staff['classes']),
                ...array_map(fn (array $item): string => "items/{$item['key']}-gold", $staff['items']),
            ];
            foreach ($images as $image) {
                $this->assertFileExists(public_path("img/interface/{$image}.webp"));
            }
        }
    }

    /**
     * Test that the example of a campaign has a name and an image for every reward and mission.
     */
    public function testCampaignPreview(): void
    {
        $campaign = $this->staff()['campaign'];

        $this->assertCount(7, $campaign['daily']);
        $rewards = [...$campaign['daily'], ...array_merge(...array_map(array_values(...), $campaign['levels']))];
        foreach ($rewards as $reward) {
            $this->assertStringNotContainsString('t_', $reward['name']);
            if ($reward['quality'] !== null) {
                $this->assertFileExists(public_path("img/interface/items/{$reward['kind']}-{$reward['quality']}.webp"));
            }
        }
        foreach (array_merge(...array_values($campaign['missions'])) as $mission => $numbers) {
            $this->assertNotSame("t_interface.ui.mission_names.{$mission}", __("t_interface.ui.mission_names.{$mission}"));
        }
    }

    /**
     * Test that the first class is free, and that the next one has to be paid.
     */
    public function testChoosingAClass(): void
    {
        $this->user(['character_class' => null, 'character_class_free_used' => false, 'dark_matter' => 600000]);
        $this->assertSame([null, 0, 500000], $this->classState());

        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::GENERAL->value])->assertJson(['status' => 'success']);
        $this->assertSame([CharacterClass::GENERAL->value, 500000, 500000], $this->classState());

        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::COLLECTOR->value])->assertJson(['status' => 'success']);
        $this->assertSame(CharacterClass::COLLECTOR->value, $this->classState()[0]);
        $this->assertSame(100000, (int)User::findOrFail($this->currentUserId)->dark_matter);

        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::GENERAL->value])
            ->assertStatus(400)
            ->assertJson(['message' => __('t_interface.staff.too_expensive')]);

        $this->postJson('/characterclass/deselect')->assertJson(['status' => 'success']);
        $this->assertNull($this->classState()[0]);
    }

    /**
     * Test that the class cannot change while fleets are away.
     */
    public function testFleetsHaveToBeHome(): void
    {
        $this->user(['character_class' => null, 'character_class_free_used' => false]);
        $this->assertFalse($this->staff()['fleetsAway']);

        $mission = new FleetMission();
        $mission->user_id = $this->currentUserId;
        $mission->planet_id_from = $this->planetService->getPlanetId();
        $mission->mission_type = 3;
        $mission->time_departure = (int)now()->timestamp;
        $mission->time_arrival = (int)now()->addHour()->timestamp;
        $mission->type_from = 1;
        $mission->type_to = 1;
        $mission->save();

        $this->assertTrue(resolve(CharacterClassService::class)->hasActiveFleetMissions(User::findOrFail($this->currentUserId)));
        $this->assertTrue($this->staff()['fleetsAway']);
        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::GENERAL->value])
            ->assertStatus(400)
            ->assertJson(['message' => __('t_interface.staff.fleets_away')]);
    }

    /**
     * Test that officers are paid with Influence and work for the period that was paid.
     */
    public function testHiringOfficers(): void
    {
        $this->user(['dark_matter' => 30000]);
        $this->assertSame([5000, 15000], array_column($this->staff()['periods'], 'price'));
        $this->assertSame([21250, 56250], array_column($this->staff()['periods'], 'everyone'));

        $start = (int)now()->timestamp;
        $this->hire('commander', 'week')->assertJson(['status' => 'success']);
        $this->assertSame($start + 7 * 86400, $this->contracts()['commander']);
        $this->assertSame(25000, $this->influence());

        // Whoever already works stays for longer, and the others start now.
        $this->hire('everyone', 'week')->assertJson(['status' => 'success']);
        $contracts = $this->contracts();
        $this->assertSame($start + 14 * 86400, $contracts['commander']);
        $this->assertSame($start + 7 * 86400, $contracts['admiral']);
        $this->assertSame($start + 7 * 86400, $contracts['everyone']);
        $this->assertSame(3750, $this->influence());

        $this->hire('admiral', 'week')->assertStatus(400)->assertJson(['message' => __('t_interface.staff.too_expensive')]);
        $this->assertSame(3750, $this->influence());
        $this->assertSame($contracts, $this->contracts());

        $this->travel(8)->days();
        $this->assertSame(['commander' => $start + 14 * 86400], array_filter($this->contracts()));

        $this->hire('cook', 'week')->assertStatus(302);
        $this->hire('admiral', 'decade')->assertStatus(302);
    }

    /**
     * Test that every officer brings what the screen says.
     */
    public function testWhatOfficersBring(): void
    {
        $this->playerSetResearchLevel('espionage_technology', 3);
        $this->planetSetObjectLevel('research_lab', 1);
        $this->planetSetObjectLevel('metal_mine', 10);
        $this->planetSetObjectLevel('solar_plant', 15);
        $this->planetService->updateResourceProductionStats();

        $player = $this->planetService->getPlayer();
        $this->assertNotNull($player);
        $measure = fn (): array => [
            'fleets' => $player->getFleetSlotsMax(),
            'expeditions' => $player->getExpeditionSlotsMax(),
            'intelligence' => $player->getEspionageLevel(),
            'research' => $this->planetService->getTechnologyResearchTime('energy_technology'),
        ];
        $before = $measure();
        $this->assertSame(3, $before['intelligence']);

        $this->hireOfficers(Officer::Admiral, Officer::Technocrat);
        $this->assertSame([
            'fleets' => $before['fleets'] + 2,
            'expeditions' => $before['expeditions'] + 1,
            'intelligence' => 5,
            'research' => (float)(int)($before['research'] * 0.75),
        ], $measure());

        // Production of the Mine, without what the base yields on its own.
        $mine = fn (): float => $this->planetService->getObjectProduction('metal_mine', force_factor: true)->metal->get();
        $production = $mine();
        $this->hireOfficers(Officer::Geologist);
        $this->assertEqualsWithDelta($production * 1.1, $mine(), 1);

        $this->hireOfficers(...Officer::cases());
        $this->assertEqualsWithDelta($production * 1.12, $mine(), 2);
        $this->assertSame([$before['fleets'] + 3, 6], [$player->getFleetSlotsMax(), $player->getEspionageLevel()]);
    }

    /**
     * Test that the Chief Engineer halves the defenses that are lost for good.
     */
    public function testDefensesWithTheChiefEngineer(): void
    {
        $settings = resolve(SettingsService::class);
        $settings->set('defense_repair_rate', 0);
        $this->planetAddUnit('rocket_launcher', 1000);

        $attacker = new AttackerFleet();
        $attacker->units = new UnitCollection();
        $attacker->units->addUnit(ObjectService::getUnitObjectByMachineName('bomber'), 3000);
        $player = $this->planetService->getPlayer();
        $this->assertNotNull($player);
        $attacker->player = $player;
        $attacker->fleetMissionId = 0;
        $attacker->ownerId = $this->currentUserId;
        $attacker->cargoResources = new Resources(0, 0, 0, 0);
        $attacker->isInitiator = true;
        $attacker->fleetMission = null;
        $repaired = fn (): int => (new PhpBattleEngine([$attacker], $this->planetService, [DefenderFleet::fromPlanet($this->planetService)], $settings))
            ->simulateBattle()->repairedDefenses->getAmount();

        $this->assertSame(0, $repaired());

        $this->hireOfficers(Officer::Engineer);
        $this->assertEqualsWithDelta(500, $repaired(), 120);
    }

    /**
     * Test that only the Chief of Staff can queue buildings and researches.
     */
    public function testQueueNeedsTheChiefOfStaff(): void
    {
        $this->planetAddResources(new Resources(1000000, 1000000, 1000000, 0));
        $this->planetSetObjectLevel('research_lab', 1);
        $levels = fn (string $queue): array => array_column($this->get('/ajax/interface?page=base')->json("queues.{$queue}"), 'level');

        for ($i = 0; $i < 2; $i++) {
            $this->addResourceBuildRequest('metal_mine', true);
            $this->addResearchBuildRequest('energy_technology');
        }
        $this->assertSame([[1], [1]], [$levels('build'), $levels('research')]);
        $objects = $this->get('/ajax/interface?page=base')->json('objects');
        $this->assertSame(['needs_chief', 'needs_chief'], [$objects['metal_mine']['blocked'], $objects['energy_technology']['blocked']]);
        $this->assertSame([], $this->get('/ajax/interface?page=base')->json('cargo'));

        $this->hireOfficers(Officer::Commander);
        for ($i = 0; $i < 6; $i++) {
            $this->addResourceBuildRequest('metal_mine', true);
            $this->addResearchBuildRequest('energy_technology');
        }
        $this->assertSame([[1, 2, 3, 4, 5], [1, 2, 3, 4, 5]], [$levels('build'), $levels('research')]);
        $this->assertSame('queue_full', $this->get('/ajax/interface?page=base')->json('objects.metal_mine.blocked'));
        $this->assertSame(['small_cargo', 'large_cargo'], array_column($this->get('/ajax/interface?page=base')->json('cargo'), 'object'));
    }

    /**
     * Test that a base that nobody looked at only gets the bonus until the contract ended.
     */
    public function testBonusEndsWithTheContract(): void
    {
        $this->user(['dark_matter' => 5000]);
        $this->planetSetObjectLevel('metal_mine', 10);
        $this->planetSetObjectLevel('solar_plant', 15);
        $this->planetSetObjectLevel('metal_store', 15);
        $this->planetService->updateResourceStorageStats();
        $this->planetService->updateResourceProductionStats();
        $normal = $this->planetService->getMetalProductionPerHour();

        $this->hire('geologist', 'week')->assertJson(['status' => 'success']);
        $this->planetService->reloadPlanet();
        $raised = $this->planetService->getMetalProductionPerHour();
        $this->assertGreaterThan($normal, $raised);
        $metal = $this->planetService->metal()->get();

        $this->travel(17)->days();
        $this->get('/ajax/interface')->assertStatus(200);
        $this->planetService->reloadPlanet();

        $this->assertEqualsWithDelta($metal + $raised * 7 * 24 + $normal * 10 * 24, $this->planetService->metal()->get(), 5);
        $this->assertEquals($normal, $this->planetService->getMetalProductionPerHour());
    }

    /**
     * Test that items are paid once, wait in the inventory and shorten what is in progress.
     */
    public function testItems(): void
    {
        $this->user(['dark_matter' => 10000]);
        $this->planetAddResources(new Resources(10000000, 10000000, 10000000, 0));
        $this->planetSetObjectLevel('research_lab', 1);
        $this->planetSetObjectLevel('shipyard', 2);
        $this->playerSetResearchLevel('combustion_drive', 2);
        $this->planetSetObjectLevel('metal_mine', 24);
        $this->playerSetResearchLevel('energy_technology', 11);

        foreach (['kraken', 'detroid', 'newtron', 'kraken'] as $item) {
            $this->item('buy', $item, 'bronze')->assertJson(['status' => 'success']);
        }
        $this->assertSame(7200, $this->influence());
        $this->item('buy', 'kraken', 'gold')->assertJson(['status' => 'success']);
        $this->item('buy', 'kraken', 'gold')->assertStatus(400);
        $this->assertSame(['kraken bronze 2', 'kraken gold 1', 'detroid bronze 1', 'newtron bronze 1'], $this->inventory());

        // Nothing is lost when there is nothing to shorten.
        $this->item('use', 'kraken', 'bronze')->assertStatus(400)->assertJson(['message' => __('t_interface.staff.nothing_to_shorten')]);
        $this->item('use', 'newtron', 'gold')->assertStatus(400)->assertJson(['message' => __('t_interface.staff.no_item')]);

        $this->addResourceBuildRequest('metal_mine');
        $this->addResearchBuildRequest('energy_technology');
        $this->addShipyardBuildRequest('small_cargo', 20);
        $this->addShipyardBuildRequest('small_cargo', 5);
        $before = $this->ends();
        $this->assertGreaterThan((int)now()->timestamp + 1800, min($before['build'][0], $before['research'][0], $before['units'][0]));

        $this->item('use', 'kraken', 'bronze')->assertJson(['status' => 'success']);
        $this->item('use', 'newtron', 'bronze')->assertJson(['status' => 'success']);
        $this->item('use', 'detroid', 'bronze')->assertJson(['status' => 'success']);
        $this->assertSame(array_map(fn (array $ends): array => array_map(fn (int $end): int => $end - 1800, $ends), $before), $this->ends());
        $this->assertSame(['kraken bronze 1', 'kraken gold 1'], $this->inventory());

        // The ships that the time was enough for are ready.
        $this->planetService->reloadPlanet();
        $order = UnitQueue::where('planet_id', $this->currentPlanetId)->orderBy('id')->firstOrFail();
        $this->assertSame((int)floor(1800 / ($order->time_duration / 20)), $this->planetService->getObjectAmount('small_cargo'));

        // An item that saves more than what is left finishes the order.
        $this->travelTo(Date::createFromTimestamp($this->ends()['build'][0] - 60));
        $this->item('use', 'kraken', 'gold')->assertJson(['status' => 'success']);
        $this->assertSame([], $this->ends()['build']);
        $this->planetService->reloadPlanet();
        $this->assertSame(25, $this->planetService->getObjectLevel('metal_mine'));
    }

    /**
     * Test that every class pays 10% less to speed up its own kind of order.
     */
    public function testClassesSpeedUpForLess(): void
    {
        $halving = resolve(HalvingService::class);
        $prices = function (CharacterClass $class) use ($halving): array {
            $this->user(['character_class' => $class->value]);
            $user = User::findOrFail($this->currentUserId);

            return array_map(fn (string $queue): int => $halving->calculateHalvingCost(7200, $queue, $user), ['building', 'unit', 'research']);
        };

        $this->assertSame([2700, 3000, 3000], $prices(CharacterClass::COLLECTOR));
        $this->assertSame([3000, 2700, 3000], $prices(CharacterClass::GENERAL));
        $this->assertSame([3000, 3000, 2700], $prices(CharacterClass::DISCOVERER));

        // The price on the screen is the one that is paid.
        $this->user(['character_class' => CharacterClass::DISCOVERER->value, 'dark_matter' => 100000]);
        $this->planetAddResources(new Resources(10000000, 10000000, 10000000, 0));
        $this->planetSetObjectLevel('research_lab', 1);
        $this->playerSetResearchLevel('energy_technology', 11);
        $this->addResearchBuildRequest('energy_technology');
        $this->travel(1)->hours();
        $order = $this->get('/ajax/interface')->json('queues.research.0');
        $this->postJson('/ajax/research/halve-research', ['queue_item_id' => $order['id'], '_token' => csrf_token()])->assertJson(['success' => true]);
        $this->assertSame(100000 - $order['influence'], $this->influence());
    }

    /**
     * @return TestResponse<Response>
     */
    private function hire(string $officer, string $period): TestResponse
    {
        return $this->post('/premium/hire', ['_token' => csrf_token(), 'officer' => $officer, 'period' => $period]);
    }

    /**
     * @return TestResponse<Response>
     */
    private function item(string $action, string $item, string $quality): TestResponse
    {
        return $this->post("/shop/{$action}", ['_token' => csrf_token(), 'item' => $item, 'quality' => $quality]);
    }

    /**
     * @return array<string, int|null>
     */
    private function contracts(): array
    {
        return array_column($this->staff()['officers'], 'until', 'key');
    }

    private function influence(): int
    {
        return User::findOrFail($this->currentUserId)->dark_matter;
    }

    /**
     * @return array<int, string>
     */
    private function inventory(): array
    {
        return array_map(fn (array $item): string => "{$item['item']} {$item['quality']} {$item['amount']}", $this->get('/ajax/interface')->json('player.items'));
    }

    /**
     * When every order in progress ends, by queue.
     *
     * @return array<string, array<int, int>>
     */
    private function ends(): array
    {
        return array_map(fn (array $queue): array => array_column($queue, 'end'), $this->get('/ajax/interface')->json('queues'));
    }

    /**
     * @param array<string, mixed> $values
     */
    private function user(array $values): void
    {
        User::findOrFail($this->currentUserId)->forceFill($values)->save();
        Auth::setUser(User::findOrFail($this->currentUserId));
    }

    /**
     * @return array<string, mixed>
     */
    private function staff(): array
    {
        return $this->get('/ajax/interface?page=staff')->assertStatus(200)->json('staff');
    }

    /**
     * @return array{int|null, int, int}
     */
    private function classState(): array
    {
        $staff = $this->staff();

        return [$staff['class'], $staff['cost'], $staff['nextCost']];
    }
}
