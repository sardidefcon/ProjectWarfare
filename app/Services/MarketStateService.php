<?php

namespace OGame\Services;

/**
 * What is going on at the market, for its hall and for the bar that all of its screens share.
 */
class MarketStateService
{
    public function __construct(
        private PlayerService $player,
        private AuctionService $auctions,
        private ImportService $imports,
        private ItemService $items,
        private InterfaceStateService $interface,
        private MissionStateService $missions,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function page(): array
    {
        // The end of an auction can bring resources back, so it comes before the frame.
        $market = $this->summary();

        return [...$this->interface->frame(), 'market' => $market];
    }

    /**
     * @return array{buys: string|null, auction: array{item: string, quality: string, name: string, endsAt: int, leading: bool}, opened: bool, scrap: int, missions: array{done: int, total: int}}
     */
    public function summary(): array
    {
        $auction = $this->auctions->current();
        $merchant = cache()->get('active_merchant_' . $this->player->getId());

        return [
            'buys' => $merchant['type'] ?? null,
            'auction' => [
                'item' => $auction->item,
                'quality' => $auction->quality,
                'name' => $this->items->name($auction->item, $auction->quality),
                'endsAt' => $auction->ends_at,
                'leading' => array_key_first($this->auctions->standings($auction)) === $this->player->getId(),
            ],
            'opened' => $this->imports->today($this->player->getId()) !== null,
            'scrap' => MerchantService::getScrapOffer($this->player->planets->current()->getPlanetId())['offer_percentage'],
            'missions' => $this->missions->today(),
        ];
    }
}
