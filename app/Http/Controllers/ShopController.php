<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\View\View;
use OGame\Services\StaffStateService;

class ShopController extends OGameController
{
    /**
     * Shows the shop.
     *
     * @throws Exception
     */
    public function index(StaffStateService $state): View
    {
        $this->setBodyId('shop');

        return view('ingame.base')->with(['page' => 'staff', 'screen' => 'shop', 'state' => $state->page()]);
    }
}
