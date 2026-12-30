<?php

namespace OGame\Services;

use Exception;
use OGame\Factories\GameMissionFactory;
use OGame\GameMissions\BattleEngine\Services\TacticalRetreatService;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetTemplate;
use OGame\Models\Planet\Coordinate;
use OGame\Models\User;

/**
 * Describes to the interface which fleets can leave the current base, and what a trip would be like.
 */
class FleetStateService
{
    /**
     * Missions that the player can order, in the order they are shown.
     */
    private const array MISSIONS = [3, 4, 1, 2, 5, 6, 8, 7, 15, 9];

    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private FleetMissionService $fleetMissions,
        private FleetUnionService $unions,
        private BuddyService $buddies,
        private TacticalRetreatService $retreats,
        private CharacterClassService $classes,
        private SettingsService $settings,
    ) {
    }

    /**
     * Everything on the fleet screen: the frame plus what is in port.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        return [...$this->interface->frame(), 'port' => $this->port()];
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    private function port(): array
    {
        $planet = $this->player->planets->current();
        $user = $this->player->getUser();

        return [
            'ships' => $this->ships($planet),
            'formations' => FleetTemplate::where('user_id', $this->player->getId())->orderBy('id')->get(['id', 'name', 'ships'])->toArray(),
            'jointAttacks' => $this->settings->allianceCombatSystemOn() ? $this->unions->openTo($this->player->getId()) : [],
            'comrades' => $this->comrades(),
            'expeditions' => [
                'used' => $this->player->getExpeditionSlotsInUse(),
                'max' => $this->player->getExpeditionSlotsMax(),
                'hours' => $this->player->getResearchLevel('astrophysics'),
                'location' => $this->settings->expeditionPosition(),
            ],
            'probes' => max(1, $this->player->getEspionageProbesAmount() ?? 1),
            'retreat' => [
                'ratio' => $user->tactical_retreat_ratio === 3 && !$this->player->hasAdmiral() ? 5 : (int)($user->tactical_retreat_ratio ?? 5),
                'fuel' => $this->retreats->calculateFleeDeuteriumCost($planet, $this->retreats->extractFleeingUnits($planet->getShipUnits())),
                'admiral' => $this->player->hasAdmiral(),
            ],
            'world' => [
                'continents' => $this->settings->numberOfGalaxies(),
                'regions' => $this->settings->systemsPerGalaxy(),
                'locations' => $this->settings->positionsPerSystem(),
                'platform' => $this->settings->platformPosition(),
            ],
        ];
    }

    /**
     * Names of the players who are likely to be invited to a joint attack: buddies and alliance.
     *
     * @return array<int, string>
     */
    private function comrades(): array
    {
        $user = $this->player->getUser();
        $names = [];
        foreach ($this->buddies->getBuddies($user->id) as $buddy) {
            $names[] = $buddy->sender_user_id === $user->id ? $buddy->receiver->username : $buddy->sender->username;
        }
        if ($user->alliance_id !== null) {
            array_push($names, ...User::where('alliance_id', $user->alliance_id)->whereKeyNot($user->id)->pluck('username'));
        }

        return array_values(array_unique($names));
    }

    /**
     * Ships at a base that can leave it.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ships(PlanetService $planet): array
    {
        $ships = [];
        foreach (['warships', 'support'] as $group) {
            foreach (InterfaceStateService::GROUPS[$group] as $machineName) {
                $ship = ObjectService::getUnitObjectByMachineName($machineName);
                $speed = $ship->properties->speed->calculate($this->player)->totalValue;
                if ($speed === 0) {
                    continue;
                }

                $ships[] = [
                    'object' => $machineName,
                    'id' => $ship->id,
                    'group' => $group,
                    'name' => $ship->title,
                    'amount' => $planet->getObjectAmount($machineName),
                    'speed' => $speed,
                    'cargo' => $ship->properties->capacity->calculate($this->player)->totalValue,
                ];
            }
        }

        return $ships;
    }

    /**
     * Which missions these ships can carry out at a target, and why not the others.
     *
     * @param array<int, int> $possible Types of the missions that are possible.
     * @return array<int, array{type: int, possible: bool, reason: string}>
     */
    public function missions(PlanetService $from, Coordinate $to, PlanetType $targetType, UnitCollection $units, array $possible): array
    {
        $missions = [];
        foreach (self::MISSIONS as $type) {
            $isPossible = in_array($type, $possible, true);

            $missions[] = [
                'type' => $type,
                'possible' => $isPossible,
                'reason' => $isPossible ? '' : GameMissionFactory::getMissionById($type, [])->isMissionPossible($from, $to, $targetType, $units)->error,
            ];
        }

        return $missions;
    }

    /**
     * Duration and fuel of a trip at every speed the player can choose, or null without ships.
     *
     * @return array{cargo: int, fuelCapacity: int, speeds: array<int, array{speed: int, duration: int, fuel: int}>}|null
     * @throws Exception
     */
    public function trip(PlanetService $from, Coordinate $to, UnitCollection $units, int $mission, int $hours): array|null
    {
        if ($units->getAmount() === 0) {
            return null;
        }

        $type = GameMissionFactory::getMissionById($mission, []);
        $step = $this->classes->hasDetailedFleetSpeedSettings($this->player->getUser()) ? 5 : 10;

        $speeds = [];
        foreach (range($step, 100, $step) as $speed) {
            $speeds[] = [
                'speed' => $speed,
                'duration' => $this->fleetMissions->calculateFleetMissionDuration($from, $to, $units, $type, $speed / 10),
                'fuel' => (int)$this->fleetMissions->calculateConsumption($from, $units, $to, $hours, $speed / 10),
            ];
        }

        return [
            'cargo' => $units->getTotalCargoCapacity($this->player),
            'fuelCapacity' => $units->getTotalFuelCapacity($this->player),
            'speeds' => $speeds,
        ];
    }
}
