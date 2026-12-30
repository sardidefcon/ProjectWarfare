<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Facades\Date;
use OGame\Models\PlanetBooster;

/**
 * Items that raise the production of one resource at one base for some days.
 */
class BoosterService
{
    /**
     * Boosters by base and resource.
     *
     * @var array<int, array<string, array{quality: string, percent: int, from: int, until: int}>>
     */
    private array $boosters = [];

    public function __construct(private OfficerService $officers)
    {
    }

    /**
     * The booster that works at a base, at the moment that is being calculated.
     *
     * @return array{quality: string, percent: int, from: int, until: int}|null
     */
    public function active(int $planetId, string $resource): array|null
    {
        $booster = $this->boosters($planetId)[$resource] ?? null;
        $moment = $this->officers->moment();

        return $booster !== null && $booster['from'] <= $moment && $booster['until'] > $moment ? $booster : null;
    }

    /**
     * How much more the plants of a base produce, in percent.
     */
    public function percent(int $planetId, string $resource): int
    {
        return $this->active($planetId, $resource)['percent'] ?? 0;
    }

    /**
     * Moments between two others in which a booster ended.
     *
     * @return array<int, int>
     */
    public function endingsBetween(int $planetId, int $from, int $until): array
    {
        return array_values(array_filter(array_column($this->boosters($planetId), 'until'), fn (int $end): bool => $end > $from && $end < $until));
    }

    /**
     * Puts a booster to work. One of the same quality adds its days, and there is no room for another one.
     *
     * @throws Exception
     */
    public function start(PlanetService $planet, string $resource, string $quality): void
    {
        if ($planet->isMoon()) {
            throw new Exception(__('t_interface.staff.no_plants'));
        }

        // What the base produced until now does not depend on the booster.
        $planet->update();

        $planetId = $planet->getPlanetId();
        $current = $this->active($planetId, $resource);
        if ($current !== null && $current['quality'] !== $quality) {
            throw new Exception(__('t_interface.staff.booster_busy'));
        }

        $now = (int)Date::now()->timestamp;
        ['percent' => $percent, 'days' => $days] = config("staff.boosters.{$quality}");
        PlanetBooster::updateOrCreate(['planet_id' => $planetId, 'resource' => $resource], [
            'quality' => $quality,
            'percent' => $percent,
            'starts_at' => $current['from'] ?? $now,
            'ends_at' => ($current['until'] ?? $now) + $days * 86400,
        ]);
        unset($this->boosters[$planetId]);

        $planet->updateResourceProductionStats();
    }

    /**
     * @return array<string, array{quality: string, percent: int, from: int, until: int}>
     */
    private function boosters(int $planetId): array
    {
        return $this->boosters[$planetId] ??= PlanetBooster::where('planet_id', $planetId)->get()
            ->mapWithKeys(fn (PlanetBooster $booster): array => [$booster->resource => [
                'quality' => $booster->quality,
                'percent' => $booster->percent,
                'from' => $booster->starts_at,
                'until' => $booster->ends_at,
            ]])
            ->all();
    }
}
