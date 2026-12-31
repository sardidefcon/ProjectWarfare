<?php

namespace OGame\Services;

use Closure;
use Exception;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Enums\Officer;
use OGame\Models\User;
use OGame\Models\UserOfficer;

/**
 * Officers that players hire with Influence for a period of time.
 */
class OfficerService
{
    /**
     * Start and end of the contract of every officer, by player.
     *
     * @var array<int, array<string, array{from: int, until: int}>>
     */
    private array $contracts = [];

    /**
     * Point in time that is being calculated, or null for the present.
     */
    private int|null $moment = null;

    public function __construct(private DarkMatterService $influence)
    {
    }

    /**
     * Point in time that is being calculated.
     */
    public function moment(): int
    {
        return $this->moment ?? (int)Date::now()->timestamp;
    }

    /**
     * Whether an officer works for a player.
     */
    public function isActive(int $userId, Officer $officer): bool
    {
        $contract = $this->contracts($userId)[$officer->value] ?? null;
        $moment = $this->moment();

        return $contract !== null && $contract['from'] <= $moment && $contract['until'] > $moment;
    }

    /**
     * When the contract of an officer ends, or null if the officer does not work for the player.
     */
    public function activeUntil(int $userId, Officer $officer): int|null
    {
        return $this->isActive($userId, $officer) ? $this->contracts($userId)[$officer->value]['until'] : null;
    }

    /**
     * Moments between two others in which a contract ended, in order.
     *
     * @return array<int, int>
     */
    public function endingsBetween(int $userId, int $from, int $until): array
    {
        $endings = array_filter(array_column($this->contracts($userId), 'until'), fn (int $end): bool => $end > $from && $end < $until);
        sort($endings);

        return array_values(array_unique($endings));
    }

    /**
     * Calculates something with the officers that worked at another moment.
     */
    public function at(int $moment, Closure $calculation): void
    {
        $previous = $this->moment;
        $this->moment = $moment;

        try {
            $calculation();
        } finally {
            $this->moment = $previous;
        }
    }

    /**
     * Price of one officer, or of all of them together.
     */
    public function price(string $period, bool $everyone): int
    {
        ['price' => $price, 'discount' => $discount] = config("staff.periods.{$period}");

        return $everyone ? (int)round($price * count(Officer::cases()) * (100 - $discount) / 100) : $price;
    }

    /**
     * Hires one officer, or all of them if none is given. Whoever already works stays for longer.
     *
     * @throws Exception
     */
    public function hire(PlayerService $player, Officer|null $officer, string $period): void
    {
        $officers = $officer === null ? Officer::cases() : [$officer];
        $description = 'Hired ' . ($officer?->getName() ?? __('t_interface.staff.everyone.name')) . " for a {$period}";

        $this->employ($player, $officers, config("staff.periods.{$period}.days"), fn () => $this->pay($player->getUser(), $this->price($period, $officer === null), $description));
    }

    /**
     * Brings an officer who does not cost anything.
     */
    public function give(PlayerService $player, Officer $officer, int $days): void
    {
        $this->employ($player, [$officer], $days, fn () => User::whereKey($player->getId())->lockForUpdate()->first());
    }

    /**
     * @param array<int, Officer> $officers
     * @param Closure $payment Has to lock the player.
     * @throws Exception
     */
    private function employ(PlayerService $player, array $officers, int $days, Closure $payment): void
    {
        $user = $player->getUser();

        // What the bases produced until now does not depend on the new contract.
        $this->updateBases($player);

        try {
            DB::transaction(function () use ($user, $officers, $days, $payment): void {
                // The payment locks the player, so that two orders at once cannot shorten a contract.
                $payment();
                unset($this->contracts[$user->id]);

                $now = (int)Date::now()->timestamp;
                $seconds = $days * 86400;

                foreach ($officers as $hired) {
                    $current = $this->contracts($user->id)[$hired->value] ?? null;
                    $works = $current !== null && $current['until'] > $now;

                    UserOfficer::updateOrCreate(['user_id' => $user->id, 'officer' => $hired->value], [
                        'hired_from' => $works ? $current['from'] : $now,
                        'hired_until' => ($works ? $current['until'] : $now) + $seconds,
                    ]);
                }
            });
        } finally {
            unset($this->contracts[$user->id]);
        }

        $this->updateBases($player);
    }

    /**
     * @throws Exception
     */
    private function updateBases(PlayerService $player): void
    {
        foreach ($player->planets->all() as $planet) {
            $planet->update();
        }
    }

    /**
     * @throws Exception
     */
    private function pay(User $user, int $price, string $description): void
    {
        $balance = User::where('id', $user->id)->lockForUpdate()->value('dark_matter');
        if ($balance < $price) {
            throw new Exception(__('t_interface.staff.too_expensive'));
        }

        $this->influence->debit($user, $price, DarkMatterTransactionType::COMMANDING_STAFF->value, $description);
        $user->refresh();
    }

    /**
     * @return array<string, array{from: int, until: int}>
     */
    private function contracts(int $userId): array
    {
        return $this->contracts[$userId] ??= UserOfficer::where('user_id', $userId)->get()
            ->mapWithKeys(fn (UserOfficer $contract): array => [$contract->officer => ['from' => $contract->hired_from, 'until' => $contract->hired_until]])
            ->all();
    }
}
