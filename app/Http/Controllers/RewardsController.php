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
use OGame\Services\SeasonService;
use OGame\Services\StaffStateService;
use OGame\Services\StoryService;

class RewardsController extends OGameController
{
    /**
     * Shows the campaign, with the missions of the day and of the week and the season pass.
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
     * Collects the reward of a mission of the day or of the week.
     */
    public function collect(Request $request, PlayerService $player, MissionService $missions): JsonResponse
    {
        $request->validate(['mission' => ['required', 'integer']]);

        return $this->attempt(fn () => $missions->claim($player, $request->integer('mission')));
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
     * Collects the reward of an objective, of a chapter or of the whole campaign.
     */
    public function claim(Request $request, PlayerService $player, StoryService $story): JsonResponse
    {
        $request->validate(['step' => ['required', 'string', 'max:30']]);
        $step = $request->string('step')->value();

        try {
            $story->claim($player, $step);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success', 'words' => $story->words($player, $step)]);
    }

    /**
     * Whether the player wants Varga to explain things, which is also the answer to her welcome.
     */
    public function guide(Request $request, PlayerService $player, StoryService $story): JsonResponse
    {
        $request->validate(['guide' => ['required', 'boolean']]);
        $story->setGuide($player, $request->boolean('guide'));

        return response()->json(['status' => 'success']);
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

    /**
     * Buys the pass of the season.
     */
    public function pass(PlayerService $player, SeasonService $seasons): JsonResponse
    {
        return $this->attempt(fn () => $seasons->buy($player->getUser()));
    }

    /**
     * Collects a reward of the season.
     */
    public function level(Request $request, PlayerService $player, SeasonService $seasons): JsonResponse
    {
        $request->validate([
            'season' => ['required', 'integer'],
            'track' => ['required', Rule::in([SeasonService::FREE, SeasonService::PASS])],
            'level' => ['required', 'integer'],
        ]);

        return $this->attempt(fn () => $seasons->claim($player, $request->integer('season'), $request->string('track')->value(), $request->integer('level')));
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
