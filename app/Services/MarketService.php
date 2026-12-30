<?php

namespace OGame\Services;

use Exception;
use OGame\Models\Resources;

/**
 * What the auction house and the importer have in common: they give items for resources.
 */
class MarketService
{
    /**
     * What resources count for as a payment.
     */
    public function value(Resources $resources): int
    {
        $values = config('market.values');

        return (int)floor(
            $resources->metal->get() * $values['metal']
            + $resources->crystal->get() * $values['crystal']
            + $resources->deuterium->get() * $values['deuterium']
        );
    }

    /**
     * Takes a payment from a base.
     *
     * @throws Exception
     */
    public function pay(PlanetService $planet, Resources $resources): void
    {
        if ($planet->getPlayer()?->isInVacationMode()) {
            throw new Exception(__('t_interface.ui.blocked.vacation'));
        }
        if (!$planet->hasResources($resources)) {
            throw new Exception(__('t_interface.market.not_enough'));
        }

        $planet->deductResources($resources);
    }

    /**
     * An item by chance. All kinds are equally likely.
     *
     * @param array<string, int> $odds Chance of each quality, in percent.
     * @return array{item: string, quality: string}
     */
    public function draw(array $odds): array
    {
        $number = random_int(1, array_sum($odds));
        $quality = (string)array_key_first($odds);
        foreach ($odds as $name => $chance) {
            $quality = $name;
            $number -= $chance;
            if ($number <= 0) {
                break;
            }
        }

        return ['item' => (string)array_rand(config('staff.items')), 'quality' => $quality];
    }
}
