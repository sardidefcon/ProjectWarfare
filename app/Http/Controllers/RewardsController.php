<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Services\MissionService;
use OGame\Services\PlayerService;
use OGame\Services\StaffStateService;

class RewardsController extends OGameController
{
    /**
     * Shows the campaign, with the missions of the day and of the week.
     *
     * @throws Exception
     */
    public function index(StaffStateService $state): View
    {
        return view('ingame.base')->with(['page' => 'staff', 'screen' => 'campaign', 'state' => $state->page()]);
    }

    /**
     * Changes a mission of the day for another one.
     */
    public function change(Request $request, PlayerService $player, MissionService $missions): JsonResponse
    {
        $request->validate(['mission' => ['required', 'integer']]);

        try {
            $mission = $missions->change($player, $request->integer('mission'));
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success', 'mission' => $mission->id]);
    }
}
