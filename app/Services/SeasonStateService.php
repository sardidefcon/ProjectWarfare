<?php

namespace OGame\Services;

/**
 * Describes the season pass to the interface.
 */
class SeasonStateService
{
    public function __construct(private PlayerService $player, private SeasonService $seasons, private CosmeticService $cosmetics)
    {
    }

    /**
     * How far the player is, for all screens.
     *
     * @return array{level: int, levels: int, waiting: int}
     */
    public function summary(): array
    {
        $season = $this->seasons->shown();

        return [
            'level' => $this->seasons->level($this->seasons->progress($this->player->getId(), $season)),
            'levels' => $this->seasons->levels($season),
            'waiting' => $this->player->isInVacationMode() ? 0 : count($this->seasons->waiting($this->player->getId())),
        ];
    }

    /**
     * All that the player can show to the others, by kind: what they have, and what they can still win
     * this season with the level that gives it.
     *
     * @return array<string, array<int, array{name: string, level: int|null, track: string|null}>>
     */
    public function wardrobe(): array
    {
        $wardrobe = array_map(
            fn (array $names): array => array_map(fn (string $name): array => ['name' => $name, 'level' => null, 'track' => null], $names),
            $this->cosmetics->owned($this->player->getId()),
        );

        foreach (config("season.seasons.{$this->seasons->shown()}") as $track => $levels) {
            foreach ($levels as $level => $reward) {
                $kind = (string)array_key_first($reward);
                if (isset($wardrobe[$kind]) && !in_array($reward[$kind], array_column($wardrobe[$kind], 'name'), true)) {
                    $wardrobe[$kind][] = ['name' => $reward[$kind], 'level' => $level, 'track' => $track];
                }
            }
        }

        // First what they have and then what comes next.
        return array_map(function (array $things): array {
            usort($things, fn (array $one, array $other): int => $one['level'] <=> $other['level']);

            return $things;
        }, $wardrobe);
    }

    /**
     * The whole pass, for its own screen.
     *
     * @return array<string, mixed>
     */
    public function page(): array
    {
        $userId = $this->player->getId();
        $season = $this->seasons->shown();
        $progress = $this->seasons->progress($userId, $season);
        $level = $this->seasons->level($progress);
        $claimed = $this->seasons->claimed($userId, $season);
        $isLast = $level === $this->seasons->levels($season);

        $rows = [];
        for ($number = 1; $number <= $this->seasons->levels($season); $number++) {
            $row = ['level' => $number];
            foreach ([SeasonService::FREE, SeasonService::PASS] as $track) {
                $reward = $this->reward($season, $track, $number);
                $row[$track] = $reward === null ? null : [
                    ...$reward,
                    'state' => match (true) {
                        in_array("{$track}:{$number}", $claimed, true) => 'claimed',
                        $number > $level => 'ahead',
                        $track === SeasonService::PASS && $progress->pass_at === null => 'needs_pass',
                        default => 'waiting',
                    },
                ];
            }
            $rows[] = $row;
        }

        return [
            'number' => $season,
            'name' => __("t_interface.season.names.{$season}"),
            'running' => $this->seasons->current() !== null,
            'starts' => $this->seasons->startOf($season),
            'ends' => $this->seasons->endOf($season),
            'level' => $level,
            'levels' => $rows,
            'merits' => $progress->merits,
            'into' => $isLast ? config('season.merits_per_level') : $progress->merits % config('season.merits_per_level'),
            'perLevel' => config('season.merits_per_level'),
            'price' => config('season.price'),
            'bought' => $progress->pass_at !== null,
            'paused' => $this->player->isInVacationMode(),
            // From other seasons, as nothing is lost.
            'before' => array_values(array_map(
                fn (array $one): array => [...$this->reward($one['season'], $one['track'], $one['level']) ?? [], 'level' => $one['level'], 'state' => 'waiting'],
                array_filter($this->seasons->waiting($userId), fn (array $one): bool => $one['season'] !== $season),
            )),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function reward(int $season, string $track, int $level): array|null
    {
        $reward = $this->seasons->reward($season, $track, $level);
        if ($reward === null) {
            return null;
        }

        $kind = (string)array_key_first($reward);
        $what = $reward[$kind];

        return [
            'key' => "{$season}-{$track}-{$level}",
            'kind' => $kind,
            // An item is its picture, Influence its amount and the others their name.
            'what' => $kind === 'item' ? implode('-', $what) : $what,
            'name' => match ($kind) {
                'influence' => __('t_interface.ui.influence'),
                'item' => __("t_resources.{$what[0]}.title") . ' (' . __("t_interface.ui.qualities.{$what[1]}") . ')',
                'avatar' => __("t_commander.ui.avatars.{$what}"),
                default => __("t_interface.ui.looks.{$kind}.{$what}"),
            },
            'use' => $kind === 'item' ? __("t_interface.staff.items.{$what[0]}") : __("t_interface.season.uses.{$kind}"),
        ];
    }
}
