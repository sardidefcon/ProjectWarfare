<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Log;
use OGame\Factories\GameMissionFactory;
use OGame\Factories\PlanetServiceFactory;
use OGame\GameMissions\MissileMission;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\Alliance;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetMission;
use OGame\Models\Highscore;
use OGame\Models\PiratePlatform;
use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use OGame\Models\Resources;
use OGame\Services\BuddyService;
use OGame\Services\CharacterClassService;
use OGame\Services\ClimateService;
use OGame\Services\ContinentMapService;
use OGame\Services\CoordinateDistanceCalculator;
use OGame\Services\CosmeticService;
use OGame\Services\DebrisFieldService;
use OGame\Services\InstallationPlacementService;
use OGame\Services\InstallationService;
use OGame\Services\InterfaceStateService;
use OGame\Services\NewbieProtectionService;
use OGame\Services\PhalanxService;
use OGame\Services\PlanetMoveService;
use OGame\Services\PlanetService;
use OGame\Services\PlatformService;
use OGame\Services\PlayerService;
use OGame\Services\RegionMapService;
use OGame\Services\SettingsService;
use OGame\Services\WorldStateService;

class GalaxyController extends OGameController
{
    /**
     * @var PlayerService
     */
    private PlayerService $playerService;

    /**
     * @var PlanetServiceFactory
     */
    private PlanetServiceFactory $planetServiceFactory;

    /**
     * @var BuddyService
     */
    private BuddyService $buddyService;

    /**
     * @var array<int, PlanetService> Planets of the requested system by position.
     */
    private array $planetsInView = [];

    /**
     * Shows the map of the region of the current base, or of the one in the address.
     *
     * @throws Exception
     */
    public function index(Request $request, PlayerService $player, PlanetServiceFactory $planetServiceFactory, PhalanxService $phalanxService, InterfaceStateService $interface, WorldStateService $world): View
    {
        $coordinates = $player->planets->current()->getPlanetCoordinates();
        $isElsewhere = $request->integer('galaxy') > 0 && $request->integer('system') > 0;

        return view('ingame.base')->with(['page' => 'map', 'screen' => 'region', 'state' => [
            ...$interface->frame(),
            'world' => $world->world(),
            // Players in vacation mode cannot look at the map.
            'region' => $player->isInVacationMode() ? null : $this->regionState(
                $isElsewhere ? $request->integer('galaxy') : $coordinates->galaxy,
                $isElsewhere ? $request->integer('system') : $coordinates->system,
                $player,
                $planetServiceFactory,
                $phalanxService
            ),
        ]]);
    }

    /**
     * Get galaxy table (used for both static and AJAX requests).
     *
     * @param int $galaxy
     * @param int $system
     * @param PlayerService $player
     * @param PlanetServiceFactory $planetServiceFactory
     * @param PhalanxService $phalanxService
     *
     * @return array<mixed>
     * @throws Exception
     */
    public function getGalaxyArray(int $galaxy, int $system, PlayerService $player, PlanetServiceFactory $planetServiceFactory, PhalanxService $phalanxService): array
    {
        $this->playerService = $player;
        $this->planetServiceFactory = $planetServiceFactory;

        $this->planetsInView = $planets = $this->getPlanets($galaxy, $system);

        // Render galaxy rows.
        $galaxy_rows = [];
        $settingsService = resolve(SettingsService::class);
        $positions = $settingsService->positionsPerSystem();
        for ($i = 1; $i <= $positions; $i++) {
            if (!empty($planets[$i])) {
                $galaxy_rows[] = $this->createPlanetRow($galaxy, $system, $i, $planets[$i], $phalanxService);
            } else {
                $galaxy_rows[] = $this->createEmptySpaceRow($galaxy, $system, $i);
            }
        }

        // Add the expedition position with debris field if Discoverer class
        $characterClassService = app(CharacterClassService::class);
        if ($characterClassService->hasExpeditionDebrisFieldsVisible($player->getUser())) {
            $expeditionDebrisRow = $this->createExpeditionDebrisRow($galaxy, $system, $settingsService->expeditionPosition());
            // Only add the row if there's actually debris there
            if ($expeditionDebrisRow['planets'] !== null) {
                $galaxy_rows[] = $expeditionDebrisRow;
            }
        }

        // Wreckage of the battles for a platform, which everyone can see
        $platformRow = $this->createExpeditionDebrisRow($galaxy, $system, $settingsService->platformPosition());
        if ($platformRow['planets'] !== null) {
            $galaxy_rows[] = $platformRow;
        }

        return $galaxy_rows;
    }

    /**
     * Retrieves all planets of a system by position.
     *
     * @return array<int, PlanetService>
     */
    private function getPlanets(int $galaxy, int $system): array
    {
        $planet_list = Planet::where([
            'galaxy' => $galaxy,
            'system' => $system,
            'planet_type' => PlanetType::Planet->value
        ])->get();

        $planets = [];
        foreach ($planet_list as $planet) {
            $planets[$planet->planet] = $this->planetServiceFactory->makeFromModel($planet);
        }

        return $planets;
    }

