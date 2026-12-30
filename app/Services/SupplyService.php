<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Facades\DB;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Models\Planet;
use OGame\Models\Resources;
use OGame\Models\User;

/**
 * Deliveries of resources that arrive at a base at once and cost Influence.
 */
class SupplyService
{
    private const array RESOURCES = ['metal', 'crystal', 'deuterium'];

    public function __construct(private DarkMatterService $influence, private MarketService $market)
    {
    }

    /**
     * What each delivery of a resource would bring to a base. The largest one fills what is free.
     *
     * @return array<int, array{size: int, amount: int, price: int}>
     */
    public function offers(PlanetService $planet, string $resource): array
    {
        [$stock, $storage] = match ($resource) {
            'metal' => [$planet->metal()->get(), $planet->metalStorage()->get()],
            'crystal' => [$planet->crystal()->get(), $planet->crystalStorage()->get()],
            default => [$planet->deuterium()->get(), $planet->deuteriumStorage()->get()],
        };
        $room = max(0, (int)floor($storage - $stock));

        return array_map(function (int $size) use ($storage, $room, $resource): array {
            $wanted = $size === 100 ? $room : (int)floor($storage * $size / 100);
            // There is only a delivery if all of it fits.
            $amount = $wanted <= $room ? min($wanted, config('staff.supplies.maximum')) : 0;
            $value = $this->market->value($this->resources($resource, $amount));

            return [
                'size' => $size,
                'amount' => $amount,
                'price' => max(config('staff.supplies.minimum'), (int)round($value / 1000 * config('staff.supplies.price'), -1)),
            ];
        }, config('staff.supplies.sizes'));
    }

    /**
     * Pays for a delivery, which arrives right away.
     *
     * @throws Exception
     */
    public function deliver(PlayerService $player, string $resource, int $size): void
    {
        if ($player->isInVacationMode()) {
            throw new Exception(__('t_interface.ui.blocked.vacation'));
        }

        $user = $player->getUser();
        $planet = $player->planets->current();

        DB::transaction(function () use ($user, $planet, $resource, $size): void {
            // The payment locks the player first, so that two orders at once do not overfill the storage.
            $balance = User::where('id', $user->id)->lockForUpdate()->value('dark_matter');
            $planet->reloadPlanet();
            $offer = array_column($this->offers($planet, $resource), null, 'size')[$size];

            if ($offer['amount'] < 1) {
                throw new Exception(__('t_interface.staff.no_room'));
            }
            if ($balance < $offer['price']) {
                throw new Exception(__('t_interface.staff.too_expensive'));
            }

            $this->influence->debit($user, $offer['price'], DarkMatterTransactionType::SHOP->value, "Delivery of {$offer['amount']} {$resource}");
            Planet::whereKey($planet->getPlanetId())->increment($resource, $offer['amount']);
        });

        $planet->reloadPlanet();
        $user->refresh();
    }

    private function resources(string $resource, int $amount): Resources
    {
        return new Resources(...array_map(fn (string $name): int => $name === $resource ? $amount : 0, self::RESOURCES));
    }
}
