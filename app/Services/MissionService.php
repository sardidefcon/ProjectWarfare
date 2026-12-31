<?php

namespace OGame\Services;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\DarkMatterTransactionType;
use OGame\GameObjects\Models\UnitObject;
use OGame\Models\PlayerMission;
use OGame\Models\User;

/**
 * Missions of the day and of the week: which ones each player gets, what counts for them and what
 * they give. Rewards wait until the player collects them, also after their day or week, and merits
 * go to the season pass.
 */
class MissionService
{
    private const string LOGIN = 'login';

    /**
     * Ships that stay at their base for good.
     */
    private const array FIXED = ['solar_satellite', 'crawler'];

    public function __construct(private DarkMatterService $influence, private StoryService $story, private SeasonService $seasons)
    {
    }

    /**
     * Welcomes a player: hands out the missions that are missing and counts the visit of today.
     */
    public function greet(PlayerService $player): void
    {
        if ($player->isInVacationMode()) {
            return;
        }

        $open = $this->assign($player);
        $today = $this->startOf('day');
        if ($open->contains(fn (PlayerMission $mission): bool => $mission->kind === self::LOGIN && $mission->starts_at === $today)) {
            return;
        }

        PlayerMission::insertOrIgnore([
            ...$this->row($player->getId(), 'day', 0, $today),
            'kind' => self::LOGIN,
            'goal' => 1,
            'progress' => 1,
            'merits' => config('missions.login'),
            'influence' => 0,
            'expires_at' => $today + 86400,
            'done_at' => (int)Date::now()->timestamp,
        ]);
    }

    /**
     * Counts something that a player has done. Each action counts once for the day and once for the
     * week, first for the missions that end sooner. What is left over goes to the next one.
     *
     * @param array<string, int> $actions Amounts by kind of mission.
     * @param int|null $moment When it happened, if it was not now.
     */
    public function record(PlayerService $player, array $actions, int|null $moment = null): void
    {
        $actions = array_filter($actions, fn (int $amount): bool => $amount > 0);
        // Neither the pirates nor the players run by the game have missions.
        if ($actions === [] || $player instanceof NPCPlayerService || $player->getUser()->isSimulated() || $player->isInVacationMode()) {
            return;
        }

        $this->story->record($player, $actions);

        $moment ??= (int)Date::now()->timestamp;
        $this->assign($player);

        DB::transaction(function () use ($player, $actions, $moment): void {
            $missions = PlayerMission::where('user_id', $player->getId())
                ->where('starts_at', '<=', $moment)
                ->where('expires_at', '>', $moment)
                ->orderBy('starts_at')
                ->orderBy('slot')
                ->lockForUpdate()
                ->get();

            foreach ($missions->groupBy('period') as $period => $group) {
                $left = $actions;
                foreach ($group as $mission) {
                    $amount = min($left[$mission->kind] ?? 0, $mission->goal - $mission->progress);
                    if ($amount <= 0 || $this->isOver((string)$period, $mission->starts_at, $group)) {
                        continue;
                    }

                    $left[$mission->kind] -= $amount;
                    $mission->progress += $amount;
                    if ($mission->progress >= $mission->goal) {
                        $mission->done_at = $moment;
                    }
                    $mission->save();
                }
            }
        });
    }

    /**
     * Counts an order of ships or defenses.
     */
    public function recordUnits(PlayerService $player, UnitObject $unit, int $amount, int $cost): void
    {
        if (in_array($unit->machine_name, self::FIXED)) {
            return;
        }

        $isDefense = in_array($unit->machine_name, array_column(ObjectService::getDefenseObjects(), 'machine_name'));
        $this->record($player, $isDefense
            ? ['defenses' => $amount, 'defense_cost' => $cost]
            : ['ships' => $amount, 'ship_cost' => $cost]);
    }

    /**
     * Changes a mission of the day for another one. Only once a day.
     *
     * @throws Exception
     */
    public function change(PlayerService $player, int $missionId): PlayerMission
    {
        return DB::transaction(function () use ($player, $missionId): PlayerMission {
            $missions = $this->open($player->getId())->lockForUpdate()->get();
            $mission = $missions->firstWhere('id', $missionId);

            if ($mission === null || $mission->period !== 'day' || $mission->done_at !== null) {
                throw new Exception(__('t_interface.missions.not_open'));
            }
            if (!$this->canChange($missions)) {
                throw new Exception(__('t_interface.missions.already_changed'));
            }

            $kind = $this->draw($player, 'day', $mission->starts_at, $missions, 1)[0] ?? null;
            if ($kind === null) {
                throw new Exception(__('t_interface.missions.no_other'));
            }

            $mission->update(['kind' => $kind, 'goal' => $this->goal($player, 'day', $kind), 'progress' => 0, 'changed_at' => (int)Date::now()->timestamp]);

            return $mission;
        });
    }

