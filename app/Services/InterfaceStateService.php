<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use OGame\Enums\FleetMissionStatus;
use OGame\Enums\Officer;
use OGame\Factories\PlanetServiceFactory;
use OGame\GameObjects\Models\Abstracts\GameObject;
use OGame\GameObjects\Models\Enums\GameObjectType;
use OGame\GameObjects\Models\UnitObject;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetMission;
use OGame\Models\Highscore;
use OGame\Models\PiratePlatform;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\ViewModels\Queue\BuildingQueueViewModel;
use OGame\ViewModels\Queue\ResearchQueueViewModel;
use OGame\ViewModels\Queue\UnitQueueViewModel;

/**
 * Describes the game to the interface as plain data.
 *
 * The interface draws everything from this: frame() is what surrounds every page (top bar,
 * navigation and operations) and base() adds what can be done at the current base. All rules
 * stay on the server, the interface only shows the outcome.
 */
class InterfaceStateService
{
    /**
     * Objects per section of the interface, in the order they are shown.
     */
    public const array GROUPS = [
        'industry' => ['metal_mine', 'crystal_mine', 'deuterium_synthesizer', 'solar_plant', 'fusion_plant', 'metal_store', 'crystal_store', 'deuterium_store'],
        'harbor' => ['robot_factory', 'shipyard', 'research_lab', 'space_dock', 'missile_silo', 'alliance_depot', 'terraformer', 'nano_factory', 'lunar_base', 'sensor_phalanx', 'jump_gate'],
        'warships' => ['light_fighter', 'heavy_fighter', 'cruiser', 'battle_ship', 'battlecruiser', 'bomber', 'destroyer', 'reaper', 'deathstar'],
        'support' => ['small_cargo', 'large_cargo', 'colony_ship', 'recycler', 'espionage_probe', 'pathfinder', 'solar_satellite', 'crawler'],
        'defenses' => ['rocket_launcher', 'light_laser', 'heavy_laser', 'gauss_cannon', 'ion_cannon', 'plasma_turret', 'small_shield_dome', 'large_shield_dome', 'anti_ballistic_missile', 'interplanetary_missile'],
        'combat' => ['weapon_technology', 'shielding_technology', 'armor_technology', 'laser_technology', 'ion_technology', 'graviton_technology'],
        'fleet' => ['combustion_drive', 'impulse_drive', 'hyperspace_drive', 'hyperspace_technology'],
        'economy' => ['energy_technology', 'plasma_technology', 'astrophysics', 'intergalactic_research_network'],
        'command' => ['computer_technology', 'espionage_technology'],
    ];

    /**
     * Buildings that need the full electricity output instead of the unused part.
     */
    private const array USES_TOTAL_ENERGY = ['terraformer', 'space_dock'];

    public function __construct(
        private PlayerService $player,
        private BuildingQueueService $buildingQueue,
        private ResearchQueueService $researchQueue,
        private UnitQueueService $unitQueue,
        private FleetMissionService $fleetMissions,
        private HalvingService $halving,
        private BaseSceneService $scenes,
        private MessageService $messages,
        private ChatService $chat,
        private BuddyService $buddies,
        private HighscoreService $highscores,
        private PlanetMoveService $planetMoves,
        private PlanetServiceFactory $planetFactory,
        private SettingsService $settings,
        private AllianceService $alliances,
        private ItemService $items,
        private OfficerService $officers,
        private StoryStateService $story,
        private CharacterClassService $classes,
        private MissionStateService $missions,
        private SeasonStateService $season,
        private CosmeticService $cosmetics,
        private BoosterService $boosters,
        private EmailConfirmationService $confirmation,
    ) {
    }

