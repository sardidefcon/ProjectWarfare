<?php

namespace OGame\Services;

use Illuminate\Support\Collection;
use OGame\Models\PlayerMission;

/**
 * Describes the missions of the day and of the week to the interface.
 */
class MissionStateService
{
    public function __construct(private PlayerService $player, private MissionService $missions, private SettingsService $settings)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function page(): array
    {
        $open = $this->missions->open($this->player->getId())->get();
        $canChange = $this->missions->canChange($open);
        // Rewards that are waiting stay on the list after their day or week.
        $open = $open->concat($this->missions->unclaimed($this->player->getId())->get())->unique('id');

        return [
            'paused' => $this->player->isInVacationMode(),
            'canChange' => $canChange,
            'day' => $this->period('day', $open),
            'week' => $this->period('week', $open),
        ];
    }

    /**
     * How many missions of today are done, for the bar of the market.
     *
     * @return array{done: int, total: int}
     */
    public function today(): array
    {
        $today = $this->current('day', $this->missions->open($this->player->getId())->get());

        return ['done' => $today->whereNotNull('done_at')->count(), 'total' => $today->count()];
    }

    /**
     * Rewards that are waiting, for all screens.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ready(): array
    {
        if ($this->player->isInVacationMode()) {
            return [];
        }

        return $this->missions->unclaimed($this->player->getId())->get()->map(fn (PlayerMission $mission): array => [
            'id' => $mission->id,
            'kind' => $mission->kind,
            'name' => $this->name($mission),
            'merits' => $mission->merits,
            'influence' => $mission->influence,
        ])->all();
    }

    /**
     * @param 'day'|'week' $period
     * @param Collection<int, PlayerMission> $open
     * @return array<string, mixed>
     */
    private function period(string $period, Collection $open): array
    {
        $current = $this->current($period, $open);
        // Those from before with something left to do or to collect, the ones that end sooner first.
        $waiting = $open->where('period', $period)->whereNull('claimed_at')->sortBy('starts_at')->reject(fn (PlayerMission $mission): bool => $current->contains($mission));
        $isChosen = $current->where('slot', '>', 0);

        return [
            'missions' => $current->concat($waiting)->map($this->mission(...))->values()->all(),
            'done' => $isChosen->whereNotNull('done_at')->count(),
            'rewarded' => config("missions.{$period}.rewarded"),
            // The player cannot do enough of the others yet.
            'locked' => config("missions.{$period}.missions") - $isChosen->count(),
            'next' => $this->missions->startOf($period) + ($period === 'day' ? 1 : 7) * 86400,
        ];
    }

    /**
     * @param 'day'|'week' $period
     * @param Collection<int, PlayerMission> $open
     * @return Collection<int, PlayerMission>
     */
    private function current(string $period, Collection $open): Collection
    {
        return $open->where('period', $period)->where('starts_at', $this->missions->startOf($period));
    }

    /**
     * @return array<string, mixed>
     */
    private function mission(PlayerMission $mission): array
    {
        return [
            'id' => $mission->id,
            'period' => $mission->period,
            'kind' => $mission->kind,
            'name' => $this->name($mission),
            'use' => __("t_interface.missions.uses.{$mission->kind}"),
            'progress' => $mission->progress,
            'goal' => $mission->goal,
            'merits' => $mission->merits,
            'influence' => $mission->influence,
            'done' => $mission->done_at !== null,
            'ready' => $mission->done_at !== null && $mission->claimed_at === null,
            'waiting' => $mission->starts_at < $this->missions->startOf($mission->period),
            'end' => $mission->expires_at,
            'url' => $this->url($mission->kind),
        ];
    }

    private function name(PlayerMission $mission): string
    {
        return __("t_interface.missions.names.{$mission->period}.{$mission->kind}", ['goal' => $mission->goal]);
    }

    /**
     * Where the mission can be done.
     */
    private function url(string $kind): string|null
    {
        return match ($kind) {
            'upgrade' => route('resources.index'),
            'research' => route('research.index'),
            'ships', 'ship_cost' => route('shipyard.index'),
            'defenses', 'defense_cost' => route('defense.index'),
            'spy', 'recycle', 'win' => route('galaxy.index'),
            'expedition' => $this->expeditionUrl(),
            'transport', 'transport_amount', 'deploy' => route('fleet.index'),
            'bid' => route('merchant.auction'),
            default => null,
        };
    }

    /**
     * The fleet screen, with the expedition of this region already chosen.
     */
    private function expeditionUrl(): string
    {
        $coordinates = $this->player->planets->current()->getPlanetCoordinates();

        return route('fleet.index', ['galaxy' => $coordinates->galaxy, 'system' => $coordinates->system, 'position' => $this->settings->expeditionPosition(), 'mission' => 15]);
    }
}
