<?php

namespace OGame\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Factories\PlayerServiceFactory;
use OGame\Models\DebrisField;
use OGame\Models\FleetMission;
use OGame\Models\PiratePlatform;
use OGame\Models\Planet\Coordinate;

/**
 * Oil platforms taken by the pirates of the Black Tide: where they are, how long they stay, and
 * in what state a fleet finds them.
 */
class PlatformService
{
    public function __construct(private SettingsService $settings, private PlayerServiceFactory $players)
    {
    }

    /**
     * Keeps every continent with its share of platforms. A platform that was destroyed counts
     * until its time is over, so that destroying them does not bring more.
     */
    public function maintain(): void
    {
        $this->settle();

        if ($this->missing() === []) {
            return;
        }

        // Several players can look at the map at the same time.
        Cache::lock('pirate-platforms', 30)->get(function (): void {
            $now = (int)Date::now()->timestamp;
            $isFirstTime = PiratePlatform::whereNull('user_id')->doesntExist();

            PiratePlatform::where('expires_at', '<', $now - config('platforms.keep_days') * 86400)
                ->whereNotIn('id', FleetMission::whereNotNull('platform_id')->where('processed', 0)->select('platform_id'))
                ->delete();

            $platforms = [];
            foreach ($this->missing() as $continent => $missing) {
                $taken = PiratePlatform::whereNull('user_id')->where('galaxy', $continent)->where('expires_at', '>', $now)->pluck('system')->all();
                $free = array_values(array_diff(range(1, $this->settings->systemsPerGalaxy()), $taken));
                shuffle($free);

                foreach (array_slice($free, 0, $missing) as $region) {
                    // The first ones would all leave at the same time otherwise.
                    $stay = $this->settings->platformDays() * 86400;
                    $platforms[] = $this->make($continent, $region, $this->randomLevel(), $now + ($isFirstTime ? random_int(intdiv($stay, 3), $stay) : $stay));
                }
            }
            PiratePlatform::fillAndInsert($platforms);
        });
    }

    /**
     * @param int|null $userId The only player who sees it, or null for everyone.
     */
    public function create(int $continent, int $region, int $level, int $expiresAt, int|null $userId = null): PiratePlatform
    {
        return PiratePlatform::create($this->make($continent, $region, $level, $expiresAt, $userId));
    }

