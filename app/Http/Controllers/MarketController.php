<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\View\View;
use OGame\Services\MarketStateService;

class MarketController extends OGameController
{
    /**
     * Shows the hall of the market, which leads to the merchants, the shop, the campaign and the officers.
     *
     * @throws Exception
     */
    public function index(MarketStateService $state): View
    {
        $this->setBodyId('market');

        return view('ingame.base')->with(['page' => 'market', 'screen' => 'market', 'state' => $state->page()]);
    }
}
