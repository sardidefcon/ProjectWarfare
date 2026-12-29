<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\View\View;
use OGame\Services\InterfaceStateService;

class OverviewController extends OGameController
{
    /**
     * Shows the current base, where the game starts.
     *
     * @throws Exception
     */
    public function index(InterfaceStateService $interface): View
    {
        return view('ingame.base')->with(['screen' => 'industry', 'state' => $interface->base()]);
    }
}