    /**
     * Creates a row for a planet in the galaxy view.
     *
     * @param int $galaxy
     * @param int $system
     * @param int $position
     * @param PlanetService $planet
     * @param PhalanxService $phalanxService
     * @return array<string, mixed>
     */
    private function createPlanetRow(int $galaxy, int $system, int $position, PlanetService $planet, PhalanxService $phalanxService): array
    {
        $isDestroyed = $planet->isDestroyed();
        $availableMissions = $isDestroyed ? [] : $this->getAvailableMissions($galaxy, $system, $position, $planet);
        $planets_array = $this->createPlanetsArray($planet, $availableMissions);

        $planetPlayer = $planet->getPlayer();

        return [
            'actions' => $isDestroyed ? [] : $this->getPlanetActions($planet, $galaxy, $system, $position, $phalanxService),
            'availableMissions' => [],
            'galaxy' => $galaxy,
            'planets' => $planets_array,
            'player' => $isDestroyed
                ? ['playerId' => 99999, 'playerName' => 'Deep space']
                : ($planetPlayer !== null ? $this->getPlayerInfo($planetPlayer) : []),
            'position' => $position,
            'positionFilters' => '',
            'system' => $system,
            'playerId' => $isDestroyed ? 99999 : $planetPlayer?->getId(),
            'playerName' => $isDestroyed ? 'Deep space' : ($planetPlayer?->getUsername(false) ?? ''),
        ];
    }

    /**
     * Creates an array of planets for the galaxy view.
     *
     * @param PlanetService $planet
     * @param array<int, array<string, string>> $availableMissions
     * @return array<int, mixed>
     */
    private function createPlanetsArray(PlanetService $planet, array $availableMissions): array
    {
        $isDestroyed = $planet->isDestroyed();

        $planets_array = [
            [
                'activity' => $isDestroyed ? null : $this->getPlanetActivityStatus($planet),
                'availableMissions' => $availableMissions,
                'fleet' => [],
                'imageInformation' => $planet->getPlanetBiomeType() . '_' . $planet->getPlanetImageType(),
                'isDestroyed' => $isDestroyed,
                'planetId' => $planet->getPlanetId(),
                'planetName' => $isDestroyed ? __('t_galaxy.planet.destroyed') : $planet->getPlanetName(),
                'playerId' => $isDestroyed ? 99999 : $planet->getPlayer()?->getId(),
                'planetType' => 1,
            ]
        ];

        $debrisField = app(DebrisFieldService::class);
        $debrisFieldExists = $debrisField->loadForCoordinates($planet->getPlanetCoordinates());
        if ($debrisFieldExists && $debrisField->getResources()->any()) {
            $planets_array[] = $this->createDebrisFieldArray($debrisField);
        }

        if ($planet->hasMoon()) {
            $planets_array[] = $this->createMoonArray($planet->moon());
        }

        return $planets_array;
    }

    /**
     * Creates an array for a debris field in the galaxy view.
     *
     * @param DebrisFieldService $debrisField
     * @return array<string, mixed>
     */
    private function createDebrisFieldArray(DebrisFieldService $debrisField): array
    {
        $debrisResources = $debrisField->getResources();

        return [
            'planetId' => 0,
            'planetName' => 'debris_field',
            'imageInformation' => 'debris_1',
            'availableMissions' => [
                [
                    'missionType' => 8,
                    'name' => __('t_ingame.galaxy.mission_harvest'),
                ],
            ],
            'requiredShips' => $debrisField->calculateRequiredRecyclers(),
            'planetType' => 2,
            'resources' => [
                'metal' => [
                    'name' => 'Materials',
                    'amount' => $debrisResources->metal->get(),
                ],
                'crystal' => [
                    'name' => 'Components',
                    'amount' => $debrisResources->crystal->get(),
                ],
                'deuterium' => [
                    'name' => 'Fuel',
                    'amount' => $debrisResources->deuterium->get(),
                ],
            ],
            'recyclePossible' => true,
        ];
    }

    /**
     * Creates an array for a moon in the galaxy view.
     *
     * @param PlanetService $moon
     * @return array<string, mixed>
     */
    private function createMoonArray(PlanetService $moon): array
    {
        $isDestroyed = $moon->isDestroyed();
        $availableMissions = $isDestroyed ? [] : $this->getAvailableMissions(
            $moon->getPlanetCoordinates()->galaxy,
            $moon->getPlanetCoordinates()->system,
            $moon->getPlanetCoordinates()->position,
            $moon
        );

        return [
            'activity' => $isDestroyed ? null : $this->getPlanetActivityStatus($moon),
            'availableMissions' => $availableMissions,
            'fleet' => [],
            // Destroyed moons use the red-border moon_c sprite.
            'imageInformation' => $isDestroyed ? 'moon_c' : 'moon_a',
            'isDestroyed' => $isDestroyed,
            'planetId' => $moon->getPlanetId(),
            'planetName' => $moon->getPlanetName(),
            'playerId' => $isDestroyed ? 99999 : $moon->getPlayer()?->getId(),
            'planetType' => 3,
            'size' => $moon->getPlanetDiameter(),
            'tooltipInfo' => [
                'diameter' => $moon->getPlanetDiameter(),
                'name' => $moon->getPlanetName(),
            ],
        ];
    }

