<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Models\PlayerSeason;
use OGame\Models\SeasonClaim;
use OGame\Models\User;

/**
 * The season pass: when each season runs, how far each player is, who has bought the pass and which
 * rewards are collected. What a player has reached is never lost, also after the season.
 */
class SeasonService
{
    public const string FREE = 'free';
    public const string PASS = 'pass';

    private const string START = 'season_start';

    public function __construct(private SettingsService $settings, private DarkMatterService $influence, private ItemService $items, private CosmeticService $cosmetics)
    {
    }

    /* ---------- calendar ---------- */

    /**
     * The season that runs at a moment, if any.
     */
    public function at(int $moment): int|null
    {
        $season = intdiv($moment - $this->firstStart(), $this->length()) + 1;

        return $moment >= $this->firstStart() && config("season.seasons.{$season}") !== null ? $season : null;
    }

    public function current(): int|null
    {
        return $this->at((int)Date::now()->timestamp);
    }

    /**
     * The season to show: the current one or the last one that there was.
     */
    public function shown(): int
    {
        $current = $this->current();
        if ($current !== null) {
            return $current;
        }

        // Seasons are numbered from 1.
        return Date::now()->timestamp < $this->firstStart() ? 1 : count(config('season.seasons'));
    }

    public function startOf(int $season): int
    {
        return $this->firstStart() + ($season - 1) * $this->length();
    }

    public function endOf(int $season): int
    {
        return $this->startOf($season) + $this->length();
    }

    private function length(): int
    {
        return $this->settings->seasonDays() * 86400;
    }

    /**
     * Without a date, the first season begins with the week in which it is needed for the first time.
     */
    private function firstStart(): int
    {
        if (config('season.starts_at')) {
            return (int)Date::parse(config('season.starts_at'))->startOfDay()->timestamp;
        }

        $start = (int)$this->settings->get(self::START, 0);
        if ($start === 0) {
            $start = (int)Date::now()->startOfWeek()->timestamp;
            $this->settings->set(self::START, $start);
        }

        return $start;
    }

    /**
     * Whether it is already decided when the first season begins.
     */
    public function hasStart(): bool
    {
        return config('season.starts_at') || (int)$this->settings->get(self::START, 0) > 0;
    }

    /**
     * Begins the first season on a day, unless the configuration has a date.
     */
    public function startOn(Carbon $day): void
    {
        $this->settings->set(self::START, (int)$day->copy()->startOfDay()->timestamp);
    }

    /* ---------- progress ---------- */

    public function progress(int $userId, int $season): PlayerSeason
    {
        return PlayerSeason::firstOrNew(['user_id' => $userId, 'season' => $season], ['merits' => 0]);
    }

    /**
     * Adds merits to the season that was running when they were won.
     */
    public function addMerits(int $userId, int $merits, int $moment): void
    {
        $season = $this->at($moment);
        if ($season === null || $merits <= 0) {
            return;
        }

        PlayerSeason::firstOrCreate(['user_id' => $userId, 'season' => $season], ['merits' => 0])->increment('merits', $merits);
    }

    /**
     * Levels of a season.
     */
    public function levels(int $season): int
    {
        $rewards = config("season.seasons.{$season}");

        return max((int)array_key_last($rewards[self::FREE]), (int)array_key_last($rewards[self::PASS]));
    }

    public function meritsPerLevel(): int
    {
        return $this->settings->seasonMeritsPerLevel();
    }

    public function level(PlayerSeason $progress): int
    {
        return min($this->levels($progress->season), intdiv($progress->merits, $this->meritsPerLevel()));
    }

    /* ---------- pass ---------- */