    /**
     * Gives the player the reward of a mission that is done. Only once.
     *
     * @throws Exception
     */
    public function claim(PlayerService $player, int $missionId): void
    {
        if ($player->isInVacationMode()) {
            throw new Exception(__('t_interface.ui.blocked.vacation'));
        }

        DB::transaction(function () use ($player, $missionId): void {
            // Two taps at once cannot collect it twice.
            $isNew = $this->unclaimed($player->getId())->whereKey($missionId)->update(['claimed_at' => (int)Date::now()->timestamp]) === 1;
            if (!$isNew) {
                throw new Exception(__('t_interface.missions.not_available'));
            }

            $this->reward($player, PlayerMission::findOrFail($missionId));
        });
        $player->getUser()->refresh();
    }

    /**
     * Missions that a player has done and whose reward is waiting, however long ago it was.
     *
     * @return Builder<PlayerMission>
     */
    public function unclaimed(int $userId): Builder
    {
        return PlayerMission::where('user_id', $userId)->whereNotNull('done_at')->whereNull('claimed_at')->orderBy('starts_at')->orderBy('slot');
    }

    /**
     * Whether the player has not changed any mission today yet.
     *
     * @param Collection<int, PlayerMission> $missions
     */
    public function canChange(Collection $missions): bool
    {
        return $missions->max('changed_at') < $this->startOf('day');
    }

    /**
     * Missions of a player that have not ended yet.
     *
     * @return Builder<PlayerMission>
     */
    public function open(int $userId): Builder
    {
        return PlayerMission::where('user_id', $userId)->where('expires_at', '>', Date::now()->timestamp)->orderBy('starts_at')->orderBy('slot');
    }

    /**
     * When the current day or week began. Weeks begin on Monday.
     *
     * @param 'day'|'week' $period
     */
    public function startOf(string $period): int
    {
        return (int)($period === 'day' ? Date::now()->startOfDay() : Date::now()->startOfWeek())->timestamp;
    }

    /**
     * What all the bases of a player produce in one day.
     */
    public function dailyProduction(PlayerService $player): int
    {
        $perHour = 0;
        foreach ($player->planets->allPlanets() as $planet) {
            $perHour += max(0, $planet->getMetalProductionPerHour()) + max(0, $planet->getCrystalProductionPerHour()) + max(0, $planet->getDeuteriumProductionPerHour());
        }

        return max(config('missions.minimum_production'), (int)round($perHour * 24, -3));
    }

    /**
     * Hands out the missions that are missing, also those of the last days. A player who cannot do
     * enough of them yet gets the others later.
     *
     * @return Collection<int, PlayerMission> The missions that have not ended.
     */
    private function assign(PlayerService $player): Collection
    {
        $userId = $player->getId();
        $missions = $this->open($userId)->get();
        $joined = (int)($player->getUser()->created_at?->startOfDay()->timestamp ?? 0);

        $starts = [['week', $this->startOf('week')]];
        for ($day = (int)config('missions.day.days') - 1; $day >= 0; $day--) {
            $starts[] = ['day', $this->startOf('day') - $day * 86400];
        }

        $rows = [];
        foreach ($starts as [$period, $start]) {
            if ($period === 'day' && $start < $joined) {
                continue;
            }

            $taken = $missions->where('period', $period)->where('starts_at', $start)->pluck('slot')->all();
            $slots = array_values(array_diff(range(1, config("missions.{$period}.missions")), $taken));
            if ($slots === []) {
                continue;
            }

            foreach ($this->draw($player, $period, $start, $missions, count($slots)) as $index => $kind) {
                $row = [
                    ...$this->row($userId, $period, $slots[$index], $start),
                    'kind' => $kind,
                    'goal' => $this->goal($player, $period, $kind),
                ];
                $rows[] = $row;
                $missions->push(new PlayerMission($row));
            }
        }

        if ($rows === []) {
            return $missions;
        }

        PlayerMission::insertOrIgnore($rows);
        // Rewards that nobody has collected are never thrown away.
        PlayerMission::where('user_id', $userId)
            ->where('expires_at', '<', (int)Date::now()->timestamp - config('missions.keep_days') * 86400)
            ->where(fn (Builder $query): Builder => $query->whereNull('done_at')->orWhereNotNull('claimed_at'))
            ->delete();

        return $this->open($userId)->get();
    }

