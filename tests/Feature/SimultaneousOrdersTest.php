<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use OGame\Factories\PlanetServiceFactory;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\DebrisField;
use OGame\Models\FleetMission;
use OGame\Models\Resources;
use OGame\Services\DebrisFieldService;
use OGame\Services\FleetMissionService;
use OGame\Services\ObjectService;
use OGame\Services\PlanetService;
use Tests\FleetDispatchTestCase;

/**
 * Two requests that arrive together both read the game as it was before the other one.
 * These tests replay that: each side holds a copy read before the other one wrote.
 */
class SimultaneousOrdersTest extends FleetDispatchTestCase
{
    protected int $missionType = 3;

    protected string $missionName = 'Transport';

    protected function basicSetup(): void
    {
        $this->playerSetResearchLevel('computer_technology', 1);
        $this->playerSetResearchLevel('combustion_drive', 2);
        $this->planetAddUnit('small_cargo', 5);
        $this->planetAddResources(new Resources(5000, 5000, 100000, 0));
    }

    /**
     * The base as another request sees it.
     */
    private function sameBase(): PlanetService
    {
        $base = resolve(PlanetServiceFactory::class)->make($this->planetService->getPlanetId(), true);
        $this->assertNotNull($base);

        return $base;
    }

    private function ships(int $amount): UnitCollection
    {
        $units = new UnitCollection();
        $units->addUnit(ObjectService::getUnitObjectByMachineName('small_cargo'), $amount);

        return $units;
    }

    public function testOrdersOfTheSamePlayerTakeTurns(): void
    {
        $isFree = fn (): bool => Cache::lock("orders:{$this->currentUserId}", 60)->get();
        Route::middleware(['web', 'auth', 'oneorder'])->match(['get', 'post'], '/taking-turns', fn () => ['free' => $isFree()]);

        $this->post('/taking-turns', ['_token' => csrf_token()])->assertExactJson(['free' => false]);
        // Looking around doesn't take a turn, and the order has given its turn back.
        $this->get('/taking-turns')->assertExactJson(['free' => true]);
    }

    public function testTheGameTakesOrdersInTurns(): void
    {
        foreach (['resources.addbuildrequest.post', 'fleet.dispatch.sendfleet', 'rewards.claim'] as $name) {
            $this->assertContains('oneorder', Route::getRoutes()->getByName($name)?->gatherMiddleware() ?? [], $name);
        }
    }

    public function testAFleetRecalledTwiceComesBackOnce(): void
    {
        $this->basicSetup();
        $this->sendMissionToSecondPlanet($this->ships(5), new Resources(100, 0, 0, 0));
        $this->travel(10)->seconds();

        $service = resolve(FleetMissionService::class, ['player' => $this->planetService->getPlayer()]);
        $mission = FleetMission::where('user_id', $this->currentUserId)->firstOrFail();
        $sameMission = FleetMission::findOrFail($mission->id);
        $service->cancelMission($mission);
        $service->cancelMission($sameMission);

        $this->assertSame(1, FleetMission::where('parent_id', $mission->id)->count());
    }

    public function testCargoAndShipsAddUpWhenTwoFleetsArrive(): void
    {
        $this->basicSetup();
        $one = $this->sameBase();
        $other = $this->sameBase();
        $metal = $one->metal()->get();

        $one->addResources(new Resources(1000, 0, 0, 0));
        $one->addUnits($this->ships(3));
        $other->addResources(new Resources(500, 0, 0, 0));
        $other->addUnits($this->ships(4));

        $this->assertSame($metal + 1500, $this->sameBase()->metal()->get());
        $this->assertSame(12, $this->sameBase()->getObjectAmount('small_cargo'));
    }

    public function testAFleetThatLeavesWhileAnotherReturnsIsNotDuplicated(): void
    {
        $this->basicSetup();
        $returning = $this->sameBase();
        $this->sameBase()->removeUnits($this->ships(5), true);
        $returning->addUnits($this->ships(2));

        $this->assertSame(2, $this->sameBase()->getObjectAmount('small_cargo'));
    }

    public function testWreckageOfTwoBattlesAddsUp(): void
    {
        $place = $this->getNearbyEmptyCoordinate();
        $fields = [];
        foreach ([300, 200] as $metal) {
            $field = resolve(DebrisFieldService::class);
            $field->loadOrCreateForCoordinates($place);
            $field->appendResources(new Resources($metal, 0, 0, 0));
            $fields[] = $field;
        }
        foreach ($fields as $field) {
            $field->save();
        }

        $saved = DebrisField::where(['galaxy' => $place->galaxy, 'system' => $place->system, 'planet' => $place->position])->get();
        $this->assertCount(1, $saved);
        $this->assertSame(500, (int)$saved->first()?->metal);
    }

    public function testRequestsSeeWhatOthersHaveJustSaved(): void
    {
        // MySQL and MariaDB call it differently.
        $level = DB::selectOne("show variables where Variable_name in ('transaction_isolation', 'tx_isolation')");
        $this->assertSame('READ-COMMITTED', $level->Value);
    }
}
