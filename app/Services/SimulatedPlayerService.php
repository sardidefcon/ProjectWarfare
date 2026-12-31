<?php

namespace OGame\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use OGame\Actions\Fortify\CreateNewUser;
use OGame\Enums\CharacterClass;
use OGame\Enums\Climate;
use OGame\Enums\SimulatedState;
use OGame\Factories\PlanetServiceFactory;
use OGame\Factories\PlayerServiceFactory;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetMission;
use OGame\Models\Highscore;
use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use OGame\Models\SimulatedPlayer;
use OGame\Models\User;
use OGame\Models\UserTech;

/**
 * Players run by the game, who give the others somebody to attack and loot. They have real accounts
 * and bases, so that every rule of the game applies to them, but nobody can enter with one.
 */
class SimulatedPlayerService
{
    /** The most of them that a server can have. */
    public const int MOST = 500;

    /** How many are added each time the scheduler runs, so that it does not take long. */
    private const int BATCH = 25;

    /** Minutes between runs of the scheduler. */
    public const int RUN_MINUTES = 5;

    /** An address that can never exist, so that no mail leaves the server. */
    private const string MAIL_DOMAIN = 'simulated.invalid';

    private string|null $password = null;

    public function __construct(
        private SettingsService $settings,
        private ClimateService $climates,
        private PlayerServiceFactory $players,
        private PlanetServiceFactory $planets,
        private CreateNewUser $accounts,
        private HighscoreService $highscores,
    ) {
    }

    /**
     * Brings their number closer to what the settings ask for, and plays for those who are active.
     */
    public function maintain(): void
    {
        $this->settle(self::BATCH);
        $this->keepAway();

        $now = (int)Date::now()->timestamp;
        $runs = max(1, (int)round(config('simulated.visits.average') * 60 / self::RUN_MINUTES));
        $overdue = $now - config('simulated.visits.most') * 3600;

        foreach (SimulatedPlayer::with('user')->where('state', SimulatedState::Active)->get() as $simulated) {
            if ((int)$simulated->user->time < $overdue || random_int(1, $runs) === 1) {
                // One player in trouble must not stop the others.
                rescue(fn () => $this->visit($simulated));
            }
        }
    }

    /**
     * Adds or removes players until there are as many as the settings ask for, or no more is possible.
     *
     * @param int $most how many can be added now
     * @return bool false if another process is already doing it
     */
    public function settle(int $most = self::MOST): bool
    {
        return (bool)Cache::lock('simulated-players', 600)->get(function () use ($most): bool {
            $wanted = $this->settings->simulatedPlayers();
            $missing = $wanted - SimulatedPlayer::count();

            for ($added = 0; $added < min($missing, $most); $added++) {
                $state = $this->nextState($wanted);
                if ($this->create($state, $this->draw(config("simulated.states.{$state->value}.levels"))) === null) {
                    break;
                }
            }

            if ($missing < 0) {
                $this->remove(-$missing, $wanted);
            }

            return true;
        });
    }

