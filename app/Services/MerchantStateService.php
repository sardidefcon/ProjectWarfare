<?php

namespace OGame\Services;

use Exception;
use OGame\Models\User;

/**
 * Describes to the interface what the merchant trades and what the scrap dealer pays.
 */
class MerchantStateService
{
    /**
     * Resources in the order of the interface.
     */
    private const array RESOURCES = ['metal', 'crystal', 'deuterium'];

    public function __construct(private PlayerService $player, private InterfaceStateService $interface, private AuctionService $auctions, private ImportService $imports, private ItemService $items, private MarketStateService $market)
    {
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        // The end of an auction can bring resources back, so it comes before the frame.
        $auction = $this->auction();

        return [
            ...$this->interface->frame(),
            'market' => $this->market->summary(),
            'merchant' => [
                'cost' => MerchantService::DARK_MATTER_COST,
                'offers' => array_map($this->offer(...), self::RESOURCES),
                'scrap' => $this->scrap(),
                'values' => array_values(config('market.values')),
                'auction' => $auction,
                'imports' => $this->imports(),
            ],
        ];
    }

    /**
     * What a merchant gives for one unit of a resource: the exact amounts if it is here, or the worst and the best ones.
     *
     * @return array<string, mixed>
     */
    private function offer(string $resource): array
    {
        $merchant = cache()->get('active_merchant_' . $this->player->getId());
        $isHere = ($merchant['type'] ?? null) === $resource;
        $paid = MerchantService::getBaseRate($resource);

        return [
            'resource' => $resource,
            'here' => $isHere,
            'rates' => array_map(fn (string $other): array|null => match (true) {
                $other === $resource => null,
                $isHere => array_fill(0, 2, $merchant['trade_rates']['receive'][$other]['rate'] / $paid),
                default => [MerchantService::RATES[$other]['min'] / $paid, MerchantService::RATES[$other]['max'] / $paid],
            }, self::RESOURCES),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function auction(): array
    {
        $auction = $this->auctions->current();
        $last = $this->auctions->last();
        $standings = $this->auctions->standings($auction);
        $leader = array_key_first($standings);

        return [
            'id' => $auction->id,
            ...$this->item($auction->item, $auction->quality),
            'endsAt' => $auction->ends_at,
            'leader' => $leader === null ? null : User::whereKey($leader)->value('username'),
            'leading' => $leader === $this->player->getId(),
            'highest' => $leader === null ? 0 : $standings[$leader],
            'bidders' => count($standings),
            'mine' => $standings[$this->player->getId()] ?? 0,
            'next' => $this->auctions->nextTotal($auction, $standings),
            'step' => config('market.auction.step'),
            'overtime' => config('market.auction.overtime'),
            'refund' => config('market.auction.refund'),
            'last' => $last === null ? null : [...$this->item($last->item, $last->quality), 'winner' => $last->winner?->username],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function imports(): array
    {
        $opened = $this->imports->today($this->player->getId());

        return [
            'price' => $this->imports->price($this->player),
            'opened' => $opened === null ? null : $this->item($opened->item, $opened->quality),
            'nextAt' => $this->imports->next(),
            'odds' => config('market.imports.odds'),
            'items' => array_map(fn (int|string $item): array => ['key' => $item, 'name' => __("t_resources.{$item}.title")], array_keys(config('staff.items'))),
        ];
    }

    /**
     * @return array{item: string, quality: string, name: string, use: string, price: int, minutes?: int, percent?: int, days?: int}
     */
    private function item(string $item, string $quality): array
    {
        return [
            'item' => $item,
            'quality' => $quality,
            'name' => __("t_resources.{$item}.title"),
            'use' => __("t_interface.staff.items.{$item}"),
            ...$this->items->figures($item, $quality),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function scrap(): array
    {
        $planet = $this->player->planets->current();
        $offer = MerchantService::getScrapOffer($planet->getPlanetId());

        $units = [];
        foreach (['warships', 'support', 'defenses'] as $group) {
            foreach (InterfaceStateService::GROUPS[$group] as $machineName) {
                $object = ObjectService::getUnitObjectByMachineName($machineName);
                $price = $object->price->resources;
                $units[] = [
                    'object' => $machineName,
                    'id' => $object->id,
                    'name' => $object->title,
                    'group' => $group,
                    'amount' => $planet->getObjectAmount($machineName),
                    'price' => [$price->metal->get(), $price->crystal->get(), $price->deuterium->get()],
                ];
            }
        }

        return [
            'percentage' => $offer['offer_percentage'],
            'start' => MerchantService::SCRAP_START_PERCENTAGE,
            'max' => MerchantService::SCRAP_MAX_PERCENTAGE,
            'bargainCost' => MerchantService::getBargainCost($offer['bargain_count']),
            'units' => $units,
        ];
    }
}