    /**
     * Chooses missions by chance, among those that the player can do and does not have that day or
     * week. Those that are not waiting from other days go first.
     *
     * @param 'day'|'week' $period
     * @param Collection<int, PlayerMission> $missions
     * @return array<int, string>
     */
    private function draw(PlayerService $player, string $period, int $start, Collection $missions, int $amount): array
    {
        $missions = $missions->where('period', $period);
        $same = $missions->where('starts_at', $start)->pluck('kind')->all();
        $waiting = $missions->whereNull('done_at')->pluck('kind')->all();

        /** @var array<int, string> $kinds */
        $kinds = array_keys(config("missions.{$period}.goals"));
        $kinds = array_filter($kinds, fn (string $kind): bool => !in_array($kind, $same) && $this->isPossible($player, $kind));
        shuffle($kinds);
        usort($kinds, fn (string $a, string $b): int => in_array($a, $waiting) <=> in_array($b, $waiting));

        return array_slice($kinds, 0, $amount);
    }

    /**
     * Whether a player has what a mission needs. Nobody is asked to give resources to others.
     */
    private function isPossible(PlayerService $player, string $kind): bool
    {
        $hasSeveralBases = count($player->planets->all()) > 1;

        return match ($kind) {
            'upgrade' => true,
            'research' => array_any($player->planets->all(), fn (PlanetService $planet): bool => $planet->getObjectLevel('research_lab') > 0),
            'spy' => $this->canHave($player, ['espionage_probe']),
            'expedition' => $player->getResearchLevel('astrophysics') > 0 && $this->canHave($player, $this->cargoAndWarships()),
            'transport', 'transport_amount' => $hasSeveralBases && $this->canHave($player, ['small_cargo', 'large_cargo']),
            'deploy' => $hasSeveralBases && $this->canHave($player, $this->cargoAndWarships()),
            'ships', 'ship_cost' => $this->canHave($player, $this->cargoAndWarships()),
            'defenses', 'defense_cost' => $this->canHave($player, ['rocket_launcher']),
            'recycle' => $this->canHave($player, ['recycler']),
            // The lowest bid would be too much for those who are starting.
            'bid' => $this->dailyProduction($player) >= config('market.auction.minimum.bronze'),
            'win' => $this->canHave($player, array_column(ObjectService::getMilitaryShipObjects(), 'machine_name')),
            default => false,
        };
    }

    /**
     * @return array<int, string>
     */
    private function cargoAndWarships(): array
    {
        return ['small_cargo', 'large_cargo', ...array_column(ObjectService::getMilitaryShipObjects(), 'machine_name')];
    }

    /**
     * Whether any base has one of these units or can build it.
     *
     * @param array<int, string> $units
     */
    private function canHave(PlayerService $player, array $units): bool
    {
        return array_any($player->planets->all(), fn (PlanetService $planet): bool => array_any(
            $units,
            fn (string $unit): bool => $planet->getObjectAmount($unit) > 0
                || (ObjectService::objectRequirementsMet($unit, $planet) && ObjectService::objectCharacterClassMet($unit, $planet)),
        ));
    }

    /**
     * @param 'day'|'week' $period
     */
    private function goal(PlayerService $player, string $period, string $kind): int
    {
        $goal = config("missions.{$period}.goals.{$kind}");

        return $goal === 'production' ? $this->dailyProduction($player) : $goal;
    }

    /**
     * Once enough missions of a week are done, the others don't matter.
     *
     * @param Collection<int, PlayerMission> $missions
     */
    private function isOver(string $period, int $start, Collection $missions): bool
    {
        return $missions->where('starts_at', $start)->where('kind', '!=', self::LOGIN)->whereNotNull('done_at')->count() >= config("missions.{$period}.rewarded");
    }

    private function reward(PlayerService $player, PlayerMission $mission): void
    {
        User::whereKey($player->getId())->increment('merits', $mission->merits);
        $this->seasons->addMerits($player->getId(), $mission->merits, $mission->done_at ?? (int)Date::now()->timestamp);
        if ($mission->influence > 0) {
            $this->influence->credit($player->getUser(), $mission->influence, DarkMatterTransactionType::MISSION->value, "Mission of the {$mission->period}: {$mission->kind}");
        }
    }

    /**
     * What all the missions of a day or week have in common.
     *
     * @param 'day'|'week' $period
     * @return array<string, mixed>
     */
    private function row(int $userId, string $period, int $slot, int $start): array
    {
        return [
            'user_id' => $userId,
            'period' => $period,
            'slot' => $slot,
            'merits' => config("missions.{$period}.merits"),
            'influence' => config("missions.{$period}.influence"),
            'starts_at' => $start,
            'expires_at' => $start + config("missions.{$period}.days") * 86400,
            'created_at' => Date::now(),
            'updated_at' => Date::now(),
        ];
    }
}
