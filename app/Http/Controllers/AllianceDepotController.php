<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Models\FleetMission;
use OGame\Models\Resources;
use OGame\Services\AllianceDepotService;
use OGame\Services\AllianceService;
use OGame\Services\BuddyService;
use OGame\Services\DepotStateService;
use OGame\Services\PlayerService;

class AllianceDepotController extends OGameController
{
    public function __construct(private AllianceDepotService $allianceDepotService)
    {
    }

    /**
     * Shows the Allied Supply Depot of the current base.
     *
     * @throws Exception
     */
    public function index(DepotStateService $state): View
    {
        return view('ingame.base')->with(['page' => 'depot', 'screen' => 'depot', 'state' => $state->page()]);
    }

    /**
     * Send a supply rocket to extend a fleet's hold time.
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     * @throws Exception
     */
    public function sendSupplyRocket(Request $request, PlayerService $player): JsonResponse
    {
        $current_planet = $player->planets->current();

        // Validate current planet is a planet (not moon)
        if (!$current_planet->isPlanet()) {
            return response()->json([
                'success' => false,
                'error' => __('Alliance Depot can only be used on planets.'),
            ]);
        }

        // Check if Alliance Depot exists
        $alliance_depot_level = $current_planet->getObjectLevel('alliance_depot');
        if ($alliance_depot_level < 1) {
            return response()->json([
                'success' => false,
                'error' => __('No Alliance Depot built on this planet.'),
            ]);
        }

        // Get fleet mission ID and extension hours from request
        $fleetMissionId = (int)$request->input('fleet_mission_id');
        $extensionHours = (int)$request->input('extension_hours', 1);

        // Validate extension hours (1-32 hours)
        if ($extensionHours < 1 || $extensionHours > AllianceDepotService::MAX_HOURS) {
            return response()->json([
                'success' => false,
                'error' => __('Extension hours must be between 1 and 32.'),
            ]);
        }

        // Find the outbound mission
        $outboundMission = FleetMission::find($fleetMissionId);
        if (!$outboundMission) {
            return response()->json([
                'success' => false,
                'error' => __('Fleet mission not found.'),
            ]);
        }

        // Validate that the fleet is holding at this planet or its moon
        $isAtMoon = $current_planet->hasMoon() && $outboundMission->planet_id_to === $current_planet->moon()->getPlanetId();
        if ($outboundMission->planet_id_to !== $current_planet->getPlanetId() && !$isAtMoon) {
            return response()->json([
                'success' => false,
                'error' => __('This fleet is not holding at your planet.'),
            ]);
        }

        // Check if the fleet sender is a buddy or alliance member
        $currentUserId = $player->getUser()->id;
        $fleetSenderId = $outboundMission->user_id;

        $buddyService = app(BuddyService::class);
        $isBuddy = $buddyService->areBuddies($currentUserId, $fleetSenderId);

        $allianceService = app(AllianceService::class);
        $isAllianceMember = $allianceService->arePlayersInSameAlliance($currentUserId, $fleetSenderId);

        // Only allow supplying rockets to buddies or alliance members
        if (!$isBuddy && !$isAllianceMember) {
            return response()->json([
                'success' => false,
                'error' => __('You can only send supply rockets to buddies or alliance members!'),
            ]);
        }

        // Get the return mission (may not exist yet if fleet is still in hold phase)
        $returnMission = $this->allianceDepotService->getReturnMission($outboundMission);

        // Check if hold time can be extended
        if (!$this->allianceDepotService->canExtendHoldTime($outboundMission, $returnMission)) {
            return response()->json([
                'success' => false,
                'error' => __('This fleet cannot have its hold time extended. Fleet must be holding for at least 1 hour.'),
            ]);
        }

        // Calculate deuterium cost
        $deuteriumCost = $this->allianceDepotService->calculateSupplyRocketCost($outboundMission, $extensionHours);

        // Check if player has enough deuterium
        $availableDeuterium = $current_planet->deuterium()->get();
        if ($availableDeuterium < $deuteriumCost) {
            return response()->json([
                'success' => false,
                'error' => __('Not enough deuterium. Required: :cost', ['cost' => number_format($deuteriumCost, 0, ',', '.')]),
            ]);
        }

        // Deduct deuterium from planet
        $current_planet->deductResources(new Resources(0, 0, $deuteriumCost, 0));

        // Extend hold time
        if (!$this->allianceDepotService->extendHoldTime($outboundMission, $returnMission, $extensionHours)) {
            // Refund deuterium if extension fails
            $current_planet->addResources(new Resources(0, 0, $deuteriumCost, 0));
            return response()->json([
                'success' => false,
                'error' => __('Failed to extend hold time.'),
            ]);
        }

        // Reload the outbound mission to get updated time_holding if it was modified
        $outboundMission->refresh();

        // Calculate the new return departure time
        $newReturnDeparture = $returnMission
            ? $returnMission->time_departure
            : $outboundMission->time_arrival + $outboundMission->time_holding;

        return response()->json([
            'success' => true,
            'message' => __('The fleet has been supplied successfully.'),
            'deuterium_cost' => $deuteriumCost,
            'new_return_time' => $newReturnDeparture,
        ]);
    }
}