    /**
     * Gets available missions for a planet
     *
     * @param int $galaxy
     * @param int $system
     * @param int $position
     * @param PlanetService $planet
     * @return array<int, mixed>
     */
    private function getAvailableMissions(int $galaxy, int $system, int $position, PlanetService $planet): array
    {
        $this->buddyService = app(BuddyService::class);
        $availableMissions = [];

        // Transport.
        $availableMissions[] = [
            'missionType' => 3,
            'link' => route('fleet.index', ['galaxy' => $galaxy, 'system' => $system, 'position' => $position, 'type' => $planet->getPlanetType()->value, 'mission' => 3]),
            'name' => __('t_ingame.fleet.mission_transport'),
        ];

        $targetPlayer = $planet->getPlayer();
        if ($targetPlayer === null) {
            return $availableMissions;
        }

        if ($targetPlayer->getId() !== $this->playerService->getId()) {
            // Skip aggressive missions (Espionage, Attack) against Legor
            $isLegor = $targetPlayer->getUsername(false) === 'High Command';

            if (!$isLegor) {
                // Espionage (only if foreign planet and not Legor).
                $availableMissions[] = [
                    'missionType' => 6,
                    'canSpy' => true,
                    'reportId' => '',
                    'reportLink' => '',
                    'link' => route('fleet.dispatch.sendfleet', ['galaxy' => $galaxy, 'system' => $system, 'position' => $position, 'type' => $planet->getPlanetType()->value, 'mission' => 6, 'am210' => 1]),
                    'name' => __('t_ingame.fleet.mission_espionage'),
                ];

                // Attack (only if foreign planet and not Legor).
                $availableMissions[] = [
                    'missionType' => 1,
                    'link' => route('fleet.index', ['galaxy' => $galaxy, 'system' => $system, 'position' => $position, 'type' => $planet->getPlanetType()->value, 'mission' => 1]),
                    'name' => __('t_ingame.fleet.mission_attack'),
                ];
            }

            // Check if target player is a buddy or ally member
            $currentUserId = $this->playerService->getUser()->id;
            $targetUserId = $targetPlayer->getUser()->id;

            $isBuddy = $this->buddyService->areBuddies($currentUserId, $targetUserId);

            // ACS Defend (only if target is buddy or ally member).
            if ($isBuddy) {
                $availableMissions[] = [
                    'missionType' => 5,
                    'link' => route('fleet.index', ['galaxy' => $galaxy, 'system' => $system, 'position' => $position, 'type' => $planet->getPlanetType()->value, 'mission' => 5]),
                    'name' => __('t_ingame.fleet.mission_acs_defend'),
                ];
            }

            // Moon destruction (only if planet is a moon).
            if ($planet->isMoon()) {
                $availableMissions[] = [
                    'missionType' => 10,
                    'link' => route('fleet.index', ['galaxy' => $galaxy, 'system' => $system, 'position' => $position, 'type' => $planet->getPlanetType()->value, 'mission' => 10]),
                    'name' => __('t_ingame.fleet.mission_destroy_moon'),
                ];
            }
        } else {
            // Deployment (only if own planet).
            $availableMissions[] = [
                'missionType' => 4,
                'link' => route('fleet.index', ['galaxy' => $galaxy, 'system' => $system, 'position' => $position, 'type' => $planet->getPlanetType()->value, 'mission' => 4]),
                'name' => __('t_ingame.fleet.mission_deploy'),
            ];
        }

        return $availableMissions;
    }

