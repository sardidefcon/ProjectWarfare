<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Enums\InstallationType;
use OGame\Factories\PlanetServiceFactory;
use OGame\Factories\PlayerServiceFactory;
use OGame\GameMissions\BattleEngine\BattleEngine;
use OGame\GameMissions\BattleEngine\Models\AttackerFleet;
use OGame\GameMissions\BattleEngine\Models\DefenderFleet;
use OGame\GameMissions\BattleEngine\PhpBattleEngine;
use OGame\GameMissions\BattleEngine\RustBattleEngine;
use OGame\GameMissions\EspionageMission;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\Installation;
use OGame\Models\Planet;
use OGame\Models\Resources;
use OGame\Models\Setting;
use OGame\Services\ContinentMapService;
use OGame\Services\InstallationPlacementService;
use OGame\Services\InstallationService;
use OGame\Services\ObjectService;
use OGame\Services\PlanetService;
use OGame\Services\SettingsService;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\IsolatedAccountTestCase;

/**
 * Great installations that the players of a region repair together.
 */
class InstallationTest extends IsolatedAccountTestCase
{
    private SettingsService $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings = resolve(SettingsService::class);
        Installation::query()->delete();
        Setting::whereLike('key', 'installation_regions_%')->delete();
        app()->forgetInstance(SettingsService::class);
        $this->settings = resolve(SettingsService::class);
    }

    /**
     * Puts an installation in the region of the player's base, and none anywhere else.
     */
    private function install(InstallationType $type, int $level = 0, string|null $mineral = null): Installation
    {
        for ($continent = 1; $continent <= $this->settings->numberOfGalaxies(); $continent++) {
            $this->settings->set("installation_regions_{$continent}", 499);
        }
        $coordinates = $this->planetService->getPlanetCoordinates();
        Installation::query()->delete();
        $installation = Installation::create([
            'galaxy' => $coordinates->galaxy,
            'system' => $coordinates->system,
            'type' => $type,
            'mineral' => $mineral,
            'completions' => $level > 0 ? array_map(fn (int $step): int => $this->now() - $step, range($level, 1)) : [],
        ]);
        app()->forgetInstance(InstallationService::class);

        return $installation;
    }

    private function now(): int
    {
        return (int)Date::now()->timestamp;
    }

    /**
     * @return array<string, mixed>
     */
    private function region(): array
    {
        $coordinates = $this->planetService->getPlanetCoordinates();

        return $this->post('ajax/galaxy', ['_token' => csrf_token(), 'galaxy' => $coordinates->galaxy, 'system' => $coordinates->system])->assertOk()->json('system');
    }

    public function testWorldGetsItsShareOfInstallationsOnce(): void
    {
        $this->settings->set('number_of_galaxies', 8);
        $this->settings->set('systems_per_galaxy', 99);
        resolve(InstallationPlacementService::class)->maintain();

        $placed = Installation::orderBy('id')->get();
        $amounts = $placed->countBy(fn (Installation $installation): string => $installation->type->value);
        $this->assertEquals(['radar' => 85, 'open_pit_mine' => 129, 'fortress' => 85, 'nuclear_plant' => 12], $amounts->all());

        // Islands always have one, and mines give one mineral or the other.
        foreach (range(1, 8) as $continent) {
            $regions = $placed->where('galaxy', $continent)->pluck('system')->all();
            $this->assertSame([], array_diff(resolve(ContinentMapService::class)->islands($continent), $regions));

            $plants = $placed->where('galaxy', $continent)->where('type', InstallationType::NuclearPlant)->pluck('system')->sort()->values();
            foreach ($plants as $index => $region) {
                foreach ($plants->slice($index + 1) as $other) {
                    $this->assertGreaterThanOrEqual(10, min($other - $region, 99 - $other + $region));
                }
            }
        }
        $mines = $placed->where('type', InstallationType::OpenPitMine);
        $this->assertEqualsWithDelta($mines->where('mineral', 'metal')->count(), $mines->where('mineral', 'crystal')->count(), 3);

        // Nothing moves afterwards, not even when the world grows.
        $before = $placed->map->only(['id', 'galaxy', 'system', 'type'])->all();
        app()->forgetInstance(SettingsService::class);
        resolve(InstallationPlacementService::class)->maintain();
        $this->assertSame($placed->count(), Installation::count());

        resolve(SettingsService::class)->set('systems_per_galaxy', 150);
        resolve(InstallationPlacementService::class)->maintain();
        $this->assertGreaterThan($placed->count(), Installation::count());
        $this->assertEquals($before, Installation::whereIn('id', $placed->pluck('id'))->orderBy('id')->get()->map->only(['id', 'galaxy', 'system', 'type'])->all());
        $this->assertSame(0, Installation::whereNotIn('id', $placed->pluck('id'))->where('system', '<=', 99)->count());
    }

    public function testMapShowsTheInstallation(): void
    {
        $this->install(InstallationType::Radar);
        $region = $this->region();
        $this->assertSame('radar', $region['installation']['type']);
        $this->assertSame(0, $region['installation']['level']);
        $this->assertNull($region['installation']['effect']);
        $this->assertSame([40000, 50000, 10000], $region['installation']['cost']);
        $this->assertSame([false, true, true, true, false], array_column($region['installation']['levels'], 'isStep'));
        $this->assertStringContainsString('radar-ruins', $region['map']['installation']['photo']);
        $this->assertFileExists(public_path('img/regions/temperate-coast/installations/radar-ruins.webp'));

        $coordinates = $this->planetService->getPlanetCoordinates();
        $this->getJson("ajax/continent?continent={$coordinates->galaxy}")->assertOk()
            ->assertJsonPath('installations.0.region', $coordinates->system)
            ->assertJsonPath('installations.0.type', 'radar');

        Installation::query()->delete();
        app()->forgetInstance(InstallationService::class);
        $region = $this->region();
        $this->assertNull($region['installation']);
        $this->assertNull($region['map']['installation']);
    }

    public function testLandscapeOfItsOwnIsUsedWhenThereIsOne(): void
    {
        config(['region.scenes.temperate-coast.landscapes' => ['radar', 'radar-repaired', 'none']]);

        $this->install(InstallationType::Radar);
        $this->assertStringEndsWith('temperate-coast/radar/west.webp', $this->region()['map']['landscape'][0]);
        $this->install(InstallationType::Radar, 1);
        $this->assertStringEndsWith('temperate-coast/radar-repaired/west.webp', $this->region()['map']['landscape'][0]);
        $this->install(InstallationType::Fortress);
        $this->assertStringEndsWith('temperate-coast/west.webp', $this->region()['map']['landscape'][0]);
        Installation::query()->delete();
        app()->forgetInstance(InstallationService::class);
        $this->assertStringEndsWith('temperate-coast/none/west.webp', $this->region()['map']['landscape'][0]);
    }

    public function testDonationsStartTheWorks(): void
    {
        $installation = $this->install(InstallationType::Radar);
        $this->planetAddResources(new Resources(1000000, 1000000, 1000000, 0));
        $order = ['_token' => csrf_token(), 'installation' => $installation->id, 'base' => $this->currentPlanetId];

        $this->post('ajax/installation/donate', [...$order, 'metal' => 30000])->assertOk()->assertJsonPath('given', [30000, 0, 0]);
        $region = $this->region();
        $this->assertSame([30000, 0, 0], $region['installation']['given']);
        $this->assertNull($region['installation']['worksEnd']);

        // What is no longer needed stays in the base.
        $before = Planet::findOrFail($this->currentPlanetId)->metal;
        $this->post('ajax/installation/donate', [...$order, 'metal' => 500000, 'crystal' => 500000, 'deuterium' => 500000])->assertOk()->assertJsonPath('given', [10000, 50000, 10000]);
        $this->assertEqualsWithDelta($before - 10000, Planet::findOrFail($this->currentPlanetId)->metal, 1);

        $region = $this->region()['installation'];
        $this->assertSame(0, $region['level']);
        $this->assertSame($this->now() + 6 * 3600, $region['worksEnd']);
        $this->assertNull($region['cost']);
        $this->assertSame([['name' => $this->currentUsername, 'alliance' => null, 'amounts' => [40000, 50000, 10000]]], $region['donors']);

        // Nobody can donate during the works.
        $this->post('ajax/installation/donate', [...$order, 'metal' => 1000])->assertStatus(400);

        $this->travel(6)->hours();
        $region = $this->region()['installation'];
        $this->assertSame(1, $region['level']);
        $this->assertSame('+1 level of Intelligence', $region['effect']);
        $this->assertSame([120000, 150000, 30000], $region['cost']);
        $this->assertSame([0, 0, 0], $region['given']);
        $this->assertCount(1, $region['donors']);
    }

    public function testDonationsAreOnlyFromOwnBasesOfTheRegion(): void
    {
        $installation = $this->install(InstallationType::Fortress);
        $foreign = Planet::where('user_id', '!=', $this->currentUserId)->firstOrFail();
        $order = ['_token' => csrf_token(), 'installation' => $installation->id, 'metal' => 100];
        $this->post('ajax/installation/donate', [...$order, 'base' => $foreign->id])->assertStatus(400);
        $this->post('ajax/installation/donate', [...$order, 'base' => $this->currentPlanetId, 'metal' => 0])->assertStatus(400);

        // More than there is in the base.
        $this->post('ajax/installation/donate', [...$order, 'base' => $this->currentPlanetId, 'metal' => 70000])->assertStatus(400);

        $installation->update(['system' => $installation->system === 1 ? 2 : $installation->system - 1]);
        app()->forgetInstance(InstallationService::class);
        $this->post('ajax/installation/donate', [...$order, 'base' => $this->currentPlanetId])->assertStatus(400);
        $this->assertSame(0, $installation->refresh()->metal);
    }

    public function testFullyRepairedInstallationNeedsNothing(): void
    {
        $installation = $this->install(InstallationType::NuclearPlant, 5);
        $this->assertNull($this->region()['installation']['cost']);
        $this->post('ajax/installation/donate', ['_token' => csrf_token(), 'installation' => $installation->id, 'base' => $this->currentPlanetId, 'metal' => 10])->assertStatus(400);
    }

    public function testMineAndNuclearPlantRaiseProduction(): void
    {
        $this->planetSetObjectLevel('metal_mine', 20);
        $this->planetSetObjectLevel('crystal_mine', 20);
        $this->planetSetObjectLevel('solar_plant', 30);
        $produced = function (string $building, string $resource): array {
            $object = ObjectService::getGameObjectsWithProductionByMachineName($building);
            $index = $this->planetService->getObjectProductionIndex($object, $this->planetService->getObjectLevel($building));

            return [$index->mine->{$resource}->get(), $index->installation->{$resource}->get()];
        };

        $this->install(InstallationType::OpenPitMine, 3, 'metal');
        [$mine, $extra] = $produced('metal_mine', 'metal');
        $this->assertEqualsWithDelta($mine * 0.06, $extra, 1);
        $this->assertEquals(0, $produced('crystal_mine', 'crystal')[1]);
        $this->assertEquals(0, $produced('solar_plant', 'energy')[1]);

        $this->install(InstallationType::NuclearPlant, 5);
        [$plant, $extra] = $produced('solar_plant', 'energy');
        $this->assertEqualsWithDelta($plant * 0.25, $extra, 1);
        // What the plants use does not change.
        $this->assertEquals(0, $produced('metal_mine', 'energy')[1]);
        $this->assertEquals(0, $produced('metal_mine', 'metal')[1]);
    }

    /**
     * A base whose player was away gets the extra production only from the end of the works.
     */
    public function testProductionChangesWhenTheWorksEnd(): void
    {
        $this->planetSetObjectLevel('metal_mine', 10);
        $this->planetSetObjectLevel('solar_plant', 20);
        $this->planetSetObjectLevel('metal_store', 15);
        $installation = $this->install(InstallationType::OpenPitMine, 0, 'metal');
        $this->planetService->update();
        $rate = Planet::findOrFail($this->currentPlanetId)->metal_production;
        $before = Planet::findOrFail($this->currentPlanetId)->metal;

        $installation->update(['completions' => [$this->now() + 3600]]);
        app()->forgetInstance(InstallationService::class);
        $this->travel(3)->hours();
        $this->planetService->update();

        $after = Planet::findOrFail($this->currentPlanetId);
        $this->assertGreaterThan($rate, $after->metal_production);
        $this->assertEqualsWithDelta($before + $rate + 2 * $after->metal_production, $after->metal, 3);
    }

    public function testRadarAddsIntelligenceToTheBasesOfItsRegion(): void
    {
        $this->playerSetResearchLevel('espionage_technology', 4);
        $intelligence = new ReflectionMethod(EspionageMission::class, 'intelligenceAt');
        $mission = resolve(EspionageMission::class);

        foreach ([0 => 4, 1 => 5, 4 => 5, 5 => 6] as $level => $expected) {
            $this->install(InstallationType::Radar, $level);
            $this->assertSame($expected, $intelligence->invoke($mission, $this->planetService));
        }
        $this->install(InstallationType::Fortress, 5);
        $this->assertSame(4, $intelligence->invoke($mission, $this->planetService));
    }

    /**
     * @return array<string, array{class-string<BattleEngine>}>
     */
    public static function engines(): array
    {
        return ['php' => [PhpBattleEngine::class], 'rust' => [RustBattleEngine::class]];
    }

    /**
     * @param class-string<BattleEngine> $engine
     */
    #[DataProvider('engines')]
    public function testFortressStrengthensDefensesButNotShips(string $engine): void
    {
        $attack = function (string $unit) use ($engine): int {
            $base = resolve(PlanetServiceFactory::class)->make($this->currentPlanetId, true);
            $this->assertInstanceOf(PlanetService::class, $base);
            Planet::whereKey($this->currentPlanetId)->update(['heavy_laser' => 0, 'battle_ship' => 0, $unit => 1]);
            $base->reloadPlanet();

            $fleet = new AttackerFleet();
            $fleet->units = new UnitCollection();
            $fleet->units->addUnit(ObjectService::getUnitObjectByMachineName('deathstar'), 1);
            $fleet->player = resolve(PlayerServiceFactory::class)->make($this->currentUserId, true);
            $fleet->fleetMissionId = 1;
            $fleet->ownerId = $this->currentUserId;
            $fleet->cargoResources = new Resources(0, 0, 0, 0);
            $fleet->isInitiator = true;
            $fleet->fleetMission = null;
            $rounds = new $engine([$fleet], $base, [DefenderFleet::fromPlanet($base)], $this->settings)->simulateBattle()->rounds;

            return $rounds[0]->fullStrengthDefender;
        };

        $this->install(InstallationType::Fortress);
        $defense = $attack('heavy_laser');
        $ship = $attack('battle_ship');

        $this->install(InstallationType::Fortress, 5);
        $this->assertSame(intdiv($defense * 110, 100), $attack('heavy_laser'));
        $this->assertSame($ship, $attack('battle_ship'));
    }
}
