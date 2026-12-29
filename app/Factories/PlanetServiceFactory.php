<?php

namespace OGame\Factories;

use Cache;
use Illuminate\Support\Facades\Date;
use OGame\Enums\ClimateEffect;
use OGame\Models\Enums\PlanetType;
use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use OGame\Services\BaseSceneService;
use OGame\Services\CharacterClassService;
use OGame\Services\ClimateService;
use OGame\Services\PlanetService;
use OGame\Services\PlayerService;
use OGame\Services\SettingsService;
use OGame\Services\StartingPositionService;
use RuntimeException;

/**
 * Factory class for creating and caching planetService instances. A planetService can represent either a planet (PlanetType::Planet) or a moon (PlanetType::Moon).
 */
class PlanetServiceFactory
{
    /**
     * Cached instances of planetService for planets.
     *
     * @var array<string, PlanetService>
     */
    protected array $planetInstancesByCoordinate = [];

    /**
     * Cached instances of planetService for moons.
     *
     * @var array<string, PlanetService>
     */
    protected array $moonInstancesByCoordinate = [];

    /**
     * Cached instances of planetService by id (can be either planet or moon).
     *
     * @var array<int, PlanetService>
     */
    protected array $instancesById = [];

    /**
     * PlanetServiceFactory constructor.
     */
    public function __construct(
        /**
         * SettingsService.
         */
        protected SettingsService $settings,
        /**
         * PlayerServiceFactory.
         */
        protected PlayerServiceFactory $playerServiceFactory
    ) {
    }

    /**
     * Don't serialize anything - settings service will be resolved on wakeup.
     *
     * @return array
     */
    public function __sleep(): array
    {
        return [];
    }

    /**
     * Wake up after unserialization - reinitialize settings service and cache arrays.
     *
     * @return void
     */
    public function __wakeup(): void
    {
        $this->planetInstancesByCoordinate = [];
        $this->moonInstancesByCoordinate = [];
        $this->instancesById = [];
        $this->settings = app()->make(SettingsService::class);
    }

    /**
     * Drop cached PlanetService instances for a planet/moon so subsequent lookups reload from DB.
     */
    public function forgetPlanetCache(int $planetId, string|null $coordinateKey = null, PlanetType|null $type = null): void
    {
        unset($this->instancesById[$planetId]);

        if ($coordinateKey === null) {
            return;
        }

        if ($type === PlanetType::Moon) {
            unset($this->moonInstancesByCoordinate[$coordinateKey]);
        } else {
            unset($this->planetInstancesByCoordinate[$coordinateKey]);
        }
    }

    /**
     * Returns a planetService either from local instances cache or creates a new one. Note:
     * it is advised to use makeForPlayer() method if playerService is already available.
     *
     * @param int $planetId
     * @param bool $reloadCache Whether to force retrieve the object and reload the cache. Defaults to false.
     * Note: for certain usecases such as updating planets/missions after gaining a lock, its essential to set this to
     * true in order to get the latest data from the database and update the cache accordingly to avoid stale data.
     *
     * @return PlanetService|null
     */
    public function make(int $planetId, bool $reloadCache = false): PlanetService|null
    {
        if ($reloadCache || !isset($this->instancesById[$planetId])) {
            $player = null;
            $planet = null;

            if ($reloadCache) {
                $planet = Planet::find($planetId);
                if ($planet === null) {
                    throw new RuntimeException('Planet not found.');
                }

                $player = $this->playerServiceFactory->make($planet->user_id);
                $player->refreshUser();
            }

            /** @var PlanetService */
            $planetService = resolve(PlanetService::class, [
                'player' => $player,
                'planet_id' => $planet === null ? $planetId : null,
                'planet' => $planet,
            ]);

            // Verify planet type is valid
            if (!in_array($planetService->getPlanetType(), [PlanetType::Planet, PlanetType::Moon])) {
                return null;
            }

            $this->instancesById[$planetId] = $planetService;

            if ($planetService->planetInitialized()) {
                if ($planetService->getPlanetType() === PlanetType::Planet) {
                    $this->planetInstancesByCoordinate[$planetService->getPlanetCoordinates()->asString()] = $planetService;
                } else {
                    $this->moonInstancesByCoordinate[$planetService->getPlanetCoordinates()->asString()] = $planetService;
                }
            }
        }

        return $this->instancesById[$planetId];
    }

