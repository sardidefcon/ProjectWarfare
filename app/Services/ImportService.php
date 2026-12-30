<?php

namespace OGame\Services;

use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Models\Resources;
use OGame\Models\UserImport;

/**
 * The importer brings a container with an unknown item to every player each day.
 */
class ImportService
{
    public function __construct(private ItemService $items, private MarketService $market)
    {
    }

    /**
     * What today's container costs. Those who produce more pay more.
     */
    public function price(PlayerService $player): int
    {
        $perHour = 0;
        foreach ($player->planets->allPlanets() as $planet) {
            $perHour += $this->market->value(new Resources(
                max(0, $planet->getMetalProductionPerHour()),
                max(0, $planet->getCrystalProductionPerHour()),
                max(0, $planet->getDeuteriumProductionPerHour()),
            ));
        }

        return max(config('market.imports.minimum'), (int)round($perHour * config('market.imports.hours'), -2));
    }

    /**
     * The container that the player has already opened today, if any.
     */
    public function today(int $userId): UserImport|null
    {
        return UserImport::where('user_id', $userId)->where('day', Date::now()->toDateString())->first();
    }

    /**
     * When the next container arrives.
     */
    public function next(): int
    {
        return (int)Date::now()->addDay()->startOfDay()->timestamp;
    }

    /**
     * Pays for today's container and opens it.
     *
     * @throws Exception
     */
    public function open(PlayerService $player, Resources $resources): UserImport
    {
        if ($this->market->value($resources) < $this->price($player)) {
            throw new Exception(__('t_interface.market.price_changed'));
        }

        try {
            return DB::transaction(function () use ($player, $resources): UserImport {
                // A second order on the same day fails here, before anything is paid.
                $import = UserImport::create([
                    'user_id' => $player->getId(),
                    'day' => Date::now()->toDateString(),
                    ...$this->market->draw(config('market.imports.odds')),
                ]);
                $this->market->pay($player->planets->current(), $resources);
                $this->items->give($player->getId(), $import->item, $import->quality);

                return $import;
            });
        } catch (UniqueConstraintViolationException) {
            throw new Exception(__('t_interface.market.already_opened'));
        }
    }
}