    /**
     * Adds a player with their bases.
     *
     * @return SimulatedPlayer|null null if there is no room on the map
     */
    public function create(SimulatedState $state, int $level): SimulatedPlayer|null
    {
        if ($this->findPlace(true) === null) {
            return null;
        }

        return DB::transaction(function () use ($state, $level): SimulatedPlayer|null {
            $now = (int)Date::now()->timestamp;
            [$fewest, $most] = $state->daysAway();
            $avatars = array_slice(config('avatars'), 1);

            $user = new User();
            $user->username = $this->findName();
            $user->email = Str::uuid() . '@' . self::MAIL_DOMAIN;
            // Nobody knows it, and the login does not let them in anyway.
            $user->password = $this->password ??= Hash::make(Str::random(40));
            $user->lang = config('app.locale');
            $user->avatar = $avatars[array_rand($avatars)];
            $user->character_class = CharacterClass::cases()[array_rand(CharacterClass::cases())]->value;
            $user->character_class_free_used = true;
            $user->first_login = false;
            $user->commander_created = true;
            $user->time = (string)($now - random_int($fewest * 86400, $most * 86400) - ($most === 0 ? random_int(0, 7200) : 0));
            // What greets a new account, such as its Influence, is not for them.
            User::withoutEvents(fn () => $user->save());

            $simulated = SimulatedPlayer::create([
                'user_id' => $user->id,
                'state' => $state,
                'level' => $level,
                'grows_at' => $state === SimulatedState::Active ? $this->nextGrowth($level, true) : null,
            ]);

            $tech = new UserTech();
            $tech->user_id = $user->id;
            // Without the last place of the ranking that new players get: they do not compete.
            UserTech::withoutEvents(fn () => $tech->save());
            $this->improveResearch($simulated);
            $this->foundBases($simulated);
            if (Planet::where('user_id', $user->id)->doesntExist()) {
                $this->players->make($user->id, true)->delete();

                return null;
            }

            // The others see from the start how strong they are.
            Highscore::create(['player_id' => $user->id, 'general' => $this->highscores->getPlayerScore($this->players->make($user->id, true))]);

            if ($state === SimulatedState::Vacation) {
                $player = $this->players->make($user->id, true);
                $player->activateVacationMode();
                // So that it does not look like it started today. Nobody will end it.
                $player->getUser()->vacation_mode_activated_at = Date::createFromTimestamp((int)$user->time);
                $player->getUser()->save();
            }

            return $simulated;
        });
    }

    /**
     * What an active player does in the game: spend, repair what others destroyed and, in time, improve.
     */
    public function visit(SimulatedPlayer $simulated): void
    {
        DB::transaction(function () use ($simulated): void {
            $now = (int)Date::now()->timestamp;
            if ($simulated->grows_at !== null && $simulated->grows_at <= $now && $simulated->level < $this->highestLevel()) {
                $simulated->level++;
                $simulated->grows_at = $this->nextGrowth($simulated->level);
                $simulated->save();
                $this->improveResearch($simulated);
            }

            $player = $this->players->make($simulated->user_id, true);
            foreach ($this->basesOf($simulated)->pluck('id') as $index => $id) {
                // Fleets that arrive now have to wait, and find the base as it is afterwards.
                Planet::whereKey($id)->lockForUpdate()->first();
                $this->planets->makeForPlayer($player, $id, false)->update();
                $base = Planet::whereKey($id)->firstOrFail();
                $this->spend($base);
                $this->develop($base, $this->levelOf($simulated, $index), config('simulated.repairs'));
                $this->supply($base, $player);
            }
            $this->foundBases($simulated);

            User::whereKey($simulated->user_id)->update(['time' => (string)$now]);
        });
    }

    /**
     * Time passes, but whoever is on the map as inactive for a week does not become somebody who has been away for four.
     */
    private function keepAway(): void
    {
        $now = (int)Date::now()->timestamp;
        foreach ([SimulatedState::Inactive, SimulatedState::Vacation] as $state) {
            $longest = $now - $state->daysAway()[1] * 86400;
            User::whereHas('simulation', fn (Builder $query) => $query->where('state', $state))
                ->where('time', '<', (string)$longest)
                ->update(['time' => (string)$longest]);
        }
    }

    /**
     * The state that is furthest from its share.
     */
    private function nextState(int $wanted): SimulatedState
    {
        $lacks = $this->lacking($wanted);
        arsort($lacks);

        return SimulatedState::from((string)array_key_first($lacks));
    }

    /**
     * @return array<string, float> How many are missing of each state, or left over if negative.
     */
    private function lacking(int $wanted): array
    {
        $amounts = SimulatedPlayer::query()->toBase()->groupBy('state')->selectRaw('state, COUNT(*) AS amount')->pluck('amount', 'state');
        $shares = array_map(fn (array $state): int => $state['share'], config('simulated.states'));
        $lacks = [];
        foreach ($shares as $state => $share) {
            $lacks[$state] = $wanted * $share / array_sum($shares) - (int)($amounts[$state] ?? 0);
        }

        return $lacks;
    }

