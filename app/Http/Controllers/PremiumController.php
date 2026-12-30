<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OGame\Enums\Officer;
use OGame\Services\OfficerService;
use OGame\Services\PlayerService;
use OGame\Services\StaffStateService;

class PremiumController extends OGameController
{
    /**
     * Shows the officers.
     *
     * @throws Exception
     */
    public function index(StaffStateService $state): View
    {
        $this->setBodyId('premium');

        return view('ingame.base')->with(['page' => 'staff', 'screen' => 'officers', 'state' => $state->page()]);
    }

    /**
     * Hires an officer, or all of them together.
     */
    public function hire(Request $request, PlayerService $player, OfficerService $officers): JsonResponse
    {
        $request->validate([
            'officer' => ['required', Rule::in(['everyone', ...array_column(Officer::cases(), 'value')])],
            'period' => ['required', Rule::in(array_keys(config('staff.periods')))],
        ]);

        try {
            // Nobody has the name "everyone", which leaves all of them.
            $officers->hire($player, Officer::tryFrom($request->string('officer')->value()), $request->string('period')->value());
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success']);
    }
}
