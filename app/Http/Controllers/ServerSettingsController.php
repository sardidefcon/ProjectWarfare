<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Services\ServerStateService;

/**
 * What the player should know about this server: how it is set up, its rules and the legal notice.
 */
class ServerSettingsController extends OGameController
{
    /**
     * @throws Exception
     */
    public function index(Request $request, ServerStateService $state): View
    {
        $screen = $request->input('show');

        return view('ingame.base')->with([
            'page' => 'server',
            'screen' => in_array($screen, ['rules', 'legal'], true) ? $screen : 'about',
            'state' => $state->page(),
        ]);
    }
}