    /**
     * What surrounds every page: resources, bases and operations.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function frame(): array
    {
        $planet = $this->player->planets->current();
        $drill = $this->story->drillFleet();

        return [
            'now' => (int)Date::now()->timestamp,
            'token' => csrf_token(),
            'player' => $this->playerState(),
            'attackBlock' => $this->settings->attackBlockActive() ? $this->settings->attackBlockUntil() : null,
            'counts' => [
                'messages' => $this->messages->getUnreadMessagesCount(),
                'chat' => $this->chat->getTotalUnreadMessageCount($this->player->getId()),
                'buddies' => $this->buddies->getUnreadRequestsCount($this->player->getId()),
                'applications' => $this->alliances->getApplicationCountFor($this->player->getUser()),
            ],
            'base' => $this->currentBaseState($planet),
            'bases' => $this->basesState($planet),
            'resources' => $this->resourcesState($planet),
            'queues' => $this->queuesState($planet),
            'fleets' => $drill === null ? $this->fleetsState() : [...$this->fleetsState(), $drill],
            'fleetSlots' => ['used' => $this->player->getFleetSlotsInUse(), 'max' => $this->player->getFleetSlotsMax()],
            'underAttack' => $drill !== null || $this->fleetMissions->currentPlayerUnderAttack(),
            'story' => $this->story->summary(),
            'missionsReady' => $this->missions->ready(),
            'season' => $this->season->summary(),
        ];
    }

    /**
     * The figures of a base next to those of the others: resources, plots, buildings and units.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function baseReport(PlanetService $planet): array
    {
        $queues = $this->queuesState($planet);
        $blocked = $this->blockedState($planet)['build'];

        $coming = [];
        foreach ($queues['units'] as $order) {
            $coming[$order['object']] = ($coming[$order['object']] ?? 0) + $order['amount'];
        }

        $objects = [];
        foreach (array_diff_key(self::GROUPS, array_flip(['combat', 'fleet', 'economy', 'command'])) as $machineNames) {
            foreach ($machineNames as $machineName) {
                if (!ObjectService::objectValidPlanetType($machineName, $planet) || ($machineName === 'crawler' && $planet->isMoon())) {
                    continue;
                }

                $object = ObjectService::getObjectByMachineName($machineName);
                $objects[$machineName] = match ($object->type) {
                    GameObjectType::Building, GameObjectType::Station => $this->buildingReport($object, $planet, $queues['build'], $blocked),
                    default => ['amount' => $planet->getObjectAmount($machineName), 'coming' => $coming[$machineName] ?? 0],
                };
            }
        }

        return [
            ...$this->baseSummary($planet),
            'current' => $planet->getPlanetId() === $this->player->planets->current()->getPlanetId(),
            'resources' => $this->resourcesState($planet),
            'plots' => ['used' => $planet->getBuildingCount(), 'max' => $planet->getPlanetFieldMax()],
            'orders' => [
                'build' => $queues['build'][0] ?? null,
                'units' => $queues['units'][0] ?? null,
            ],
            'objects' => $objects,
        ];
    }

    /**
     * Level of a building, the one it will have after its orders, and whether the next one can be ordered now.
     *
     * @param array<int, array<string, mixed>> $queue
     * @return array{level: int, target: int, can: bool}
     * @throws Exception
     */
    private function buildingReport(GameObject $object, PlanetService $planet, array $queue, string|null $blocked): array
    {
        $level = $planet->getObjectLevel($object->machine_name);
        $next = $this->nextLevel($object, $level, $queue);

        return [
            'level' => $level,
            'target' => $next - 1,
            'can' => $blocked === null
                && $this->buildingBlockedBy($object, $planet, $queue) === null
                && ObjectService::objectRequirementsMetWithQueue($object->machine_name, $next, $planet)
                && $planet->hasResources(ObjectService::getObjectRawPrice($object->machine_name, $next), in_array($object->machine_name, self::USES_TOTAL_ENERGY)),
        ];
    }

