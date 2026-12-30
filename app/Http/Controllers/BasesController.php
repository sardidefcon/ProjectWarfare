<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\View\View;
use OGame\Services\BasesStateService;

class BasesController extends OGameController
{
    /**
     * Shows all bases side by side.
     *
     * @throws Exception
     */
    public function index(BasesStateService $state): View
    {
        return view('ingame.base')->with(['page' => 'bases', 'screen' => 'bases', 'state' => $state->page()]);
    }
}