    /**
     * Returns a planetService for a playerService that has already been loaded. This saves a
     * call to the database to get the player object.
     *
     * @param PlayerService $player
     * @param int $planetId
     * @param bool $useCache Whether to use the cache or not. Defaults to true. Note: for certain usecases
     *  such as updating planets/missions after gaining a lock, its essential to set this to false in order
     *  to get the latest data from the database.
     *
     * @return PlanetService
     */
    public function makeForPlayer(PlayerService $player, int $planetId, bool $useCache = true): PlanetService
    {
        if (!$useCache || !isset($this->instancesById[$planetId])) {
            /** @var PlanetService $planetService */
            $planetService = resolve(PlanetService::class, [
                'player' => $player,
                'planet' => null,
                'planet_id' => $planetId,
            ]);
            $this->instancesById[$planetId] = $planetService;

            if ($planetService->planetInitialized()) {
                if ($planetService->getPlanetType() === PlanetType::Planet) {
                    $this->planetInstancesByCoordinate[$planetService->getPlanetCoordinates()->asString()] = $planetService;
                } else {
                    $this->moonInstancesByCoordinate[$planetService->getPlanetCoordinates()->asString()] = $planetService;
                }
            }
        }

        return $this->instancesById[$planetId];
    }

    /**
     * Returns a planetService for a playerService and planet model that has already been loaded.
     * This saves database queries when planet data is already available.
     *
     * @param Planet $planet
     * @param PlayerService|null $player PlayerService instance or null if not available.
     * @return PlanetService
     */
    public function makeFromModel(Planet $planet, PlayerService|null $player = null): PlanetService
    {
        /** @var PlanetService */
        $planetService = resolve(PlanetService::class, [
            'player' => $player,
            'planet' => $planet,
            'planet_id' => null,
        ]);
        $this->instancesById[$planet->id] = $planetService;

        if ($planetService->planetInitialized()) {
            if ($planetService->getPlanetType() === PlanetType::Planet) {
                $this->planetInstancesByCoordinate[$planetService->getPlanetCoordinates()->asString()] = $planetService;
            } else {
                $this->moonInstancesByCoordinate[$planetService->getPlanetCoordinates()->asString()] = $planetService;
            }
        }

        return $this->instancesById[$planet->id];
    }

    /**
     * Returns a planetService for a given coordinate.
     *
     * @param Coordinate $coordinate
     * @param bool $useCache Whether to use the cache or not. Defaults to true.
     * @param PlanetType $type The type of planet object to look for. Can be PlanetType::Planet or PlanetType::Moon. Defaults to Planet.
     *
     * @return PlanetService|null
     */
    public function makeForCoordinate(Coordinate $coordinate, bool $useCache = true, PlanetType $type = PlanetType::Planet): PlanetService|null
    {
        $instancesArray = $type === PlanetType::Planet ?
            $this->planetInstancesByCoordinate :
            $this->moonInstancesByCoordinate;

        if (!$useCache || !isset($instancesArray[$coordinate->asString()])) {
            $planet = Planet::where('galaxy', $coordinate->galaxy)
                ->where('system', $coordinate->system)
                ->where('planet', $coordinate->position)
                ->where('planet_type', $type->value)
                ->first();

            if (!$planet) {
                return null;
            }

            /** @var PlanetService */
            $planetService = resolve(PlanetService::class, [
                'player' => null,
                'planet' => null,
                'planet_id' => $planet->id,
            ]);

            if ($type === PlanetType::Planet) {
                $this->planetInstancesByCoordinate[$coordinate->asString()] = $planetService;
            } else {
                $this->moonInstancesByCoordinate[$coordinate->asString()] = $planetService;
            }

            $this->instancesById[$planetService->getPlanetId()] = $planetService;

            return $type === PlanetType::Planet ?
                $this->planetInstancesByCoordinate[$coordinate->asString()] :
                $this->moonInstancesByCoordinate[$coordinate->asString()];
        }

        return $instancesArray[$coordinate->asString()];
    }

    /**
     * Convenience method to get a planet at the given coordinate.
     *
     * @param Coordinate $coordinate
     * @param bool $useCache
     * @return PlanetService|null
     */
    public function makePlanetForCoordinate(Coordinate $coordinate, bool $useCache = true): PlanetService|null
    {
        return $this->makeForCoordinate($coordinate, $useCache, PlanetType::Planet);
    }

    /**
     * Convenience method to get a moon at the given coordinate.
     *
     * @param Coordinate $coordinate
     * @param bool $useCache
     * @return PlanetService|null
     */
    public function makeMoonForCoordinate(Coordinate $coordinate, bool $useCache = true): PlanetService|null
    {
        return $this->makeForCoordinate($coordinate, $useCache, PlanetType::Moon);
    }

    /**
     * Description of planet not already colonized
     *
     * @param Coordinate $coordinates
     *
     * @return string
     */
    public function getPlanetDescription(Coordinate $coordinates): string
    {
        $climateService = resolve(ClimateService::class);
        $climate = $climateService->forContinent($coordinates->galaxy);

        return $climate->getDescription() . '<br>' . $climateService->summary($climate);
    }

