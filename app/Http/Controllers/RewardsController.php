<?php

namespace OGame\Http\Controllers;

use Closure;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OGame\Services\MissionService;
use OGame\Services\PlayerService;
use OGame\Services\StaffStateService;
use OGame\Services\StoryService;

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

    /**
     * Starts the pretended attack of the campaign.
     */
    public function drill(PlayerService $player, StoryService $story): JsonResponse
    {
        return $this->attempt(fn () => $story->startDrill($player));
    }

    /**
     * Starts the week of the officer that comes with the end of the campaign.
     */
    public function officer(PlayerService $player, StoryService $story): JsonResponse
    {
        return $this->attempt(fn () => $story->startOfficer($player));
    }

    /**
     * Counts something that the player has looked at without opening another page.
     */
    public function seen(Request $request, PlayerService $player, StoryService $story): JsonResponse
    {
        $request->validate(['objective' => ['required', Rule::in(config('story.seen'))]]);
        $story->achieve($player, $request->string('objective')->value());

        return response()->json(['status' => 'success']);
    }

    private function attempt(Closure $order): JsonResponse
    {
        try {
            $order();
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success']);
    }
}
