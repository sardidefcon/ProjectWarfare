<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OGame\Services\FleetStateService;
use OGame\Services\InterfaceStateService;

/**
 * Keeps the interface up to date without reloading the page.
 */
class InterfaceController extends OGameController
{
    /**
     * Current state of the frame, together with that of the page the player is looking at.
     *
     * @throws Exception
     */
    public function state(Request $request, InterfaceStateService $interface, FleetStateService $fleets): JsonResponse
    {
        return response()->json(match ($request->input('page')) {
            'base' => $interface->base(),
            'fleet' => $fleets->page(),
            default => $interface->frame(),
        });
    }
}