    /**
     * Gets available actions for a planet.
     *
     * @param PlanetService $planet
     * @param int $galaxy
     * @param int $system
     * @param int $position
     * @param PhalanxService $phalanxService
     * @return array<string, bool|int|string>
     */
    private function getPlanetActions(PlanetService $planet, int $galaxy, int $system, int $position, PhalanxService $phalanxService): array
    {
        // Check if the current planet of the player has enough espionage probes and research level
        // to be able to spy on the target planet.
        $canEspionage = $this->playerService->planets->current()->getObjectAmount('espionage_probe') > 0 && $this->playerService->getResearchLevel('espionage_technology') > 0;

        // Check if current planet is a moon with sensor phalanx and target is in range
        // Note: Moons cannot be scanned (OGame rule)
        // Note: Cannot scan own planets
        // Note: Admin planets cannot be scanned
        $can_phalanx = false;
        $phalanx_inactive_reason = '';
        $current_planet = $this->playerService->planets->current();

        // Check if phalanx can be used: must be on moon, target must be planet, not own planet, not admin
        if ($current_planet->isMoon()
            && !$planet->isMoon()
            && $planet->getPlayer()?->getId() !== $this->playerService->getId()
            && !$planet->getPlayer()?->isAdmin()) {
            // All basic checks passed, now check phalanx level and range
            $phalanx_level = $current_planet->getObjectLevel('sensor_phalanx');
            if ($phalanx_level > 0) {
                $target_coordinate = new Coordinate($galaxy, $system, $position);
                $moon_coordinates = $current_planet->getPlanetCoordinates();
                $in_range = $phalanxService->canScanTarget(
                    $moon_coordinates->galaxy,
                    $moon_coordinates->system,
                    $phalanx_level,
                    $target_coordinate
                );

                if ($in_range) {
                    // Check deuterium
                    $has_deuterium = $phalanxService->hasEnoughDeuterium($current_planet->deuterium()->get());
                    if ($has_deuterium) {
                        $can_phalanx = true;
                    } else {
                        $phalanx_inactive_reason = __('t_ingame.galaxy.phalanx_no_deut');
                    }
                }
            }
        }

        // Check if buddy request can be sent:
        // - Must be foreign planet (not own)
        // - Target player must not be admin (can't send requests to admins)
        $canBuddyRequest = $planet->getPlayer()?->getId() !== $this->playerService->getId()
            && !$planet->getPlayer()?->isAdmin();

        // Check if missile attack is possible:
        // - Must be foreign planet (not own)
        // - Target must be within range (missiles = 0 is allowed: the interface shows what is missing)
        $canMissileAttack = false;
        $owner = $planet->getPlayer();
        $isOutOfReach = $owner !== null && ($owner->isInVacationMode() || resolve(NewbieProtectionService::class)->isProtected($owner, $this->playerService));
        $missileFlightTime = 0;

        if ($planet->getPlayer()?->getId() !== $this->playerService->getId()) {
            $currentPlanet = $this->playerService->planets->current();
            $missileRange = $this->playerService->getMissileRange();
            $targetCoordinate = new Coordinate($galaxy, $system, $position);
            $distance = $this->calculateSystemDistance($currentPlanet->getPlanetCoordinates(), $targetCoordinate);

            if ($distance <= $missileRange && !$isOutOfReach) {
                $canMissileAttack = true;
                $missileFlightTime = $this->missileFlightTime($distance);
            }
        }

        return [
            'canBeIgnored' => false,
            'canBuddyRequests' => $canBuddyRequest,
            'canEspionage' => $canEspionage && !$isOutOfReach,
            'canMissileAttack' => $canMissileAttack,
            'canPhalanx' => $can_phalanx || !empty($phalanx_inactive_reason),
            'phalanxActive' => $can_phalanx,
            'phalanxInactive' => !empty($phalanx_inactive_reason),
            'phalanxInactiveReason' => $phalanx_inactive_reason,
            'canSendProbes' => $canEspionage && !$isOutOfReach,
            'canWrite' => false,
            'discoveryUnlocked' => __('t_galaxy.discovery.locked'),
            'missileFlightTime' => $missileFlightTime,
        ];
    }

