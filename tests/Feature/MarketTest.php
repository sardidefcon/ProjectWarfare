<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use OGame\Models\Auction;
use OGame\Models\AuctionBid;
use OGame\Models\Message;
use OGame\Models\Planet;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\Models\UserItem;
use OGame\Services\AuctionService;
use Symfony\Component\HttpFoundation\Response;
use Tests\IsolatedAccountTestCase;

/**
 * Test the auction house and the importer, which give items for resources.
 */
class MarketTest extends IsolatedAccountTestCase
{
    private Auction $auction;

    protected function setUp(): void
    {
        parent::setUp();

        config(['market.auction.minimum' => ['bronze' => 20000, 'silver' => 20000, 'gold' => 20000]]);
        Auction::query()->delete();
        $this->auction = resolve(AuctionService::class)->current();
        $this->planetAddResources(new Resources(100000, 100000, 100000));
    }

    /**
     * Test that an offer below the minimum is refused, and that the first good one takes the lead and is paid.
     */
    public function testBidding(): void
    {
        $before = $this->metal();
        $this->bid(19999)->assertStatus(400)->assertJson(['message' => __('t_interface.market.bid_too_low')]);
        $this->assertSame($before, $this->metal());

        // 2,000 + 6,000 * 1.5 + 3,000 * 3
        $this->bid(2000, 6000, 3000)->assertJson(['status' => 'success']);
        $this->assertSame($before - 2000, $this->metal());

        $state = $this->auctionState();
        $this->assertSame([true, 20000, 20000, 21000, 1], [$state['leading'], $state['highest'], $state['mine'], $state['next'], $state['bidders']]);
        $this->assertSame($this->currentUsername, $state['leader']);

        $this->bid(50000)->assertStatus(400)->assertJson(['message' => __('t_interface.market.already_leading')]);
    }

    /**
     * Test that a player pays only the difference to take the lead again.
     */
    public function testBidsAddUp(): void
    {
        $this->bid(20000)->assertJson(['status' => 'success']);
        $this->rivalBids(30000);

        $state = $this->auctionState();
        $this->assertSame([false, 30000, 20000, 31500], [$state['leading'], $state['highest'], $state['mine'], $state['next']]);

        $this->bid(11499)->assertStatus(400);
        $this->bid(11500)->assertJson(['status' => 'success']);
        $this->assertSame([true, 31500], [$this->auctionState()['leading'], $this->auctionState()['mine']]);
    }

    /**
     * Test that a base cannot bid more than it has.
     */
    public function testBidWithoutResources(): void
    {
        $this->bid(100000000)->assertStatus(400)->assertJson(['message' => __('t_interface.market.not_enough')]);
        $this->assertSame(0, AuctionBid::count());
    }

    /**
     * Test that a bid at the last moment gives the others time to answer.
     */
    public function testLastBidsExtendTheAuction(): void
    {
        $this->bid(20000);
        $this->assertSame($this->auction->ends_at, $this->auction->refresh()->ends_at);
        $this->rivalBids(30000);

        Date::setTestNow(Date::createFromTimestamp($this->auction->ends_at - 5));
        $this->bid(20000)->assertJson(['status' => 'success']);
        $this->assertSame((int)now()->timestamp + config('market.auction.overtime'), $this->auction->refresh()->ends_at);
    }

    /**
     * Test that the highest bid gets the item once, and that the next auction begins.
     */
    public function testWinning(): void
    {
        $rival = $this->rivalBids(20000);
        $this->bid(25000)->assertJson(['status' => 'success']);
        $rivalMetal = (int)Planet::findOrFail($rival->planet_id)->metal;

        $this->finish();
        $this->finish();

        $this->assertSame($this->currentUserId, $this->auction->refresh()->winner_id);
        $this->assertSame(1, (int)UserItem::where('user_id', $this->currentUserId)->where('item', $this->auction->item)->where('quality', $this->auction->quality)->value('amount'));
        $this->assertSame($rivalMetal + 20000, (int)Planet::findOrFail($rival->planet_id)->metal);
        $this->assertSame(1, Message::where('user_id', $this->currentUserId)->where('key', 'auction_won')->count());

        $state = $this->auctionState();
        $this->assertNotSame($this->auction->id, $state['id']);
        $this->assertSame($this->currentUsername, $state['last']['winner']);
    }

