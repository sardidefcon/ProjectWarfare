<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Factories\PlanetServiceFactory;
use OGame\Factories\PlayerServiceFactory;
use OGame\GameMessages\AuctionLost;
use OGame\GameMessages\AuctionWon;
use OGame\Models\Auction;
use OGame\Models\AuctionBid;
use OGame\Models\Planet;
use OGame\Models\Resources;

/**
 * The auction house: one item at a time for the whole server, paid with resources.
 */
class AuctionService
{
    public function __construct(
        private ItemService $items,
        private MarketService $market,
        private MessageService $messages,
        private MissionService $missions,
        private PlanetServiceFactory $planets,
        private PlayerServiceFactory $players,
    ) {
    }

    /**
     * The auction in progress. When the last one is over, it is settled first and the next one begins.
     */
    public function current(): Auction
    {
        $auction = $this->open();
        if ($auction !== null && $auction->ends_at > Date::now()->timestamp) {
            return $auction;
        }

        // Only one request settles an auction and begins the next one.
        return Cache::lock('auction', 10)->block(5, function (): Auction {
            $auction = $this->open();
            if ($auction !== null && $auction->ends_at > Date::now()->timestamp) {
                return $auction;
            }
            if ($auction !== null) {
                $this->settle($auction->id);
            }

            return $this->begin();
        });
    }

    /**
     * The last auction that ended.
     */
    public function last(): Auction|null
    {
        return Auction::whereNotNull('closed_at')->latest('id')->first();
    }

    /**
     * What each player has bid in total, the highest first.
     *
     * @return array<int, int> Values by player id
     */
    public function standings(Auction $auction): array
    {
        return AuctionBid::where('auction_id', $auction->id)
            ->groupBy('user_id')
            ->orderByRaw('SUM(value) DESC')
            ->selectRaw('user_id, SUM(value) as total')
            ->pluck('total', 'user_id')
            ->map(fn (mixed $total): int => (int)$total)
            ->all();
    }

    /**
     * What the bids of a player have to add up to in order to take the lead.
     *
     * @param array<int, int> $standings
     */
    public function nextTotal(Auction $auction, array $standings): int
    {
        if ($standings === []) {
            return $auction->minimum;
        }

        return (int)ceil(max($standings) * (100 + config('market.auction.step')) / 100);
    }

    /**
     * Adds resources of the current base to the bid of the player.
     *
     * @throws Exception
     */
    public function bid(PlayerService $player, int $auctionId, Resources $resources): void
    {
        $value = $this->market->value($resources);
        $planet = $player->planets->current();

        DB::transaction(function () use ($player, $auctionId, $resources, $value, $planet): void {
            $now = (int)Date::now()->timestamp;
            $auction = Auction::whereKey($auctionId)->lockForUpdate()->first();
            if ($auction === null || $auction->closed_at !== null || $auction->ends_at <= $now) {
                throw new Exception(__('t_interface.market.auction_over'));
            }

            $standings = $this->standings($auction);
            if (array_key_first($standings) === $player->getId()) {
                throw new Exception(__('t_interface.market.already_leading'));
            }
            if (($standings[$player->getId()] ?? 0) + $value < $this->nextTotal($auction, $standings)) {
                throw new Exception(__('t_interface.market.bid_too_low'));
            }

            $this->market->pay($planet, $resources);
            AuctionBid::create([
                'auction_id' => $auction->id,
                'user_id' => $player->getId(),
                'planet_id' => $planet->getPlanetId(),
                'metal' => (int)$resources->metal->get(),
                'crystal' => (int)$resources->crystal->get(),
                'deuterium' => (int)$resources->deuterium->get(),
                'value' => $value,
            ]);
            $auction->update(['ends_at' => max($auction->ends_at, $now + config('market.auction.overtime'))]);
        });

        $this->missions->record($player, ['bid' => 1]);
    }

    private function open(): Auction|null
    {
        return Auction::whereNull('closed_at')->latest('id')->first();
    }

    private function begin(): Auction
    {
        ['item' => $item, 'quality' => $quality] = $this->market->draw(config('market.auction.odds'));
        [$shortest, $longest] = config('market.auction.minutes');

        return Auction::create([
            'item' => $item,
            'quality' => $quality,
            'minimum' => config("market.auction.minimum.{$quality}"),
            'ends_at' => (int)Date::now()->timestamp + random_int($shortest, $longest) * 60,
        ]);
    }

    /**
     * Gives the item to the highest bid and the resources back to the others.
     */
    private function settle(int $auctionId): void
    {
        DB::transaction(function () use ($auctionId): void {
            $auction = Auction::whereKey($auctionId)->lockForUpdate()->firstOrFail();
            if ($auction->closed_at !== null) {
                return;
            }

            $standings = $this->standings($auction);
            $winner = array_key_first($standings);
            $auction->update(['closed_at' => (int)Date::now()->timestamp, 'winner_id' => $winner]);
            if ($winner === null) {
                return;
            }

            $this->items->give($winner, $auction->item, $auction->quality);
            foreach ($auction->bids()->where('user_id', '!=', $winner)->get() as $bid) {
                $this->refund($bid);
            }

            foreach (array_keys($standings) as $userId) {
                $this->messages->sendSystemMessageToPlayer(
                    $this->players->make($userId),
                    $userId === $winner ? AuctionWon::class : AuctionLost::class,
                    ['item' => $auction->item, 'quality' => $auction->quality],
                );
            }
        });
    }

    /**
     * Resources go back to the base that paid, or to the first one of the player if it no longer exists.
     */
    private function refund(AuctionBid $bid): void
    {
        $share = config('market.auction.refund') / 100;
        $planetId = Planet::where('user_id', $bid->user_id)->where('destroyed', 0)->orderByRaw('id = ? DESC', [$bid->planet_id])->orderBy('id')->value('id');
        if ($planetId === null) {
            return;
        }

        // Added in the database, because the player could be using the base at this moment.
        Planet::whereKey($planetId)->incrementEach([
            'metal' => (int)floor($bid->metal * $share),
            'crystal' => (int)floor($bid->crystal * $share),
            'deuterium' => (int)floor($bid->deuterium * $share),
        ]);
        $this->planets->make($planetId)?->reloadPlanet();
    }
}