    /**
     * Gets player information for the galaxy view.
     *
     * @param PlayerService $player
     * @return array<string, mixed>
     */
    private function getPlayerInfo(PlayerService $player): array
    {
        $protection = resolve(NewbieProtectionService::class);

        // Check if this is a foreign player (not self)
        $isForeignPlayer = $player->getId() !== $this->playerService->getId();

        // Check if target player is admin (cannot send buddy requests or ignore admins)
        $isTargetAdmin = $player->isAdmin();
        $canBeContacted = $isForeignPlayer && !$isTargetAdmin && !$player->getUser()->isSimulated();

        // Get player's highscore rank
        /** @var Highscore|null $highscore */
        $highscore = $player->getUser()->highscore;
        $playerRank = $highscore?->general_rank;

        // Calculate which page this player is on in the highscore (100 players per page)
        $highscorePage = $playerRank !== null ? (int)ceil($playerRank / 100) : 1;

        // Get player's alliance information
        $alliance = null;
        $allianceTag = null;
        $allianceName = null;
        $allianceData = null;

        if ($player->getUser()->alliance_id) {
            $alliance = Alliance::with(['highscore', 'members'])->withCount('members')->find($player->getUser()->alliance_id);
            if ($alliance) {
                $allianceTag = $alliance->alliance_tag;
                $allianceName = $alliance->alliance_name;

                // Get member count
                $memberCount = $alliance->members_count;

                // Get highscore rank (default to general rank)
                $highscoreRank = $alliance->highscore->general_rank ?? '?';

                // Calculate which page this alliance is on in the highscore
                $highscorePage = $highscoreRank !== '?' ? (int)ceil($highscoreRank / 100) : 1;

                // Check if current player is in same alliance
                $isAllianceMember = $player->getUser()->alliance_id === $this->playerService->getUser()->alliance_id;

                $allianceData = [
                    'available' => true,
                    'allianceId' => $alliance->id,
                    'allianceTag' => $allianceTag,
                    'allianceName' => $allianceName,
                    'memberCount' => $memberCount,
                    'highscoreLink' => route('highscore.index', ['category' => 2, 'page' => $highscorePage]),
                    'highscoreTitle' => (string)$highscoreRank,
                    'infoPageLink' => route('alliance.index'),
                    'infoPageTitle' => __('t_ingame.galaxy.alliance_page'),
                    // Alliance class not implemented yet
                    'allianceClassName' => null,
                    'allianceClassCss' => null,
                    // Application link - show if alliance is open and player is not in an alliance
                    'applicationLink' => (!$this->playerService->getUser()->alliance_id && $alliance->is_open)
                        ? route('alliance.index', ['alliance_id' => $alliance->id])
                        : null,
                    'applicationTitle' => (!$this->playerService->getUser()->alliance_id && $alliance->is_open)
                        ? __('t_ingame.galaxy.apply')
                        : null,
                ];
            }
        }

        return [
            'look' => resolve(CosmeticService::class)->look($player->getUser()),
            'actions' => [
                'alliance' => $allianceData ?? [
                    'available' => false,
                ],
                'buddies' => [
                    'available' => $canBeContacted,
                    'playerId' => $player->getId(),
                    'link' => 'javascript:void(0);',
                    'title' => __('t_buddies.ui.buddy_request_to_player'),
                    'playerName' => $player->getUsername(false),
                ],
                'ignore' => [
                    'available' => $canBeContacted,
                    'playerId' => $player->getId(),
                    'link' => 'javascript:void(0);',
                    'title' => __('t_buddies.ui.ignore_player_title'),
                    'playerName' => $player->getUsername(false),
                ],
                'support' => [
                    'available' => $isTargetAdmin,
                    'playerId' => $player->getId(),
                    'link' => 'javascript:void(0);', // TODO: Implement proper support contact link when messaging system is ready
                    'title' => __('t_ingame.galaxy.contact_support'),
                    'playerName' => $player->getUsername(false),
                ],
                'highscore' => [
                    'available' => $playerRank !== null,
                    'rank' => $playerRank,
                    'title' => __('t_ingame.galaxy.ranking'),
                    'link' => route('highscore.index', ['category' => 1, 'page' => $highscorePage]),
                ],
                'message' => [
                    'available' => $canBeContacted,
                    'disabledChatBar' => false,
                    'title' => __('t_ingame.highscore.write_message'),
                    'link' => 'javascript:void(0);',
                    'playerId' => $player->getId(),
                ],
            ],
            'playerId' => $player->getId(),
            'playerName' => $player->getUsername(false),
            'isAdmin' => $player->isAdmin(),
            'isInactive' => $player->isInactive(),
            'isLongInactive' => $player->isLongInactive(),
            'isNewbie' => $protection->isProtected($player, $this->playerService),
            'isStrong' => $protection->isAtStake($this->playerService, $player),
            'isOutlaw' => $player->getUser()->isOutlaw(),
            'protection' => $protection->notice($player, $this->playerService),
            'isOnVacation' => $player->isInVacationMode(),
            'absence' => $player->getUser()->absence()?->value,
            'isSimulated' => $player->getUser()->isSimulated() && resolve(SettingsService::class)->simulatedPlayersMarked(),
            'allianceId' => $alliance?->id,
            'allianceTag' => $allianceTag,
            'allianceName' => $allianceName,
            'isAllianceMember' => $alliance !== null && $player->getUser()->alliance_id === $this->playerService->getUser()->alliance_id,

            'isBanned' => $player->isBanned(),
            // Not implemented yet:
            //'isHonorableTarget' => $player->isHonorableTarget(),
        ];
    }

    /**
     * Creates a row for an empty space in the galaxy view.
     *
     * @param int $galaxy
     * @param int $system
     * @param int $position
     * @return array<string, mixed>
     */
    private function createEmptySpaceRow(int $galaxy, int $system, int $position): array
    {
        $has_colonize_ship = $this->playerService->planets->current()->getObjectAmount('colony_ship') > 0;
        $astrophysicsLevel = $this->playerService->getResearchLevel('astrophysics');
        $canFly = $this->playerService->getFleetSlotsInUse() < $this->playerService->getFleetSlotsMax();

        $obstacles = array_keys(array_filter([
            __('t_galaxy.mission.colonize.no_ship') => !$has_colonize_ship,
            __('t_ingame.galaxy.astro_required') => $astrophysicsLevel === 0,
            __('t_ingame.fleet.no_free_slots') => !$canFly,
        ]));

        $canColonize = $has_colonize_ship
            && $astrophysicsLevel > 0
            && $canFly;

        // Check if the current planet already has a pending move.
        $planetMoveService = app(PlanetMoveService::class);
        $activeMove = $planetMoveService->getActiveMoveForPlanet($this->playerService->planets->current());
        $planetMovePossible = $activeMove === null;

        $missions_available = [
            [
                'missionType' => 0,
                'planetMovePossible' => $planetMovePossible,
                'moveAction' => 'prepareMove',
                'moveLink' => route('planetMove.move'),
                'galaxyLink' => route('galaxy.index', ['galaxy' => $galaxy, 'system' => $system]),
                'title' => __('t_ingame.galaxy.relocate_action')
            ],
            [
                'missionType' => 7,
                'link' => $canColonize ? "/fleet?galaxy={$galaxy}&system={$system}&position={$position}&type=1&mission=7" : '#',
                'obstacles' => $obstacles,
            ]
        ];

        return [
            'actions' => [],
            'availableMissions' => $missions_available,
            'galaxy' => $galaxy,
            'planets' => [],
            'player' => [
                'playerId' => 99999,
                'playerName' => __('t_ingame.fleet.deep_space')
            ],
            'playerId' => 99999,
            'playerName' => __('t_ingame.fleet.deep_space'),
            'position' => $position,
            'positionFilters' => 'empty_filter',
            'system' => $system
        ];
    }

