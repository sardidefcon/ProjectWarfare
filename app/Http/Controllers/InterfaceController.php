<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OGame\Services\InterfaceStateService;

/**
 * Keeps the interface up to date without reloading the page.
 */
class InterfaceController extends OGameController
{
    /**
     * Current state of the frame, or of the whole base if the player is looking at it.
     *
     * @throws Exception
     */
    public function state(Request $request, InterfaceStateService $interface): JsonResponse
    {
        return response()->json($request->boolean('base') ? $interface->base() : $interface->frame());
    }
}