    /**
     * Everything on the screens of a base: the frame plus its scenes and what can be built.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function base(): array
    {
        $planet = $this->player->planets->current();
        $state = $this->frame();

        $state['scenes'] = $planet->isPlanet() ? [
            'industry' => $this->scenes->scene($planet, 'resources'),
            'harbor' => $this->scenes->scene($planet, 'facilities'),
            'defenses' => $this->scenes->scene($planet, 'defenses'),
        ] : [];
        $state['objects'] = $this->objectsState($planet, $state['queues']);
        $state['wreck'] = $this->wreckState($planet);
        $state['cargo'] = $this->player->hasCommander() ? $this->cargoState() : [];

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    private function playerState(): array
    {
        $playerId = $this->player->getId();
        $class = $this->player->getUser()->getCharacterClassEnum();
        $rankIsHidden = $this->player->isAdmin() && !$this->highscores->isAdminVisibleInHighscore();

        return [
            'id' => $playerId,
            'name' => $this->player->getUsername(false),
            'look' => $this->cosmetics->look($this->player->getUser()),
            'wardrobe' => $this->season->wardrobe(),
            'class' => $class?->getName(),
            'classChangeUntil' => $this->classes->freeChangeUntil($this->player->getUser()),
            // Until when they can play without confirming their email address.
            'confirmEmailBy' => $this->confirmation->deadline($this->player->getUser()),
            'influence' => $this->player->getDarkMatter(),
            'merits' => (int)User::whereKey($playerId)->value('merits'),
            'chiefOfStaff' => $this->player->hasCommander(),
            'officers' => array_map(fn (Officer $officer): array => [
                'key' => $officer->value,
                'name' => $officer->getName(),
                'until' => $this->officers->activeUntil($playerId, $officer),
            ], Officer::cases()),
            'items' => $this->itemsState(),
            'vacation' => $this->player->isInVacationMode(),
            'points' => Cache::remember("player-points-{$playerId}", now()->addMinutes(5), fn (): int => (int)(Highscore::where('player_id', $playerId)->first()->general ?? 0)),
            'rank' => $rankIsHidden ? null : Cache::remember("player-rank-{$playerId}", now()->addMinutes(5), fn (): int => $this->highscores->getHighscorePlayerRank($this->player)),
            'maxBases' => $this->player->getMaxPlanetAmount(),
        ];
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    private function currentBaseState(PlanetService $planet): array
    {
        $move = $this->planetMoves->getActiveMoveForPlanet($planet);

        return [
            ...$this->baseSummary($planet),
            'climateEffects' => $planet->isPlanet() ? resolve(ClimateService::class)->summary($planet->getClimate()) : '',
            'plots' => ['used' => $planet->getBuildingCount(), 'max' => $planet->getPlanetFieldMax()],
            'temperature' => [$planet->getPlanetTempMin(), $planet->getPlanetTempMax()],
            'move' => $move === null ? null : [
                'target' => "{$move->target_galaxy}:{$move->target_system}:{$move->target_position}",
                'end' => $move->time_arrive,
            ],
        ];
    }

    /**
     * All bases of the player, each one followed by its outpost.
     *
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    private function basesState(PlanetService $current): array
    {
        $bases = [];
        foreach ($this->player->planets->allPlanets() as $planet) {
            foreach ($planet->hasMoon() ? [$planet, $planet->moon()] : [$planet] as $base) {
                $building = $this->buildingQueue->retrieveQueue($base)->getCurrentlyBuildingFromQueue();

                $bases[] = [
                    ...$this->baseSummary($base),
                    'current' => $base->getPlanetId() === $current->getPlanetId(),
                    'stock' => [floor($base->metal()->get()), floor($base->crystal()->get()), floor($base->deuterium()->get())],
                    'building' => $building === null ? null : ['name' => $building->object->title, 'level' => $building->level_target, 'end' => $this->endOf($building->time_countdown)],
                    'wreck' => $this->hasWreckage($base),
                ];
            }
        }

        return $bases;
    }

    /**
     * @return array<string, mixed>
     */
    private function baseSummary(PlanetService $planet): array
    {
        return [
            'id' => $planet->getPlanetId(),
            'name' => $planet->getPlanetName(),
            'coordinates' => $planet->getPlanetCoordinates()->asString(),
            'outpost' => $planet->isMoon(),
            'climate' => $planet->isMoon() ? __('t_interface.outpost') : $planet->getClimate()->getName(),
            'image' => $planet->isMoon()
                ? '/img/headers/facilities/moon_' . (((int)$planet->getPlanetImageType() - 1) % 5 + 1) . '_41_42_43.jpg'
                : $this->scenes->thumbnail($planet),
        ];
    }

