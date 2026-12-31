<?php

namespace Tests\Feature;

use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use OGame\Factories\PlayerServiceFactory;
use OGame\Models\Planet;
use OGame\Models\PlanetBooster;
use OGame\Models\User;
use OGame\Models\UserItem;
use OGame\Services\ItemService;
use OGame\Services\SupplyService;
use Tests\IsolatedAccountTestCase;

/**
 * Test the boosters of production, the deliveries of resources and the hall of the market.
 */
class BoosterTest extends IsolatedAccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->planetSetObjectLevel('metal_mine', 15);
        $this->planetSetObjectLevel('solar_plant', 20);
        $this->planetSetObjectLevel('metal_store', 5);
        $this->setInfluence(100000);
    }

    public function testABoosterRaisesTheProductionOfItsBase(): void
    {
        $before = $this->perHour();
        $this->give('metal_booster', 'gold');
        $this->order('/shop/use', ['item' => 'metal_booster', 'quality' => 'gold'])->assertStatus(200);

        [$materials, $components] = $this->perHour();
        $this->assertGreaterThan($before[0] * 1.2, $materials);
        $this->assertLessThanOrEqual($before[0] * 1.3 + 1, $materials);
        $this->assertEquals($before[1], $components);
        $this->assertEquals(0, UserItem::where('user_id', $this->currentUserId)->sum('amount'));

        $active = $this->shop()['items'][3]['active'];
        $this->assertSame(['gold', 30], [$active['quality'], $active['percent']]);

        // The inventory opens on every page and knows what already works at this base.
        $this->give('metal_booster', 'silver');
        $this->give('kraken', 'gold');
        $items = $this->interfaceState($this->get('/research'))['player']['items'];
        $this->assertSame([['kraken', 360, null, null], ['metal_booster', null, 20, 'gold']], array_map(fn (array $item): array => [$item['item'], $item['minutes'], $item['percent'], $item['active']['quality'] ?? null], $items));
    }

    public function testTheSameQualityAddsDaysAndAnotherOneHasToWait(): void
    {
        foreach (['bronze', 'bronze', 'silver'] as $quality) {
            $this->give('metal_booster', $quality);
        }
        $bronze = ['item' => 'metal_booster', 'quality' => 'bronze'];
        $this->order('/shop/use', $bronze)->assertStatus(200);
        $this->order('/shop/use', $bronze)->assertStatus(200);

        $booster = PlanetBooster::where('planet_id', $this->currentPlanetId)->sole();
        $this->assertSame(14 * 86400, $booster->ends_at - $booster->starts_at);

        // The other one stays in the inventory.
        $this->order('/shop/use', ['item' => 'metal_booster', 'quality' => 'silver'])->assertStatus(400);
        $this->assertEquals(1, UserItem::where('user_id', $this->currentUserId)->sum('amount'));
    }

    public function testABoosterOnlyHelpsUntilItEnds(): void
    {
        Planet::whereKey($this->currentPlanetId)->update(['metal' => 0, 'time_last_update' => Date::now()->timestamp]);
        [$usual] = $this->perHour();

        $now = (int)Date::now()->timestamp;
        PlanetBooster::create(['planet_id' => $this->currentPlanetId, 'resource' => 'metal', 'quality' => 'gold', 'percent' => 30, 'starts_at' => $now, 'ends_at' => $now + 3600]);
        $this->app->forgetScopedInstances();
        $this->planetService->reloadPlanet();
        $this->planetService->updateResourceProductionStats();
        [$boosted] = $this->perHour();
        $this->assertGreaterThan($usual, $boosted);

        $this->travel(2)->hours();
        $this->get('/resources')->assertStatus(200);

        // One hour with the booster and another one without it.
        $this->assertEqualsWithDelta($usual + $boosted, $this->metal(), 10);
        $this->assertEquals($usual, $this->perHour()[0]);
    }

    public function testADeliveryArrivesAtOnce(): void
    {
        $offer = $this->shop()['supplies'][0]['offers'][1];
        $stock = $this->metal();

        $this->order('/shop/supplies', ['resource' => 'metal', 'size' => 50])->assertStatus(200);

        $this->assertEqualsWithDelta($stock + $offer['amount'], $this->metal(), 5);
        $this->assertSame(100000 - $offer['price'], $this->influence());
    }

    public function testADeliveryNeedsRoomAndInfluence(): void
    {
        $this->order('/shop/supplies', ['resource' => 'metal', 'size' => 100])->assertStatus(200);
        $this->order('/shop/supplies', ['resource' => 'metal', 'size' => 10])->assertStatus(400);

        $this->setInfluence(10);
        $this->order('/shop/supplies', ['resource' => 'crystal', 'size' => 10])->assertStatus(400);
        $this->assertSame(10, $this->influence());
        $this->order('/shop/supplies', ['resource' => 'crystal', 'size' => 30])->assertStatus(422);
    }

    /**
     * @throws Exception
     */
    public function testNobodyReceivesDeliveriesOnVacation(): void
    {
        User::whereKey($this->currentUserId)->update(['vacation_mode' => true]);
        $player = resolve(PlayerServiceFactory::class)->make($this->currentUserId, true);

        $this->expectException(Exception::class);
        resolve(SupplyService::class)->deliver($player, 'metal', 10);
    }

    public function testTheHallTellsWhatIsGoingOn(): void
    {
        $response = $this->get('/market')->assertStatus(200);
        $response->assertSee('data-tab="market"', false);

        $market = $this->interfaceState($response)['market'];
        $this->assertNull($market['buys']);
        $this->assertFalse($market['opened']);
        $this->assertGreaterThan(Date::now()->timestamp, $market['auction']['endsAt']);
        $this->assertSame(35, $market['scrap']);
        $this->assertSame($market['auction']['item'], $this->get('/ajax/interface?page=market')->json('market.auction.item'));
    }

    public function testInfluenceIsNotOnSaleYet(): void
    {
        $this->assertSame([5000, 15000, 40000, 100000], $this->shop()['packs']);
    }

    /**
     * @return array<int, int|float>
     */
    private function perHour(): array
    {
        return $this->interfaceState($this->get('/resources'))['resources']['perHour'];
    }

    /**
     * @return array<string, mixed>
     */
    private function shop(): array
    {
        return $this->interfaceState($this->get('/shop')->assertStatus(200))['staff'];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function order(string $path, array $data): TestResponse
    {
        return $this->postJson($path, $data);
    }

    private function give(string $item, string $quality): void
    {
        resolve(ItemService::class)->give($this->currentUserId, $item, $quality);
    }

    private function metal(): float
    {
        return Planet::findOrFail($this->currentPlanetId)->metal;
    }

    private function setInfluence(int $amount): void
    {
        User::whereKey($this->currentUserId)->update(['dark_matter' => $amount]);
        Auth::setUser(User::findOrFail($this->currentUserId));
    }

    private function influence(): int
    {
        return (int)User::whereKey($this->currentUserId)->value('dark_matter');
    }
}
