<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\View\View;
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
}
