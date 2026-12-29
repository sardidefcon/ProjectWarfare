<?php

namespace OGame\Services;

use Exception;
use OGame\Factories\PlanetServiceFactory;
use OGame\GameObjects\Models\Units\UnitEntry;
use OGame\Models\FleetMission;
use OGame\Models\User;

/**
 * Describes to the interface the Allied Supply Depot of a base: the allied fleets that defend it and what they use.
 */
class DepotStateService
{
    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private AllianceDepotService $depots,
        private FleetMissionService $missions,
        private PlanetServiceFactory $planets,
    ) {
    }

    /**
     * Without a depot at the current base, its state is null.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        return [...$this->interface->frame(), 'depot' => $this->depot()];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function depot(): array|null
    {
        $base = $this->player->planets->current();
        $level = $base->isPlanet() ? $base->getObjectLevel('alliance_depot') : 0;
        if ($level < 1) {
            return null;
        }

        $places = $base->hasMoon() ? [$base, $base->moon()] : [$base];
        $fleets = [];
        foreach ($places as $place) {
            foreach ($this->depots->getHoldingFleetsWithReturnMissions($place->getPlanetId()) as $holding) {
                $fleets[] = $this->fleet($holding['outbound_mission'], $place, $holding['can_extend']);
            }
        }

        return ['level' => $level, 'maxHours' => AllianceDepotService::MAX_HOURS, 'fleets' => $fleets];
    }

    /**
     * @return array<string, mixed>
     */
    private function fleet(FleetMission $mission, PlanetService $place, bool $canExtend): array
    {
        $home = $mission->planet_id_from === null ? null : $this->planets->make($mission->planet_id_from, true);

        return [
            'id' => $mission->id,
            'commander' => User::find($mission->user_id)->username ?? '',
            'from' => $home?->getPlanetCoordinates()->asString(),
            'place' => $place->getPlanetName(),
            'leaves' => $mission->time_arrival,
            // Some ships use a tenth of a unit of fuel per hour.
            'fuelInTenHours' => $this->depots->calculateSupplyRocketCost($mission, 10),
            'canExtend' => $canExtend,
            'ships' => array_values(array_map(static fn (UnitEntry $unit): array => [
                'object' => $unit->unitObject->machine_name,
                'name' => $unit->unitObject->title,
                'amount' => $unit->amount,
            ], $this->missions->getFleetUnits($mission)->units)),
        ];
    }
}
