<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Services\RankingStateService;

class HighscoreController extends OGameController
{
    /**
     * Shows the ranking, which the interface draws from the state.
     *
     * Links choose between players (category 1) and alliances (2), and can point to one of them.
     *
     * @throws Exception
     */
    public function index(Request $request, RankingStateService $state): View
    {
        $this->setBodyId('highscore');

        return view('ingame.base')->with([
            'page' => 'ranking',
            'screen' => 'ranking',
            'state' => $state->page(
                $request->integer('category') === 2,
                $request->integer('type'),
                $request->integer('page'),
                $request->integer('searchRelId'),
            ),
        ]);
    }
}