    /**
     * Creates a row for the expedition position with debris field if it exists.
     * Only visible to Discoverer class.
     *
     * @param int $galaxy
     * @param int $system
     * @param int $position
     * @return array<string, mixed>
     */
    private function createExpeditionDebrisRow(int $galaxy, int $system, int $position): array
    {
        // Check if there's a debris field at the expedition position
        $debrisField = app(DebrisFieldService::class);
        $debrisFieldExists = $debrisField->loadForCoordinates(new Coordinate($galaxy, $system, $position));

        // For expedition debris, the JavaScript expects 'planets' to be a single debris field object,
        // not an array. This is different from normal positions where 'planets' is an array.
        $debrisFieldObject = null;
        if ($debrisFieldExists && $debrisField->getResources()->any()) {
            $debrisFieldObject = $this->createDebrisFieldArray($debrisField);
        }

        return [
            'actions' => [],
            'availableMissions' => [],
            'galaxy' => $galaxy,
            'planets' => $debrisFieldObject,
            'player' => [
                'playerId' => 99999,
                'playerName' => __('t_ingame.fleet.deep_space')
            ],
            'playerId' => 99999,
            'playerName' => __('t_ingame.fleet.deep_space'),
            'position' => $position,
            'positionFilters' => 'expedition_debris',
            'system' => $system
        ];
    }

    /**
     * Handles AJAX requests for the galaxy view.
     *
     * @param Request $request
     * @param PlayerService $player
     * @param PlanetServiceFactory $planetServiceFactory
     * @param PhalanxService $phalanxService
     * @return JsonResponse
     */
    public function ajax(Request $request, PlayerService $player, PlanetServiceFactory $planetServiceFactory, PhalanxService $phalanxService): JsonResponse
    {
        $this->playerService = $player;
        $this->planetServiceFactory = $planetServiceFactory;

        if ($player->isInVacationMode()) {
            return response()->json([
                'success' => false,
                'error' => __('t_ingame.galaxy.vacation_error'),
            ], 403);
        }

        return response()->json([
            'components' => [],
            'filterSettings' => [],
            'lifeformEnabled' => false,
            'newAjaxToken' => csrf_token(),
            'success' => true,
            'system' => $this->regionState((int)$request->input('galaxy'), (int)$request->input('system'), $player, $planetServiceFactory, $phalanxService),
        ]);
    }

    /**
     * Bases on the chart of a continent.
     */
    public function continent(Request $request, PlayerService $player, ContinentMapService $charts, PlatformService $platforms, InstallationPlacementService $placement, InstallationService $installations, SettingsService $settings): JsonResponse
    {
        if ($player->isInVacationMode()) {
            return response()->json([
                'success' => false,
                'error' => __('t_ingame.galaxy.vacation_error'),
            ], 403);
        }

        $continent = min(max($request->integer('continent'), 1), $settings->numberOfGalaxies());
        $platforms->maintain();
        $placement->maintain();

        return response()->json([
            'success' => true,
            'continent' => $continent,
            'bases' => $charts->bases($continent, $player),
            'platforms' => $platforms->onContinent($continent, $player->getId())->map(fn (PiratePlatform $platform): array => $platforms->describe($platform, $player)),
            'wreckage' => (object)$platforms->wreckage($continent),
            'installations' => $installations->onContinent($continent),
        ]);
    }

