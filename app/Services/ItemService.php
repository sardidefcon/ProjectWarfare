<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Models\BuildingQueue;
use OGame\Models\ResearchQueue;
use OGame\Models\UnitQueue;
use OGame\Models\User;
use OGame\Models\UserItem;

/**
 * Items of the shop, which shorten what is in progress or raise the production of a base.
 */
class ItemService
{
    public function __construct(private DarkMatterService $influence, private BoosterService $boosters)
    {
    }

    /**
     * Items that a player owns, by item and quality.
     *
     * @return array<string, array<string, int>>
     */
    public function owned(int $userId): array
    {
        $owned = [];
        foreach (UserItem::where('user_id', $userId)->where('amount', '>', 0)->get() as $item) {
            $owned[$item->item][$item->quality] = $item->amount;
        }

        return $owned;
    }

    /**
     * What an item does and costs.
     *
     * @return array{price: int, minutes?: int, percent?: int, days?: int}
     */
    public function figures(string $item, string $quality): array
    {
        return config(($this->isBooster($item) ? 'staff.boosters.' : 'staff.qualities.') . $quality);
    }

    public function isBooster(string $item): bool
    {
        return str_ends_with($item, '_booster');
    }

    /**
     * Puts an item in the inventory of a player.
     */
    public function give(int $userId, string $item, string $quality): void
    {
        UserItem::firstOrCreate(['user_id' => $userId, 'item' => $item, 'quality' => $quality], ['amount' => 0])->increment('amount');
    }

    /**
     * Name of an item with its quality.
     */
    public function name(string $item, string $quality): string
    {
        return __("t_resources.{$item}.title") . ', ' . __("t_interface.ui.qualities.{$quality}");
    }

    /**
     * Pays for an item and puts it in the inventory.
     *
     * @throws Exception
     */
    public function buy(User $user, string $item, string $quality): void
    {
        $price = $this->figures($item, $quality)['price'];

        DB::transaction(function () use ($user, $item, $quality, $price): void {
            if (User::where('id', $user->id)->lockForUpdate()->value('dark_matter') < $price) {
                throw new Exception(__('t_interface.staff.too_expensive'));
            }

            $this->influence->debit($user, $price, DarkMatterTransactionType::SHOP->value, 'Bought ' . __("t_resources.{$item}.title") . " ({$quality})");
            $this->give($user->id, $item, $quality);
        });

        $user->refresh();
    }

    /**
     * Spends an item on the current base, or on the research of the player.
     *
     * @throws Exception
     */
    public function spend(PlayerService $player, string $item, string $quality): void
    {
        if ($player->isInVacationMode()) {
            throw new Exception(__('t_interface.ui.blocked.vacation'));
        }

        DB::transaction(function () use ($player, $item, $quality): void {
            $stock = UserItem::where(['user_id' => $player->getId(), 'item' => $item, 'quality' => $quality])->lockForUpdate()->first();
            if ($stock === null || $stock->amount < 1) {
                throw new Exception(__('t_interface.staff.no_item'));
            }

            if ($this->isBooster($item)) {
                $this->boosters->start($player->planets->current(), config("staff.items.{$item}"), $quality);
                $stock->decrement('amount');

                return;
            }

            $seconds = config("staff.qualities.{$quality}.minutes") * 60;
            $planetId = $player->planets->current()->getPlanetId();
            $isShortened = match (config("staff.items.{$item}")) {
                'building' => $this->shortenBuilding($planetId, $seconds),
                'unit' => $this->shortenUnits($planetId, $seconds),
                default => $this->shortenResearch($player->planets->allIds(), $seconds),
            };
            if (!$isShortened) {
                throw new Exception(__('t_interface.staff.nothing_to_shorten'));
            }

            $stock->decrement('amount');
        });
    }

    private function shortenBuilding(int $planetId, int $seconds): bool
    {
        $order = BuildingQueue::where(['planet_id' => $planetId, 'building' => 1, 'processed' => 0, 'canceled' => 0])->lockForUpdate()->first();

        return $order !== null && $this->shorten($order, $seconds);
    }

    /**
     * @param array<int, int> $planetIds
     */
    private function shortenResearch(array $planetIds, int $seconds): bool
    {
        $order = ResearchQueue::whereIn('planet_id', $planetIds)->where(['building' => 1, 'processed' => 0, 'canceled' => 0])->lockForUpdate()->first();

        return $order !== null && $this->shorten($order, $seconds);
    }

    private function shorten(BuildingQueue|ResearchQueue $order, int $seconds): bool
    {
        $now = (int)Date::now()->timestamp;
        if ($order->time_end <= $now) {
            return false;
        }

        $order->time_end = max($now, $order->time_end - $seconds);
        $order->time_start = min($order->time_start, $order->time_end);
        $order->save();

        return true;
    }

    /**
     * The orders of the arsenal follow one another, so all of them move forward together. What was
     * being built advances as if the time had passed.
     */
    private function shortenUnits(int $planetId, int $seconds): bool
    {
        $orders = UnitQueue::where(['planet_id' => $planetId, 'processed' => 0])->lockForUpdate()->get();
        $left = (int)$orders->max('time_end') - (int)Date::now()->timestamp;
        if ($left <= 0) {
            return false;
        }

        $seconds = min($seconds, $left);
        foreach ($orders as $order) {
            $order->time_start -= $seconds;
            $order->time_end -= $seconds;
            if ($order->time_progress > 0) {
                $order->time_progress -= $seconds;
            }
            $order->save();
        }

        return true;
    }
}
