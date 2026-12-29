<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Http\Controllers\Abstracts\AbstractBuildingsController;
use OGame\Services\InterfaceStateService;
use OGame\Services\ObjectService;
use OGame\Services\PlayerService;
use OGame\Services\ProductionStateService;

class ResourcesController extends AbstractBuildingsController
{
    /**
     * Shows the industry of the current base.
     *
     * @throws Exception
     */
    public function index(InterfaceStateService $interface): View
    {
        return view('ingame.base')->with(['screen' => 'industry', 'state' => $interface->base()]);
    }

    /**
     * Handles the resources page AJAX requests.
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     * @throws Exception
     */
    public function ajax(Request $request, PlayerService $player): JsonResponse
    {
        return $this->ajaxHandler($request, $player);
    }

    /**
     * Shows what the plants of the current base produce.
     *
     * @throws Exception
     */
    public function settings(ProductionStateService $state): View
    {
        $this->setBodyId('resourceSettings');

        return view('ingame.base')->with(['page' => 'production', 'screen' => 'production', 'state' => $state->page()]);
    }

    /**
     * Sets how hard a plant of the current base works.
     */
    public function setOutput(Request $request, PlayerService $player): JsonResponse
    {
        $input = $request->validate(['id' => 'required|integer', 'percentage' => 'required|integer|multiple_of:10']);

        $isPlant = in_array((int)$input['id'], [
            ...array_column(ObjectService::getGameObjectsWithProduction(), 'id'),
            ObjectService::getUnitObjectByMachineName('crawler')->id,
        ], true);
        $isSet = $isPlant && $player->planets->current()->setBuildingPercent((int)$input['id'], intdiv((int)$input['percentage'], 10));

        return response()->json(['success' => $isSet]);
    }
}