    /**
     * Creates a new random initial planet for a player and then return the planetService instance for it.
     *
     * @param PlayerService $player
     * @param string $planetName
     * @return PlanetService
     */
    public function createInitialPlanetForPlayer(PlayerService $player, string $planetName): PlanetService
    {
        // Use lock when determining the starting position so that no other process can get the same position
        $lockKey = "planet_create_lock";
        $lock = Cache::lock($lockKey, 10);

        // Try to acquire the lock, waiting for up to 10 seconds.
        if ($lock->block(10)) {
            try {
                $new_position = resolve(StartingPositionService::class)->determine();

                $createdPlanet = $this->createPlanet($player, $new_position, $planetName, PlanetType::Planet);

                // Reload player object so the new planet is added to the planetList.
                $player->load($player->getId());

                return $createdPlanet;
            } finally {
                $lock->release();
            }
        } else {
            throw new RuntimeException('Unable to acquire lock for planet creation.');
        }
    }

    /**
     * Creates a new planet for a player at the given coordinate and then return the planetService instance for it.
     *
     * @param PlayerService $player
     * @param Coordinate $coordinate
     * @return PlanetService
     */
    public function createAdditionalPlanetForPlayer(PlayerService $player, Coordinate $coordinate): PlanetService
    {
        return $this->createPlanet($player, $coordinate, 'Base', PlanetType::Planet);
    }

    /**
     * Create a planet at a specific coordinate (bypasses position determination).
     * Used for special accounts like Legor.
     *
     * @param PlayerService $player
     * @param Coordinate $coordinate
     * @param string $planetName
     * @return PlanetService
     * @throws RuntimeException if position is occupied
     */
    public function createPlanetAtPosition(PlayerService $player, Coordinate $coordinate, string $planetName): PlanetService
    {
        if ($this->planetExistsAtCoordinate($coordinate)) {
            throw new RuntimeException("Position {$coordinate->asString()} is already occupied");
        }

        return $this->createPlanet($player, $coordinate, $planetName, PlanetType::Planet);
    }

    /**
     * Check if a planet exists at the given coordinate.
     *
     * @param Coordinate $coordinate
     * @return bool
     */
    public function planetExistsAtCoordinate(Coordinate $coordinate): bool
    {
        return Planet::where('galaxy', $coordinate->galaxy)
            ->where('system', $coordinate->system)
            ->where('planet', $coordinate->position)
            ->exists();
    }

    /**
     * Creates a new moon for an existing planet and then return the planetService instance for the newly created moon.
     *
     * @param PlanetService $planet The planet to create the moon for.
     * @param int $debrisAmount The total amount of debris (metal + crystal + deuterium) that resulted from the battle.
     * @param int $moonChance The moon chance percentage that resulted from the battle.
     * @param int|null $xFactor Optional x factor (10-20) for moon size formula. If null, random value is used.
     * @return PlanetService The new moon.
     */
    public function createMoonForPlanet(PlanetService $planet, int $debrisAmount, int $moonChance, int|null $xFactor = null): PlanetService
    {
        $player = $planet->getPlayer();
        if ($player === null) {
            throw new RuntimeException('Planet has no owner.');
        }

        return $this->createPlanet($player, $planet->getPlanetCoordinates(), 'Outpost', PlanetType::Moon, $debrisAmount, $moonChance, $xFactor);
    }

    /**
     * Creates a new planet/moon for a player at the given coordinate.
     * @param PlayerService $player
     * @param Coordinate $new_position
     * @param string $planet_name
     * @param PlanetType $planet_type
     * @param int $debrisAmount The total debris amount (only used for moons).
     * @param int $moonChance The moon chance percentage (only used for moons).
     * @param int|null $xFactor Optional x factor for moon size formula (only used for moons).
     * @return PlanetService
     */
    private function createPlanet(PlayerService $player, Coordinate $new_position, string $planet_name, PlanetType $planet_type, int $debrisAmount = 0, int $moonChance = 0, int|null $xFactor = null): PlanetService
    {
        $planet = new Planet();
        $planet->user_id = $player->getId();
        $planet->name = $planet_name;
        $planet->galaxy = $new_position->galaxy;
        $planet->system = $new_position->system;
        $planet->planet = $new_position->position;
        $planet->destroyed = 0;
        $planet->field_current = 0;
        $planet->planet_type = $planet_type->value;
        $planet->time_last_update = (int)Date::now()->timestamp;

        if ($planet_type === PlanetType::Moon) {
            $this->setupMoonProperties($planet, $debrisAmount, $moonChance, $xFactor, $player);
        } else {
            $is_first_planet = $player->planets->planetCount() == 0;

            $this->setupPlanetProperties($planet, $is_first_planet, $player);
        }

        $planet->save();

        return $this->makeForPlayer($player, $planet->id);
    }