    /**
     * Test that those who lose get everything back at the base that paid.
     */
    public function testLosing(): void
    {
        $this->bid(5000, 5000, 5000);
        $metal = $this->metal();
        $rival = $this->rivalBids(60000);

        $this->finish();

        $this->assertSame($rival->user_id, $this->auction->refresh()->winner_id);
        $this->assertSame($metal + 5000, $this->metal());
        $this->assertSame(0, UserItem::where('user_id', $this->currentUserId)->count());
        $this->assertSame(1, Message::where('user_id', $this->currentUserId)->where('key', 'auction_lost')->count());
        $this->bid(70000)->assertStatus(400)->assertJson(['message' => __('t_interface.market.auction_over')]);
    }

    /**
     * Test that an auction without bids ends without a winner.
     */
    public function testNobodyBids(): void
    {
        $this->finish();

        $this->assertNotNull($this->auction->refresh()->closed_at);
        $this->assertNull($this->auction->winner_id);
        $this->assertNull($this->auctionState()['last']['winner']);
    }

    /**
     * Test that the container is paid with resources, once a day.
     */
    public function testContainerOfTheDay(): void
    {
        $imports = $this->marketState('/merchant/imports')['imports'];
        $this->assertSame(config('market.imports.minimum'), $imports['price']);
        $this->assertNull($imports['opened']);

        $this->open(9999)->assertStatus(400)->assertJson(['message' => __('t_interface.market.price_changed')]);
        $metal = $this->metal();
        $item = $this->open(10000)->assertJson(['status' => 'success'])->json('item');
        $this->assertSame($metal - 10000, $this->metal());
        $this->assertSame(1, (int)UserItem::where('user_id', $this->currentUserId)->where('item', $item)->value('amount'));
        $this->assertSame($item, $this->marketState('/merchant/imports')['imports']['opened']['item']);

        $this->open(10000)->assertStatus(400)->assertJson(['message' => __('t_interface.market.already_opened')]);
        $this->assertSame($metal - 10000, $this->metal());

        Date::setTestNow(now()->addDay());
        $this->assertNull($this->marketState('/merchant/imports')['imports']['opened']);
    }

    /**
     * Test that nothing is opened when the base cannot pay.
     */
    public function testContainerWithoutResources(): void
    {
        $this->open(100000000)->assertStatus(400)->assertJson(['message' => __('t_interface.market.not_enough')]);

        $this->assertNull($this->marketState('/merchant/imports')['imports']['opened']);
        $this->assertSame(0, UserItem::where('user_id', $this->currentUserId)->count());
    }

    /**
     * @return TestResponse<Response>
     */
    private function bid(int $metal, int $crystal = 0, int $deuterium = 0): TestResponse
    {
        return $this->postJson('/merchant/auction/bid', ['auction' => $this->auction->id, 'metal' => $metal, 'crystal' => $crystal, 'deuterium' => $deuterium]);
    }

    /**
     * @return TestResponse<Response>
     */
    private function open(int $metal): TestResponse
    {
        return $this->postJson('/merchant/imports/open', ['metal' => $metal, 'crystal' => 0, 'deuterium' => 0]);
    }

    private function rivalBids(int $metal): AuctionBid
    {
        $rival = User::factory()->create();
        $planet = Planet::factory()->create(['user_id' => $rival->id, 'galaxy' => 9, 'system' => 499, 'planet' => 9, 'time_last_update' => (int)now()->timestamp]);

        return AuctionBid::create([
            'auction_id' => $this->auction->id,
            'user_id' => $rival->id,
            'planet_id' => $planet->id,
            'metal' => $metal,
            'crystal' => 0,
            'deuterium' => 0,
            'value' => $metal,
        ]);
    }

    /**
     * Lets the time of the auction run out.
     */
    private function finish(): void
    {
        Date::setTestNow(Date::createFromTimestamp($this->auction->refresh()->ends_at));
        $this->assertSame(0, Artisan::call('ogamex:scheduler:advance-auction'));
    }

    private function metal(): int
    {
        return (int)Planet::findOrFail($this->planetService->getPlanetId())->metal;
    }

    /**
     * @return array<string, mixed>
     */
    private function auctionState(): array
    {
        return $this->marketState('/merchant/auction')['auction'];
    }

    /**
     * @return array<string, mixed>
     */
    private function marketState(string $path): array
    {
        return $this->interfaceState($this->get($path)->assertStatus(200))['merchant'];
    }
}
