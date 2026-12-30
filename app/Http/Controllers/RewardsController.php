<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\View\View;
use OGame\Services\StaffStateService;

class RewardsController extends OGameController
{
    /**
     * Shows the campaign: the season pass, its missions and the daily rewards.
     *
     * @throws Exception
     */
    public function index(StaffStateService $state): View
    {
        return view('ingame.base')->with(['page' => 'staff', 'screen' => 'campaign', 'state' => $state->page()]);
    }
}