    /**
     * Gives resources of a base to the installation of its region.
     */
    public function donate(Request $request, PlayerService $player, InstallationService $installations): JsonResponse
    {
        $request->validate(['installation' => 'required|integer', 'base' => 'required|integer', 'metal' => 'integer|min:0', 'crystal' => 'integer|min:0', 'deuterium' => 'integer|min:0']);
        $offer = new Resources($request->integer('metal'), $request->integer('crystal'), $request->integer('deuterium'), 0);

        try {
            $given = $installations->donate($player, $request->integer('installation'), $request->integer('base'), $offer);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success', 'given' => $given]);
    }

    /**
     * Everything on the map of a region. Coordinates outside the world are brought back to its edge.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    private function regionState(int $galaxy, int $system, PlayerService $player, PlanetServiceFactory $planetServiceFactory, PhalanxService $phalanxService): array
    {
        $planet = $player->planets->current();
        $settingsService = resolve(SettingsService::class);
        $galaxy = min(max($galaxy, 1), $settingsService->numberOfGalaxies());
        $system = min(max($system, 1), $settingsService->systemsPerGalaxy());
        $climateService = resolve(ClimateService::class);
        $climate = $climateService->forContinent($galaxy);
        $temperatures = $climateService->temperatures(new Coordinate($galaxy, $system, 1));
        $platforms = resolve(PlatformService::class);
        $platforms->maintain();
        $platform = $platforms->at(new Coordinate($galaxy, $system, $settingsService->platformPosition()), $player->getId());
        resolve(InstallationPlacementService::class)->maintain();
        $installations = resolve(InstallationService::class);
        $installation = $installations->at($galaxy, $system);
        $galaxyContent = $this->getGalaxyArray($galaxy, $system, $player, $planetServiceFactory, $phalanxService);
        $slotsColonized = $this->calculateColonizedSlots($galaxyContent);

        // Check if current planet is a moon with sensor phalanx
        $can_system_phalanx = false;
        if ($planet->isMoon()) {
            $phalanx_level = $planet->getObjectLevel('sensor_phalanx');
            $can_system_phalanx = $phalanx_level > 0;
        }

        $usedFleetSlots = $player->getFleetSlotsInUse();
        $maximumFleetSlots = $player->getFleetSlotsMax();

        return [
            'reservedPositions' => $this->getReservedPositions($galaxy, $system),
            'availableMissiles' => $planet->getObjectAmount('interplanetary_missile'),
            'availablePathfinders' => $planet->getObjectAmount('pathfinder'),
            'availableProbes' => $planet->getObjectAmount('espionage_probe'),
            'availableRecyclers' => $planet->getObjectAmount('recycler'),
            'canColonize' => $player->getResearchLevel('astrophysics') > 0,
            'canExpedition' => true,
            'canFly' => $usedFleetSlots < $maximumFleetSlots,
            'canSendSystemDiscovery' => true,
            'canSwitchGalaxy' => true,
            'canSystemEspionage' => false,
            'canSystemPhalanx' => $can_system_phalanx,
            'currentPlanetId' => $planet->getPlanetId(),
            'deuteriumInDebris' => true,
            'climate' => __('t_galaxy.climate.summary', [
                'name' => $climate->getName(),
                'min' => $temperatures['min'],
                'max' => $temperatures['max'],
                'effects' => $climateService->summary($climate),
            ]),
            'galaxy' => $galaxy,
            'system' => $system,
            'galaxyContent' => $galaxyContent,
            'platform' => $platform === null ? null : $platforms->describe($platform, $player),
            'offshore' => resolve(RegionMapService::class)->platform($climate),
            'installation' => $installation === null ? null : $installations->describe($installation),
            'map' => resolve(RegionMapService::class)->build(
                $climate,
                $this->planetsInView,
                $player,
                $settingsService->positionsPerSystem(),
                $installation
            ),
            'hasAdmiral' => $player->hasAdmiral(),
            'hasBirthdayPlanet' => false,
            'isOutlaw' => false,
            'maximumFleetSlots' => $maximumFleetSlots,
            'playerId' => $player->getId(),
            'settingsProbeCount' => 3,
            'showOutlawWarning' => true,
            'slotsColonized' => $slotsColonized,
            'switchGalaxyDeuteriumCosts' => 10,
            'toGalaxyLink' => route('galaxy.index', ['galaxy' => $galaxy, 'system' => $system]),
            'usedFleetSlots' => $usedFleetSlots,
        ];
    }

    /**
     * Get the activity status of the planet based on the last update time.
     *
     * @param PlanetService $planet
     * @return array{
     *     idleTime: int|null,
     *     showActivity: int|bool,
     *     showMinutes: bool
     * }
     */
    private function getPlanetActivityStatus(PlanetService $planet): array
    {
        $lastActivity = $planet->getMinutesSinceLastUpdate();

        $result = [
            'showMinutes' => true, // TODO need to use the player option (Detailed activity display)
        ];

        if ($lastActivity > 60) {
            $result['idleTime'] = null;
            $result['showActivity'] = false;
        } elseif ($lastActivity >= 15) {
            $result['idleTime'] = $lastActivity;
            $result['showActivity'] = 60;
        } else {
            $result['idleTime'] = null;
            $result['showActivity'] = 15;
        }

        return $result;
    }

    /**
     * Calculate the number of colonized slots in the galaxy.
     *
     * @param array<int, array<string, mixed>> $galaxyContent
     * @return int
     */
    private function calculateColonizedSlots(array $galaxyContent): int
    {
        $slotsColonized = 0;

        foreach ($galaxyContent as $record) {
            if (!empty($record['planets'])) {
                $activePlanets = array_filter($record['planets'], function ($planet) {
                    return empty($planet['isDestroyed']) && !empty($planet['playerId']);
                });
                $slotsColonized += count($activePlanets);
            }
        }

        return $slotsColonized;
    }

    /**
     * Get reserved positions for a galaxy+system (positions with pending planet moves).
     *
     * @param int $galaxy
     * @param int $system
     * @return array<int, array<string, mixed>>
     */
    private function getReservedPositions(int $galaxy, int $system): array
    {
        $planetMoveService = app(PlanetMoveService::class);
        $activeMoves = $planetMoveService->getActiveMovesForSystem($galaxy, $system);

        $reserved = [];
        foreach ($activeMoves as $move) {
            $planet = Planet::find($move->planet_id);
            $reserved[$move->target_position] = [
                'isReserved' => true,
                'user_id' => $planet?->user_id,
                'cooldown' => max(0, $move->time_arrive - time()),
            ];
        }

        return $reserved;
    }

    /**
     * Handles missile attack submission.
     *
     * @param Request $request
     * @param PlayerService $player
     * @param PlanetServiceFactory $planetServiceFactory
     * @return JsonResponse
     */
    public function missileAttack(Request $request, PlayerService $player, PlanetServiceFactory $planetServiceFactory): JsonResponse
    {
        $this->playerService = $player;
        $this->planetServiceFactory = $planetServiceFactory;

        // Validate input
        $validated = $request->validate([
            'galaxy' => 'required|integer|min:1',
            'system' => 'required|integer|min:1',
            'position' => 'required|integer|min:1|max:' . resolve(SettingsService::class)->positionsPerSystem(),
            'type' => 'required|integer',
            'missile_count' => 'required|integer|min:0',
            'target_priority' => 'required|integer|min:0|max:9',
        ]);

        $galaxy = $validated['galaxy'];
        $system = $validated['system'];
        $position = $validated['position'];
        $type = $validated['type'];
        $missileCount = $validated['missile_count'];
        $targetPriority = $validated['target_priority'];

        // Get current planet
        $currentPlanet = $player->planets->current();

        // Check if player has enough missiles
        $availableMissiles = $currentPlanet->getObjectAmount('interplanetary_missile');
        if ($missileCount === 0 || $availableMissiles === 0) {
            return response()->json([
                'success' => false,
                'error' => __('t_ingame.galaxy.insufficient_range'),
                'close_overlay' => true,
            ], 400);
        }
        if ($missileCount > $availableMissiles) {
            return response()->json([
                'success' => false,
                'error' => __('t_ingame.galaxy.not_enough_missiles'),
            ], 400);
        }

        // Load target planet
        $targetCoordinate = new Coordinate($galaxy, $system, $position);
        $targetPlanetType = PlanetType::from($type);
        $targetPlanet = $planetServiceFactory->makeForCoordinate($targetCoordinate, true, $targetPlanetType);

        if ($targetPlanet === null) {
            return response()->json([
                'success' => false,
                'error' => __('Target planet does not exist'),
            ], 400);
        }

        // The same rules as for fleets: whose base it is, whether they are on vacation and how far it is.
        $possible = GameMissionFactory::getMissionById(MissileMission::getTypeId(), [])->isMissionPossible($currentPlanet, $targetCoordinate, $targetPlanetType, new UnitCollection());
        if (!$possible->possible) {
            return response()->json([
                'success' => false,
                'error' => $possible->error ?: __('You cannot attack your own planet'),
            ], 400);
        }

        $distance = $this->calculateSystemDistance($currentPlanet->getPlanetCoordinates(), $targetCoordinate);
        $flightTime = $this->missileFlightTime($distance);

        // Create fleet mission
        $mission = new FleetMission();
        $mission->user_id = $player->getId();
        $mission->planet_id_from = $currentPlanet->getPlanetId();
        $mission->planet_id_to = $targetPlanet->getPlanetId();
        $mission->galaxy_from = $currentPlanet->getPlanetCoordinates()->galaxy;
        $mission->system_from = $currentPlanet->getPlanetCoordinates()->system;
        $mission->position_from = $currentPlanet->getPlanetCoordinates()->position;
        $mission->galaxy_to = $galaxy;
        $mission->system_to = $system;
        $mission->position_to = $position;
        $mission->type_from = $currentPlanet->getPlanetType()->value;
        $mission->type_to = $type;
        $mission->mission_type = 10; // Missile attack mission
        $mission->time_departure = time();
        $mission->time_arrival = time() + $flightTime;
        $mission->canceled = 0;
        $mission->processed = 0;

        // Store missile count and priority in dedicated columns
        $mission->interplanetary_missile = $missileCount;
        $mission->target_priority = $targetPriority;

        // Save mission
        $mission->save();

        if ($targetPlanet->getPlayer() !== null && !$targetPlanet->isDestroyed()) {
            resolve(NewbieProtectionService::class)->attacked($player, $targetPlanet->getPlayer());
        }

        // Remove missiles from planet
        $currentPlanet->removeUnit('interplanetary_missile', $missileCount);
        $currentPlanet->save();

        Log::info('Missile Attack Launched', [
            'player_id' => $player->getId(),
            'mission_id' => $mission->id,
            'from' => $currentPlanet->getPlanetCoordinates()->asString(),
            'to' => "$galaxy:$system:$position",
            'missile_count' => $missileCount,
            'target_priority' => $targetPriority,
            'flight_time' => $flightTime,
        ]);

        return response()->json([
            'success' => true,
            'message' => __('Missiles launched successfully!'),
            'mission_id' => $mission->id,
            'arrival_time' => $mission->time_arrival,
        ]);
    }

    /**
     * Seconds that missiles need to reach a target, by the number of regions in between.
     */
    private function missileFlightTime(int $distance): int
    {
        return 30 + 60 * $distance;
    }

    /**
     * Calculate distance in systems between two coordinates.
     *
     * @param Coordinate $from
     * @param Coordinate $to
     * @return int
     */
    private function calculateSystemDistance(Coordinate $from, Coordinate $to): int
    {
        // In the same galaxy and system = 0 distance
        if ($from->galaxy === $to->galaxy && $from->system === $to->system) {
            return 0;
        }

        // Different galaxy = not allowed (missiles can't cross galaxies)
        if ($from->galaxy !== $to->galaxy) {
            return PHP_INT_MAX; // Return very large number to make it out of range
        }

        // Same galaxy, different system (the galaxy wraps around)
        return resolve(CoordinateDistanceCalculator::class)->getSystemDistance($from->system, $to->system);
    }
}