    /**
     * Sets up moon-specific properties using the official OGame formula.
     *
     * Formula: diameter = floor((x + 3 * debris / 100000) ^ 0.5 * 1000) km
     * Where x is a value between 10 and 20 (random if not specified).
     *
     * Note: During moon chance events (e.g., 30% max instead of 20%), only the probability
     * of moon creation increases, not the size.
     *
     * @param Planet $planet
     * @param int $debrisAmount Total resources in debris field (metal + crystal + deuterium)
     * @param int $moonChance Moon chance percentage from the battle (unused for size, kept for future features)
     * @param int|null $xFactor Optional x factor (10-20). If null, random value is used.
     * @param PlayerService|null $player Optional PlayerService to avoid reloading from database
     */
    private function setupMoonProperties(Planet $planet, int $debrisAmount, int $moonChance, int|null $xFactor = null, PlayerService|null $player = null): void
    {
        // Calculate moon diameter using official formula:
        // diameter = floor((x + 3 * debris / 100000) ^ 0.5 * 1000)
        // where x is between 10 and 20 (random if not specified)
        if ($xFactor === null) {
            $x = rand(10, 20);
        } else {
            // Clamp x factor to valid range (10-20)
            $x = max(10, min(20, $xFactor));
        }

        // Apply the official formula
        $diameter = (int)floor(pow($x + (3 * $debrisAmount / 100000), 0.5) * 1000);

        // Cap the maximum diameter at what x=20 with 2M debris would generate (8944 km)
        // This ensures moons remain destructible by Deathstars
        $maxDiameter = (int)floor(pow(20 + (3 * 2000000 / 100000), 0.5) * 1000); // = 8944 km
        $planet->diameter = min($diameter, $maxDiameter);

        // Moon field size is base 1 + General class bonus (+5)
        // Only apply character class bonus if user has selected a class
        $moonFieldsBonus = 0;
        if ($planet->user_id) {
            // Use provided player if available, otherwise load from database
            if (!$player) {
                $player = $this->playerServiceFactory->make($planet->user_id, true);
            }
            if ($player->getUser()->character_class !== null) {
                $characterClassService = app(CharacterClassService::class);
                $moonFieldsBonus = $characterClassService->getAdditionalMoonFields($player->getUser());
            }
        }
        $planet->field_max = 1 + $moonFieldsBonus;

        // Moons start with no resources.
        $planet->metal = 0;
        $planet->crystal = 0;
        $planet->deuterium = 0;
    }

    /**
     * Sets up planet-specific properties.
     * @param Planet $planet
     * @param bool $is_first_planet
     * @param PlayerService|null $player Optional PlayerService to avoid reloading from database
     */
    private function setupPlanetProperties(Planet $planet, bool $is_first_planet = false, PlayerService|null $player = null): void
    {
        // Every location offers the same range of plots. A first base gets the average, so that nobody starts ahead.
        [$minPlots, $maxPlots] = config('climate.building_plots');
        $plots = $is_first_planet ? intdiv($minPlots + $maxPlots, 2) : random_int($minPlots, $maxPlots);

        // Apply the climate and add the Server planet fields bonus setting.
        $climateService = resolve(ClimateService::class);
        $climate = $climateService->forContinent($planet->galaxy);
        $planet->scene = resolve(BaseSceneService::class)->pick($climate);
        $spaceMultiplier = $climateService->multiplier($climate, ClimateEffect::Space);
        $base_fields = (int)round($plots * $spaceMultiplier) + $this->settings->planetFieldsBonus();

        // Apply Discoverer class planet size bonus (+10%)
        // Only apply character class bonus if user has selected a class
        $planetSizeMultiplier = 1.0;
        if ($planet->user_id) {
            // Use provided player if available, otherwise load from database
            if (!$player) {
                $player = $this->playerServiceFactory->make($planet->user_id, true);
            }
            if ($player->getUser()->character_class !== null) {
                $characterClassService = app(CharacterClassService::class);
                $planetSizeMultiplier = $characterClassService->getPlanetSizeBonus($player->getUser());
            }
        }

        $planet->field_max = (int)($base_fields * $planetSizeMultiplier);
        $planet->diameter = (int) (36.14 * $planet->field_max + 5697.23);

        // Starting resources for planets.
        $planet->metal = 500;
        $planet->crystal = 500;
        $planet->deuterium = 0;

        // Set default mine production percentages to 10 (100%).
        $planet->metal_mine_percent = 10;
        $planet->crystal_mine_percent = 10;
        $planet->deuterium_synthesizer_percent = 10;
        $planet->solar_plant_percent = 10;
        $planet->fusion_plant_percent = 10;
        $planet->solar_satellite_percent = 10;
    }
}