    /**
     * Takes players off the map, except those with fleets on their way to or from their bases.
     */
    private function remove(int $amount, int $wanted): void
    {
        for ($removed = 0; $removed < $amount; $removed++) {
            $lacks = $this->lacking($wanted);
            asort($lacks);

            $candidate = null;
            foreach (array_keys($lacks) as $state) {
                $candidate = SimulatedPlayer::where('state', $state)
                    ->whereNotIn('user_id', Planet::select('user_id')->whereNotNull('user_id')->whereIn('id', $this->busyBases('planet_id_from')))
                    ->whereNotIn('user_id', Planet::select('user_id')->whereNotNull('user_id')->whereIn('id', $this->busyBases('planet_id_to')))
                    ->inRandomOrder()
                    ->first();
                if ($candidate !== null) {
                    break;
                }
            }
            if ($candidate === null) {
                return;
            }

            DB::transaction(fn () => $this->players->make($candidate->user_id, true)->delete());
        }
    }

    /**
     * @return Builder<FleetMission>
     */
    private function busyBases(string $column): Builder
    {
        return FleetMission::query()->select($column)->whereNotNull($column)->where('processed', 0);
    }

    /**
     * Founds the bases that the player should have by now, as long as there is room for them.
     */
    private function foundBases(SimulatedPlayer $simulated): void
    {
        $bases = $this->basesOf($simulated)->count();
        $wanted = 1 + config("simulated.levels.{$simulated->level}.colonies");

        for ($index = $bases; $index < $wanted; $index++) {
            // The same lock as for new players, so that nobody gets the same place.
            $planet = Cache::lock('planet_create_lock', 10)->block(10, function () use ($simulated, $index) {
                $place = $this->findPlace($index === 0);
                if ($place === null) {
                    return;
                }
                $names = config('simulated.bases');

                return $this->planets->createPlanetAtPosition($this->players->make($simulated->user_id, true), $place, $names[array_rand($names)]);
            });
            if ($planet === null) {
                return;
            }

            $base = Planet::whereKey($planet->getPlanetId())->firstOrFail();
            $this->develop($base, $this->levelOf($simulated, $index));
            $this->supply($base, $this->players->make($simulated->user_id, true));
            $this->stockUp($base->refresh());
            if ($index === 0) {
                User::whereKey($simulated->user_id)->update(['planet_current' => $base->id]);
            }
        }
    }

    /**
     * Builds what a base has at a level. What it already has stays.
     *
     * @param int $repairs share of the missing units that are replaced, in percent
     */
    private function develop(Planet $base, int $level, int $repairs = 100): void
    {
        ['buildings' => $buildings, 'units' => $units] = config("simulated.levels.{$level}");
        foreach ($buildings as $building => $height) {
            $base->{$building} = max($base->{$building}, $height);
        }
        foreach ($units as $unit => [$fewest, $most]) {
            // Always the same amount in the same base, so that repairs stop where it was.
            $wanted = $fewest + crc32("{$base->id} {$unit}") % ($most - $fewest + 1);
            $missing = max(0, $wanted - $base->{$unit});
            $base->{$unit} += (int)ceil($missing * $repairs / 100);
        }
        $base->save();
    }

    /**
     * Enlarges the solar park until it is enough for the climate, and works out what the base produces.
     */
    private function supply(Planet $base, PlayerService $player): void
    {
        do {
            $service = $this->planets->makeForPlayer($player, $base->id, false);
            $service->update();
            $isShort = $service->energy()->get() < 0;
            if ($isShort) {
                Planet::whereKey($base->id)->increment('solar_plant');
            }
        } while ($isShort);
    }

    private function improveResearch(SimulatedPlayer $simulated): void
    {
        $tech = UserTech::where('user_id', $simulated->user_id)->firstOrFail();
        foreach (config("simulated.levels.{$simulated->level}.research") as $research => $height) {
            $tech->{$research} = max((int)$tech->{$research}, $height);
        }
        $tech->save();
    }

    /**
     * Fills the stores of a new base with what it would have produced in some hours.
     */
    private function stockUp(Planet $base): void
    {
        $hours = random_int(...config('simulated.stock_hours'));
        foreach (['metal', 'crystal', 'deuterium'] as $resource) {
            $base->{$resource} = max($base->{$resource}, min($base->{"{$resource}_max"}, $hours * $base->{"{$resource}_production"}));
        }
        $base->save();
    }