    /**
     * Wreckage near a base only matters to the player if it has a Dry Dock to repair it.
     */
    private function hasWreckage(PlanetService $planet): bool
    {
        if ($planet->getObjectLevel('space_dock') < 1) {
            return false;
        }

        $wreckField = new WreckFieldService($this->player, $this->settings);

        return $wreckField->loadActiveOrBlockedForCoordinates($planet->getPlanetCoordinates())
            && ($wreckField->getWreckField()?->getTotalShips() ?? 0) > 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function resourcesState(PlanetService $planet): array
    {
        return [
            'stock' => [$planet->metal()->get(), $planet->crystal()->get(), $planet->deuterium()->get()],
            'perHour' => [$planet->getMetalProductionPerHour(), $planet->getCrystalProductionPerHour(), $planet->getDeuteriumProductionPerHour()],
            'storage' => [$planet->metalStorage()->get(), $planet->crystalStorage()->get(), $planet->deuteriumStorage()->get()],
            'energy' => [
                'free' => $planet->energy()->get(),
                'produced' => $planet->energyProduction()->get(),
                'used' => $planet->energyConsumption()->get(),
                'factor' => $planet->getResourceProductionFactor(),
            ],
        ];
    }

    /**
     * Items of the shop that are waiting to be used, the smallest first.
     *
     * @return array<int, array{item: string, quality: string, queue: string|null, name: string, minutes: int|null, amount: int}>
     */
    private function itemsState(): array
    {
        $items = [];
        $owned = $this->items->owned($this->player->getId());
        $planetId = $this->player->planets->current()->getPlanetId();
        foreach (config('staff.items') as $item => $type) {
            // Only what shortens an order belongs to a queue.
            $queue = ['building' => 'build', 'unit' => 'units', 'research' => 'research'][$type] ?? null;
            foreach (['bronze', 'silver', 'gold'] as $quality) {
                if (isset($owned[$item][$quality])) {
                    $figures = $this->items->figures($item, $quality);
                    $items[] = [
                        'item' => $item,
                        'quality' => $quality,
                        'queue' => $queue,
                        'name' => __("t_resources.{$item}.title"),
                        'use' => __("t_interface.staff.items.{$item}"),
                        'minutes' => $figures['minutes'] ?? null,
                        'percent' => $figures['percent'] ?? null,
                        'days' => $figures['days'] ?? null,
                        // What already works on the same resource at this base.
                        'active' => $this->items->isBooster($item) ? $this->boosters->active($planetId, $type) : null,
                        'amount' => $owned[$item][$quality],
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * What a cargo ship can carry, so that the Chief of Staff can tell how many an order needs.
     *
     * @return array<int, array{object: string, name: string, capacity: int}>
     */
    private function cargoState(): array
    {
        return array_map(function (string $machineName): array {
            $ship = ObjectService::getShipObjectByMachineName($machineName);

            return ['object' => $machineName, 'name' => $ship->title, 'capacity' => (int)$ship->properties->capacity->calculate($this->player)->totalValue];
        }, ['small_cargo', 'large_cargo']);
    }

    /**
     * @return array{build: array<int, array<string, mixed>>, research: array<int, array<string, mixed>>, units: array<int, array<string, mixed>>}
     * @throws Exception
     */
    private function queuesState(PlanetService $planet): array
    {
        $build = [];
        foreach ($this->buildingQueue->retrieveQueue($planet)->queue as $item) {
            $build[] = $this->queueItem($item, (bool)$item->building, 'building') + [
                'level' => $item->level_target,
                'downgrade' => $item->is_downgrade,
                'halved' => $item->dm_halved,
            ];
        }

        $research = [];
        foreach ($this->researchQueue->retrieveQueue($planet)->queue as $item) {
            $research[] = $this->queueItem($item, (bool)$item->building, 'research') + [
                'level' => $item->level_target,
                'base' => $item->planet->getPlanetName(),
            ];
        }
        // Waiting items have no start time yet and would come before the active one.
        usort($research, fn (array $a, array $b): int => [$b['active'], $a['id']] <=> [$a['active'], $b['id']]);

        $units = [];
        foreach ($this->unitQueue->retrieveQueue($planet)->queue as $index => $item) {
            // Orders are built one after another.
            $units[] = $this->queueItem($item, $index === 0, 'unit') + [
                'amount' => $item->object_amount_remaining,
                'nextUnit' => $this->endOf($item->time_countdown_object_next),
                'halved' => $item->dm_halved,
            ];
        }

        return ['build' => $build, 'research' => $research, 'units' => $units];
    }

    /**
     * @return array<string, mixed>
     */
    private function queueItem(BuildingQueueViewModel|ResearchQueueViewModel|UnitQueueViewModel $item, bool $active, string $type): array
    {
        return [
            'id' => $item->id,
            'object' => $item->object->machine_name,
            'objectId' => $item->object->id,
            'name' => $item->object->title,
            'active' => $active,
            'end' => $active || $type === 'unit' ? $this->endOf($item->time_countdown) : null,
            'duration' => $item->time_total,
            'influence' => $active ? $this->halving->calculateHalvingCost($item->time_countdown, $type, $this->player->getUser()) : null,
        ];
    }

    /**
     * Fleets that matter to the player: their own and the ones on their way to their bases.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fleetsState(): array
    {
        $fleets = [];
        $now = (int)Date::now()->timestamp;

        foreach ($this->fleetMissions->getActiveFleetMissionsForCurrentPlayer() as $mission) {
            $status = FleetMissionStatus::forMission($mission, $this->player);
            $holding = $mission->time_holding ?? 0;
            $isReturning = !empty($mission->parent_id);

            // Joint defenses store the end of their stay as arrival, all other missions the arrival itself.
            $arrival = $mission->mission_type === 5 ? $mission->time_arrival - $holding : $mission->time_arrival;
            $isHolding = $holding > 0 && $arrival <= $now;

            $isOwn = $status === FleetMissionStatus::Friendly;
            $travel = $arrival - $mission->time_departure;
            $isTransfer = $mission->mission_type === 4 && $mission->planet_id_from === $mission->planet_id_to;

            $fleets[] = [
                'id' => $mission->id,
                'mission' => $this->fleetMissions->missionTypeToLabel($mission->mission_type),
                'type' => $mission->mission_type,
                'status' => $status->value,
                'returning' => $isReturning,
                'holding' => $isHolding,
                'from' => $this->fleetPlace($mission, 'from'),
                'to' => $this->fleetPlace($mission, 'to'),
                'start' => $isHolding ? $arrival : $mission->time_departure,
                'end' => $isHolding ? $arrival + $holding : $arrival,
                'home' => $isOwn && !$isReturning && $this->fleetMissions->missionHasReturnMission($mission->mission_type) ? $arrival + $holding + $travel : null,
                'units' => $isOwn ? $this->fleetUnits($mission) : null,
                'unitCount' => $this->fleetMissions->getFleetUnitCount($mission),
                'cargo' => $isOwn ? $this->amounts($this->fleetMissions->getResources($mission)) : null,
                'recallable' => $isOwn && !$isReturning && $mission->mission_type !== 10 && !$isTransfer && (!$isHolding || $mission->mission_type === 5),
                'joint' => $mission->union_id,
                'canInvite' => $isOwn && !$isReturning && in_array($mission->mission_type, [1, 2]) && $mission->type_to !== PlanetType::Platform->value && $this->settings->allianceCombatSystemOn(),
            ];
        }

        usort($fleets, fn (array $a, array $b): int => $a['end'] <=> $b['end']);

        return $fleets;
    }

    /**
     * @param 'from'|'to' $side
     * @return array{name: string|null, coordinates: string, type: int}
     */
    private function fleetPlace(FleetMission $mission, string $side): array
    {
        $planetId = $mission->{"planet_id_{$side}"};
        $planet = $planetId !== null ? $this->planetFactory->make($planetId) : null;

        return [
            'name' => $mission->{"type_{$side}"} === PlanetType::Platform->value ? $this->platformName($mission) : $planet?->getPlanetName(),
            'coordinates' => $planet?->getPlanetCoordinates()->asString()
                ?? implode(':', [$mission->{"galaxy_{$side}"}, $mission->{"system_{$side}"}, $mission->{"position_{$side}"}]),
            'type' => $mission->{"type_{$side}"},
        ];
    }

    private function platformName(FleetMission $mission): string
    {
        $level = PiratePlatform::whereKey($mission->platform_id)->value('level');

        return $level === null ? __('t_interface.platforms.platform') : __('t_interface.platforms.name', ['level' => $level]);
    }

    /**
     * @return array<int, array{object: string, name: string, amount: int}>
     */
    private function fleetUnits(FleetMission $mission): array
    {
        $units = [];
        foreach ($this->fleetMissions->getFleetUnits($mission)->units as $unit) {
            $units[] = ['object' => $unit->unitObject->machine_name, 'name' => $unit->unitObject->title, 'amount' => $unit->amount];
        }

        return $units;
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $queues
     * @return array<string, array<string, mixed>>
     * @throws Exception
     */
    private function objectsState(PlanetService $planet, array $queues): array
    {
        $blocked = $this->blockedState($planet);

        $objects = [];
        foreach (self::GROUPS as $group => $machineNames) {
            foreach ($machineNames as $machineName) {
                $object = ObjectService::getObjectByMachineName($machineName);

                // Objects that belong to another type of base would only be noise.
                if (!ObjectService::objectValidPlanetType($machineName, $planet) || ($machineName === 'crawler' && $planet->isMoon())) {
                    continue;
                }

                $objects[$machineName] = [
                    'id' => $object->id,
                    'group' => $group,
                    'name' => $object->title,
                    'description' => $object->description,
                    ...match ($object->type) {
                        GameObjectType::Building, GameObjectType::Station => $this->buildingState($object, $planet, $queues, $blocked['build']),
                        GameObjectType::Research => $this->researchState($object, $planet, $queues, $blocked['research']),
                        default => $this->unitState($object, $planet, $blocked['units']),
                    },
                    'requires' => $this->requirements($object, $planet),
                ];
            }
        }

        return $objects;
    }

    /**
     * Why nothing at all can be built, researched or produced right now.
     *
     * @return array{build: string|null, research: string|null, units: string|null}
     * @throws Exception
     */
    private function blockedState(PlanetService $planet): array
    {
        if ($this->player->isInVacationMode()) {
            return ['build' => 'vacation', 'research' => 'vacation', 'units' => 'vacation'];
        }

        $slots = $this->player->getQueueSlots();
        $full = $this->player->hasCommander() ? 'queue_full' : 'needs_chief';

        return [
            'build' => $this->buildingQueue->retrieveQueue($planet)->isQueueFull($slots) ? $full : null,
            'research' => match (true) {
                $this->player->isBuildingObject('research_lab') => 'lab_upgrading',
                $this->researchQueue->retrieveQueue($planet)->isQueueFull($slots) => $full,
                default => null,
            },
            'units' => $planet->isBuildingObject('shipyard') || $planet->isBuildingObject('nano_factory') ? 'yard_upgrading' : null,
        ];
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $queues
     * @return array<string, mixed>
     * @throws Exception
     */
    private function buildingState(GameObject $object, PlanetService $planet, array $queues, string|null $blocked): array
    {
        $level = $planet->getObjectLevel($object->machine_name);
        $target = $this->nextLevel($object, $level, $queues['build']);

        return [
            'kind' => 'building',
            'level' => $level,
            'target' => $target,
            'price' => $this->amounts(ObjectService::getObjectRawPrice($object->machine_name, $target)),
            'totalEnergy' => in_array($object->machine_name, self::USES_TOTAL_ENERGY),
            'time' => $planet->getBuildingConstructionTime($object->machine_name, $target),
            'ready' => ObjectService::objectRequirementsMetWithQueue($object->machine_name, $target, $planet),
            'blocked' => $blocked ?? $this->buildingBlockedBy($object, $planet, $queues['build']),
            'effects' => $this->effects($object, $planet, $target - 1),
            'downgrade' => $this->downgradeState($object, $planet, $target - 1),
        ];
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $queues
     * @return array<string, mixed>
     * @throws Exception
     */
    private function researchState(GameObject $object, PlanetService $planet, array $queues, string|null $blocked): array
    {
        $level = $this->player->getResearchLevel($object->machine_name);
        $target = $this->nextLevel($object, $level, $queues['research']);

        return [
            'kind' => 'research',
            'level' => $level,
            'target' => $target,
            'price' => $this->amounts(ObjectService::getObjectRawPrice($object->machine_name, $target)),
            'time' => (int)$planet->getTechnologyResearchTime($object->machine_name, $target),
            'ready' => ObjectService::objectRequirementsMetWithQueue($object->machine_name, $target, $planet),
            'blocked' => $blocked,
        ];
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    private function unitState(GameObject $object, PlanetService $planet, string|null $blocked): array
    {
        $unit = ObjectService::getUnitObjectByMachineName($object->machine_name);

        return [
            'kind' => 'unit',
            'amount' => $planet->getObjectAmount($object->machine_name),
            'price' => $this->amounts(ObjectService::getObjectPrice($object->machine_name, $planet)),
            'time' => $planet->getUnitConstructionTime($object->machine_name),
            'ready' => ObjectService::objectRequirementsMet($object->machine_name, $planet),
            'limit' => ObjectService::getObjectBuildLimit($object->machine_name, $planet),
            'blocked' => $blocked === 'vacation' || ObjectService::objectCharacterClassMet($object->machine_name, $planet) ? $blocked : 'wrong_class',
            'stats' => $this->stats($unit),
            'strongAgainst' => $this->strongAgainst($unit),
            'effects' => $object->machine_name === 'solar_satellite' ? $this->effects($object, $planet, $planet->getObjectAmount($object->machine_name)) : [],
        ];
    }

    /**
     * Level an object would get next, once everything already in the queue is finished.
     *
     * @param array<int, array<string, mixed>> $queue
     */
    private function nextLevel(GameObject $object, int $level, array $queue): int
    {
        foreach ($queue as $item) {
            if ($item['object'] === $object->machine_name) {
                $level = $item['level'];
            }
        }

        return $level + 1;
    }

    /**
     * Why this building in particular cannot be upgraded right now, apart from its price and requirements.
     *
     * @param array<int, array<string, mixed>> $queue
     * @throws Exception
     */
    private function buildingBlockedBy(GameObject $object, PlanetService $planet, array $queue): string|null
    {
        return match (true) {
            $object->machine_name === 'research_lab' && $this->player->isResearching() => 'lab_busy',
            in_array($object->machine_name, ['shipyard', 'nano_factory']) && $this->unitQueue->isBuildingShipsOrDefense($planet->getPlanetId()) => 'yard_busy',
            $object->consumesPlanetField && $this->plotsAfterQueue($planet, $queue) >= $planet->getPlanetFieldMax() => 'no_plots',
            default => null,
        };
    }

    /**
     * Building plots in use once everything already in the queue is finished.
     *
     * @param array<int, array<string, mixed>> $queue
     */
    private function plotsAfterQueue(PlanetService $planet, array $queue): int
    {
        $plots = $planet->getBuildingCount();
        foreach ($queue as $item) {
            if (ObjectService::getObjectByMachineName($item['object'])->consumesPlanetField) {
                $plots += $item['downgrade'] ? -1 : 1;
            }
        }

        return $plots;
    }

    /**
     * What changes with the next level of a building.
     *
     * @return array<int, array{key: string, label: string, now: float|int, next: float|int, unit: string, cost: bool}>
     * @throws Exception
     */
    private function effects(GameObject $object, PlanetService $planet, int $level): array
    {
        $effects = [];
        $add = function (string $label, float|int $now, float|int $next, string $unit = '', bool $cost = false) use (&$effects): void {
            $effects[] = ['key' => $label, 'label' => __("t_interface.effects.{$label}"), 'now' => $now, 'next' => $next, 'unit' => $unit, 'cost' => $cost];
        };

        if (!empty($object->production)) {
            // The production service reads level 0 as "the current level".
            $now = $level > 0 ? $planet->getObjectProduction($object->machine_name, $level, true) : new Resources();
            $next = $planet->getObjectProduction($object->machine_name, $level + 1, true);

            foreach (['metal', 'crystal', 'deuterium', 'energy'] as $resource) {
                if ($next->{$resource}->get() != 0) {
                    $isCost = $next->{$resource}->get() < 0;
                    $add($resource . ($isCost ? '_used' : ''), abs($now->{$resource}->get()), abs($next->{$resource}->get()), '', $isCost);
                }
            }
        }

        if (in_array($object->machine_name, ['metal_store', 'crystal_store', 'deuterium_store'])) {
            $add('storage', $this->storageAt($object, $planet, $level), $this->storageAt($object, $planet, $level + 1));
        }

        $speedup = (int)round((1 - (1 + $level) / (2 + $level)) * 100);
        match ($object->machine_name) {
            'robot_factory' => $add('building_time', 0, -$speedup, '%'),
            'shipyard' => $add('unit_time', 0, -$speedup, '%'),
            'research_lab' => $add('research_time', 0, -$speedup, '%'),
            'nano_factory' => $add('all_times', 0, -50, '%'),
            'missile_silo' => $add('silo', $level * 10, ($level + 1) * 10),
            'terraformer' => $add('plots', $level * 5 + intdiv($level, 2), ($level + 1) * 5 + intdiv($level + 1, 2)),
            'lunar_base' => $add('plots', $level * 3, ($level + 1) * 3),
            default => null,
        };

        return $effects;
    }

    /**
     * @throws Exception
     */
    private function storageAt(GameObject $object, PlanetService $planet, int $level): float
    {
        return $planet->getBuildingMaxStorage($object->machine_name, $level)->sum();
    }

    /**
     * Cost of tearing down a level, or null if that is not possible.
     *
     * @return array{level: int, price: array<int, float>, time: int}|null
     * @throws Exception
     */
    private function downgradeState(GameObject $object, PlanetService $planet, int $level): array|null
    {
        if ($level < 1 || $planet->getObjectLevel($object->machine_name) < 1 || !ObjectService::canDowngradeBuilding($object->machine_name, $planet)) {
            return null;
        }

        return [
            'level' => $level - 1,
            'price' => $this->amounts(ObjectService::getObjectDowngradePrice($object->machine_name, $planet, $level)),
            'time' => $planet->getBuildingDowngradeTime($object->machine_name, $level),
        ];
    }

    /**
     * @return array<int, array{object: string, name: string, level: int, current: int}>
     */
    private function requirements(GameObject $object, PlanetService $planet): array
    {
        $requirements = [];
        foreach ($object->requirements as $requirement) {
            $required = ObjectService::getObjectByMachineName($requirement->object_machine_name);
            $requirements[] = [
                'object' => $required->machine_name,
                'name' => $required->title,
                'level' => $requirement->level,
                'current' => $required->type === GameObjectType::Research
                    ? $this->player->getResearchLevel($required->machine_name)
                    : $planet->getObjectLevel($required->machine_name),
            ];
        }

        return $requirements;
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    private function stats(UnitObject $unit): array
    {
        $stats = [];
        foreach (['attack', 'shield', 'structural_integrity', 'speed', 'capacity', 'fuel'] as $property) {
            $value = $unit->properties->{$property}->calculate($this->player)->totalValue;
            if ($value > 0) {
                $stats[] = ['label' => __("t_interface.stats.{$property}"), 'value' => $value];
            }
        }

        return $stats;
    }

    /**
     * Units that this one can hit several times per round.
     *
     * @return array<int, array{name: string, amount: int}>
     */
    private function strongAgainst(UnitObject $unit): array
    {
        $targets = [];
        foreach ($unit->rapidfire as $rapidfire) {
            $targets[] = ['name' => ObjectService::getObjectByMachineName($rapidfire->object_machine_name)->title, 'amount' => $rapidfire->amount];
        }

        return $targets;
    }

    /**
     * Damaged ships that the Dry Dock of this base can repair.
     *
     * @return array<string, mixed>|null
     */
    private function wreckState(PlanetService $planet): array|null
    {
        if ($planet->getObjectLevel('space_dock') < 1) {
            return null;
        }

        $wreck = (new WreckFieldService($this->player, $this->settings))->getWreckFieldForCurrentPlanet($planet);
        if ($wreck === null) {
            return null;
        }

        $ships = [];
        foreach ($wreck['ship_data'] as $ship) {
            $ships[] = [
                'object' => $ship['machine_name'],
                'name' => ObjectService::getObjectByMachineName($ship['machine_name'])->title,
                'amount' => $ship['quantity'],
            ];
        }

        return [
            'ships' => $ships,
            'canRepair' => $wreck['can_repair'],
            'repairing' => $wreck['is_repairing'],
            'completed' => $wreck['is_completed'],
            'blocked' => $wreck['is_blocked'],
            'progress' => $wreck['repair_progress'] ?? 0,
            'sinks' => $this->endOf((int)$wreck['time_remaining']),
            'repaired' => $this->endOf((int)($wreck['remaining_repair_time'] ?? 0)),
        ];
    }

    /**
     * Materials, Components, Fuel and Electricity as a list, the way the interface uses them.
     *
     * @return array<int, float>
     */
    private function amounts(Resources $resources): array
    {
        return [$resources->metal->get(), $resources->crystal->get(), $resources->deuterium->get(), $resources->energy->get()];
    }

    private function endOf(int $seconds): int
    {
        return (int)Date::now()->timestamp + $seconds;
    }
}