    /**
     * @return array<string, mixed>
     */
    private function make(int $continent, int $region, int $level, int $expiresAt, int|null $userId = null): array
    {
        $values = config("platforms.levels.{$level}");

        return [
            'galaxy' => $continent,
            'system' => $region,
            'level' => $level,
            'user_id' => $userId,
            'units' => array_map(fn (array $amounts): int => random_int(...$amounts), $values['garrison']),
            'fuel' => $values['fuel'],
            'influence' => $values['influence'],
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Wreckage around the platforms of a continent, also of those that are gone.
     *
     * @return array<int, int> Units of resources by region.
     */
    public function wreckage(int $continent): array
    {
        return DebrisField::where('galaxy', $continent)
            ->where('planet', $this->settings->platformPosition())
            ->where('system', '<=', $this->settings->systemsPerGalaxy())
            ->selectRaw('`system`, metal + crystal + deuterium AS amount')
            ->pluck('amount', 'system')
            ->map(fn (int|float|string|null $amount): int => (int)$amount)
            ->filter()
            ->all();
    }

    /**
     * The platform that a player finds at some coordinates now. Their own goes before that of everyone.
     */
    public function at(Coordinate $coordinate, int $userId): PiratePlatform|null
    {
        if ($coordinate->position !== $this->settings->platformPosition()) {
            return null;
        }

        return $this->standing($userId)
            ->where('galaxy', $coordinate->galaxy)
            ->where('system', $coordinate->system)
            ->orderByRaw('user_id IS NULL')
            ->first();
    }

    /**
     * Platforms of a continent that a player sees.
     *
     * @return Collection<int, PiratePlatform>
     */
    public function onContinent(int $continent, int $userId): Collection
    {
        return $this->standing($userId)
            ->where('galaxy', $continent)
            ->where('system', '<=', $this->settings->systemsPerGalaxy())
            ->orderBy('system')
            ->orderByRaw('user_id IS NULL')
            ->get()
            ->unique('system')
            ->values();
    }

    /**
     * What everyone knows about a platform. Its garrison has to be spied on.
     *
     * @return array{region: int, location: int, level: int, expiresAt: int, fuel: int, influence: int, maxPoints: int|null, tooStrong: bool}
     */
    public function describe(PiratePlatform $platform, PlayerService $player): array
    {
        return [
            'region' => $platform->system,
            'location' => $this->settings->platformPosition(),
            'level' => $platform->level,
            'expiresAt' => $platform->expires_at,
            'fuel' => $platform->fuel,
            'influence' => $platform->influence,
            'maxPoints' => $this->maxPoints($platform),
            'tooStrong' => $this->isTooStrong($player, $platform),
        ];
    }

    /**
     * The lowest levels are for players who are starting.
     */
    public function isTooStrong(PlayerService $player, PiratePlatform $platform): bool
    {
        $maximum = $this->maxPoints($platform);

        return $maximum !== null && $player->getCachedGeneralScore() > $maximum;
    }

    public function maxPoints(PiratePlatform $platform): int|null
    {
        // The platform of the campaign is only for its player.
        return $platform->user_id === null ? config("platforms.levels.{$platform->level}.max_points") : null;
    }

    /**
     * Reserves a platform until the end of the transaction, so that fleets find it one by one.
     */
    public function lock(int $platformId): PiratePlatform|null
    {
        return PiratePlatform::whereKey($platformId)->lockForUpdate()->first();
    }

    /**
     * Fleets that got to the platform before another one, and that nobody has dealt with yet
     * because their players are not connected.
     *
     * @return Collection<int, FleetMission>
     */
    public function arrivedBefore(FleetMission $mission): Collection
    {
        return $this->arrivals()
            ->where('platform_id', $mission->platform_id)
            ->where(fn (Builder $query) => $query
                ->where('time_arrival', '<', $mission->time_arrival)
                ->orWhere(fn (Builder $query) => $query->where('time_arrival', $mission->time_arrival)->where('id', '<', $mission->id)))
            ->get();
    }

    public function asPlanet(PiratePlatform $platform): PlatformPlanetService
    {
        $values = config("platforms.levels.{$platform->level}");

        return new PlatformPlanetService($this->players, $this->settings, new BlackTidePlayerService($values['research'], $values['reconnaissance']), $platform);
    }

    /**
     * Deals with the fleets that have got to a platform, even if their players are not connected,
     * so that everyone sees which ones are still there.
     */
    private function settle(): void
    {
        $arrivals = $this->arrivals()->where('time_arrival', '<=', Date::now()->timestamp)->get();
        foreach ($arrivals as $mission) {
            // A fleet in trouble must not leave everyone without a map.
            rescue(fn () => DB::transaction(function () use ($mission): void {
                $this->lock((int)$mission->platform_id);
                resolve(FleetMissionService::class, ['player' => $this->players->make($mission->user_id)])->updateMission($mission);
            }, 3));
        }
    }

    /**
     * How many platforms each continent lacks.
     *
     * @return array<int, int> Amounts by continent, only where there are too few.
     */
    private function missing(): array
    {
        $every = $this->settings->platformRegions();
        if ($every === 0) {
            return [];
        }

        $share = max(1, intdiv($this->settings->systemsPerGalaxy(), $every));
        $amounts = PiratePlatform::whereNull('user_id')
            ->where('expires_at', '>', Date::now()->timestamp)
            ->groupBy('galaxy')
            ->selectRaw('galaxy, COUNT(*) AS amount')
            ->pluck('amount', 'galaxy');

        $missing = [];
        for ($continent = 1; $continent <= $this->settings->numberOfGalaxies(); $continent++) {
            $missing[$continent] = $share - (int)($amounts[$continent] ?? 0);
        }

        return array_filter($missing, fn (int $amount): bool => $amount > 0);
    }

    private function randomLevel(): int
    {
        $weights = array_column(config('platforms.levels'), 'weight');
        $draw = random_int(1, array_sum($weights));
        foreach ($weights as $index => $weight) {
            $draw -= $weight;
            if ($draw <= 0) {
                return $index + 1;
            }
        }

        return 1;
    }

    /**
     * @return Builder<PiratePlatform>
     */
    private function standing(int $userId): Builder
    {
        return PiratePlatform::whereNull('destroyed_at')
            ->where('expires_at', '>', Date::now()->timestamp)
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhere('user_id', $userId));
    }

    /**
     * Outbound fleets that have not found out yet what is on the platform, in order of arrival.
     *
     * @return Builder<FleetMission>
     */
    private function arrivals(): Builder
    {
        return FleetMission::whereNotNull('platform_id')
            ->whereNull('parent_id')
            ->where('processed', 0)
            ->orderBy('time_arrival')
            ->orderBy('id');
    }
}