    private function spend(Planet $base): void
    {
        foreach (['metal', 'crystal', 'deuterium'] as $resource) {
            $base->{$resource} = floor($base->{$resource} * random_int(...config('simulated.unspent')) / 100);
        }
    }

    /**
     * Level of one of the bases of a player. The first one is ahead of the others.
     */
    private function levelOf(SimulatedPlayer $simulated, int $index): int
    {
        return $index === 0 ? $simulated->level : max(1, $simulated->level - config('simulated.colonies_behind'));
    }

    /**
     * @return Builder<Planet>
     */
    private function basesOf(SimulatedPlayer $simulated): Builder
    {
        return Planet::where('user_id', $simulated->user_id)->where('planet_type', PlanetType::Planet->value)->where('destroyed', 0)->orderBy('id');
    }

    private function highestLevel(): int
    {
        return count(config('simulated.levels'));
    }

    /**
     * Not all of them grow at the same pace. The new ones are already on their way.
     */
    private function nextGrowth(int $level, bool $isNew = false): int|null
    {
        $days = config("simulated.growth_days.{$level}");
        if ($days === null) {
            return null;
        }
        $seconds = $days * 86400 / max(1, $this->settings->economySpeed()) * random_int(70, 150) / 100;

        return (int)Date::now()->timestamp + (int)($isNew ? $seconds * random_int(20, 100) / 100 : $seconds);
    }

    /**
     * A free location in one of the regions with the fewest players of the game, or null if there are none.
     *
     * @param bool $isFirst first bases are on temperate continents, where real players start and where they will look for them
     */
    private function findPlace(bool $isFirst): Coordinate|null
    {
        $continents = $isFirst ? $this->climates->continentsWith(Climate::Temperate) : range(1, $this->settings->numberOfGalaxies());
        $locations = range(1, $this->settings->positionsPerSystem());

        $taken = [];
        $simulated = [];
        $bases = DB::table('planets')
            ->leftJoin('simulated_players', 'simulated_players.user_id', '=', 'planets.user_id')
            ->whereIn('planets.galaxy', $continents)
            ->get(['planets.galaxy', 'planets.system', 'planets.planet', 'simulated_players.id AS simulated']);
        foreach ($bases as $base) {
            $region = "{$base->galaxy}:{$base->system}";
            $taken[$region][$base->planet] = true;
            $simulated[$region] = ($simulated[$region] ?? 0) + ($base->simulated === null ? 0 : 1);
        }

        $best = [];
        $fewest = PHP_INT_MAX;
        foreach ($continents as $continent) {
            for ($region = 1; $region <= $this->settings->systemsPerGalaxy(); $region++) {
                $key = "{$continent}:{$region}";
                $amount = $simulated[$key] ?? 0;
                if (count($locations) - count($taken[$key] ?? []) <= config('simulated.free_locations') || $amount > $fewest) {
                    continue;
                }
                $best = $amount < $fewest ? [] : $best;
                $fewest = $amount;
                $best[] = [$continent, $region];
            }
        }
        if ($best === []) {
            return null;
        }

        [$continent, $region] = $best[array_rand($best)];
        $free = array_values(array_diff($locations, array_keys($taken["{$continent}:{$region}"] ?? [])));

        return new Coordinate($continent, $region, $free[array_rand($free)]);
    }

    private function findName(): string
    {
        $names = config('simulated.names');
        $free = array_values(array_diff($names, User::whereIn('username', $names)->pluck('username')->all()));

        return $free === [] ? $this->accounts->generateUniqueName() : $free[array_rand($free)];
    }

    /**
     * @param array<int, int> $weights
     */
    private function draw(array $weights): int
    {
        $draw = random_int(1, array_sum($weights));
        foreach ($weights as $value => $weight) {
            $draw -= $weight;
            if ($draw <= 0) {
                return $value;
            }
        }

        return (int)array_key_first($weights);
    }
}