    /**
     * Buys the pass of the current season. The rewards of the levels already reached come with it.
     *
     * @throws Exception
     */
    public function buy(User $user): void
    {
        $season = $this->current();
        if ($season === null) {
            throw new Exception(__('t_interface.season.over'));
        }

        DB::transaction(function () use ($user, $season): void {
            // Orders of the same player go one after another.
            $owned = User::whereKey($user->id)->lockForUpdate()->value('dark_matter');
            $progress = PlayerSeason::firstOrCreate(['user_id' => $user->id, 'season' => $season], ['merits' => 0]);
            if ($progress->pass_at !== null) {
                throw new Exception(__('t_interface.season.already_bought'));
            }
            if ($owned < config('season.price')) {
                throw new Exception(__('t_interface.staff.too_expensive'));
            }

            $this->influence->debit($user, config('season.price'), DarkMatterTransactionType::SEASON->value, "Pass of season {$season}");
            $progress->update(['pass_at' => (int)Date::now()->timestamp]);
        });

        $user->refresh();
    }

    /* ---------- rewards ---------- */

    /**
     * What a level gives.
     *
     * @return array<string, mixed>|null
     */
    public function reward(int $season, string $track, int $level): array|null
    {
        return config("season.seasons.{$season}.{$track}.{$level}");
    }

    /**
     * Rewards that a player has already collected, as track and level.
     *
     * @return array<int, string>
     */
    public function claimed(int $userId, int $season): array
    {
        return SeasonClaim::where(['user_id' => $userId, 'season' => $season])->get()->map(fn (SeasonClaim $claim): string => "{$claim->track}:{$claim->level}")->all();
    }

    /**
     * Rewards that a player can collect now, in order.
     *
     * @return array<int, array{season: int, track: string, level: int}>
     */
    public function waiting(int $userId): array
    {
        $waiting = [];
        foreach (PlayerSeason::where('user_id', $userId)->orderBy('season')->get() as $progress) {
            if (config("season.seasons.{$progress->season}") === null) {
                continue;
            }

            $claimed = $this->claimed($userId, $progress->season);
            for ($level = 1; $level <= $this->level($progress); $level++) {
                foreach ($progress->pass_at === null ? [self::FREE] : [self::FREE, self::PASS] as $track) {
                    if ($this->reward($progress->season, $track, $level) !== null && !in_array("{$track}:{$level}", $claimed, true)) {
                        $waiting[] = ['season' => $progress->season, 'track' => $track, 'level' => $level];
                    }
                }
            }
        }

        return $waiting;
    }

    /**
     * Gives the player the reward of a level. Only once.
     *
     * @throws Exception
     */
    public function claim(PlayerService $player, int $season, string $track, int $level): void
    {
        if ($player->isInVacationMode()) {
            throw new Exception(__('t_interface.ui.blocked.vacation'));
        }

        $userId = $player->getId();
        $reward = $this->reward($season, $track, $level);
        $progress = $this->progress($userId, $season);
        if ($reward === null || $this->level($progress) < $level || ($track === self::PASS && $progress->pass_at === null)) {
            throw new Exception(__('t_interface.season.not_available'));
        }

        DB::transaction(function () use ($userId, $season, $track, $level, $reward): void {
            // Two taps at once cannot collect it twice.
            $isNew = SeasonClaim::insertOrIgnore(['user_id' => $userId, 'season' => $season, 'level' => $level, 'track' => $track, 'created_at' => now(), 'updated_at' => now()]) === 1;
            if (!$isNew) {
                throw new Exception(__('t_interface.season.not_available'));
            }

            $this->give($userId, $season, $reward);
        });
        $player->getUser()->refresh();
    }

    /**
     * @param array<string, mixed> $reward
     */
    private function give(int $userId, int $season, array $reward): void
    {
        foreach ($reward as $kind => $what) {
            match ($kind) {
                'influence' => $this->influence->credit(User::findOrFail($userId), $what, DarkMatterTransactionType::SEASON->value, "Reward of season {$season}"),
                'item' => $this->items->give($userId, ...$what),
                default => $this->cosmetics->give($userId, $kind, $what),
            };
        }
    }
}
