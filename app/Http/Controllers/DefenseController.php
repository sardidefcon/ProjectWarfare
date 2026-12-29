<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Http\Controllers\Abstracts\AbstractUnitsController;
use OGame\Services\InterfaceStateService;
use OGame\Services\PlayerService;

class DefenseController extends AbstractUnitsController
{
    /**
     * Shows the defenses of the current base.
     *
     * @throws Exception
     */
    public function index(InterfaceStateService $interface): View
    {
        return view('ingame.base')->with(['screen' => 'defenses', 'state' => $interface->base()]);
    }

    /**
     * Handles the research page AJAX requests.
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     * @throws Exception
     */
    public function addBuildRequest(Request $request, PlayerService $player): JsonResponse
    {
        $planet = $player->planets->current();

        // If the shipyard is upgrading, block the request.
        if ($planet->isBuildingObject('shipyard')) {
            return response()->json([
                'success' => false,
                'errors' => [['message' => __('Shipyard is being upgraded.')]],
            ]);
        }

        // If the nanite factory is upgrading, block the request.
        if ($planet->isBuildingObject('nano_factory')) {
            return response()->json([
                'success' => false,
                'errors' => [['message' => __('Nanite Factory is being upgraded.')]],
            ]);
        }

        return parent::addBuildRequest($request, $player);
    }

    /**
     * Handles the research page AJAX requests.
     *
     * @throws Exception
     */
    public function ajax(Request $request, PlayerService $player): JsonResponse
    {
        return $this->ajaxHandler($request, $player);
    }
}
