<?php

namespace OGame\Services;

use Exception;

/**
 * Describes to the interface what the merchant trades and what the scrap dealer pays.
 */
class MerchantStateService
{
    /**
     * Resources in the order of the interface.
     */
    private const array RESOURCES = ['metal', 'crystal', 'deuterium'];

    public function __construct(private PlayerService $player, private InterfaceStateService $interface)
    {
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        return [
            ...$this->interface->frame(),
            'merchant' => [
                'cost' => MerchantService::DARK_MATTER_COST,
                'offers' => array_map($this->offer(...), self::RESOURCES),
                'scrap' => $this->scrap(),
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
