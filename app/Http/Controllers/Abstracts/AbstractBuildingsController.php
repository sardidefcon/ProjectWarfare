<?php

namespace OGame\Http\Controllers\Abstracts;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OGame\Http\Controllers\OGameController;
use OGame\Http\Controllers\ShipyardController;
use OGame\Http\Traits\ObjectAjaxTrait;
use OGame\Services\BuildingQueueService;
use OGame\Services\PlayerService;

abstract class AbstractBuildingsController extends OGameController
{
    use ObjectAjaxTrait;

    /**
     * AbstractBuildingsController constructor.
     */
    public function __construct(protected BuildingQueueService $queue)
    {
        parent::__construct();
    }

    /**
     * Handles an incoming add buildrequest.
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     * @throws Exception
     */
    public function addBuildRequest(Request $request, PlayerService $player): JsonResponse
    {
        // Check if player is in vacation mode
        // Note: Button is already disabled in frontend, but we check here for security
        if ($player->isInVacationMode()) {
            return response()->json([
                'success' => false,
            ]);
        }

        // Check if this is a downgrade request (mode 3)
        $mode = $request->input('mode');
        if ((int)$mode === 3) {
            return $this->downgradeBuildRequest($request, $player);
        }

        // If the technology is a shipyard or nanite, it shouldn't be able to upgrade while ships are built.
        if (($request->input('technologyId') === '21' || $request->input('technologyId') === '15') && $player->isBuildingShipsOrDefense()) {
            return response()->json([
                'success' => false,
                'errors' => [['message' => __('The Shipyard is still busy.')]],
            ]);
        }
        // If the technology is a solar satellite or crawler, execute the addBuildRequest method in ShipyardController.
        if ($request->input('technologyId') === '212' || $request->input('technologyId') === '217') {
            return resolve(ShipyardController::class)->addBuildRequest($request, $player);
        }

        // Explicitly verify CSRF token because this request supports both POST and GET.
        if (!hash_equals($request->session()->token(), $request->input('_token'))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token.',
            ]);
        }

        $building_id = $request->input('technologyId');

        try {
            $this->queue->add($player->planets->current(), $building_id);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => __('t_ingame.buildings.building_started'),
        ]);
    }

    /**
     * Handles an incoming downgrade buildrequest.
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     * @throws Exception
     */
    public function downgradeBuildRequest(Request $request, PlayerService $player): JsonResponse
    {
        // Check if player is in vacation mode
        // Note: Button is already disabled in frontend, but we check here for security
        if ($player->isInVacationMode()) {
            return response()->json([
                'success' => false,
            ]);
        }

        // Explicitly verify CSRF token because this request supports both POST and GET.
        if (!hash_equals($request->session()->token(), $request->input('_token'))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token.',
            ]);
        }

        $building_id = $request->input('technologyId');

        try {
            $this->queue->addDowngrade($player->planets->current(), $building_id);

            return response()->json([
                'status' => 'success',
                'message' => 'Building downgrade started.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [['message' => $e->getMessage()]],
            ]);
        }
    }

    /**
     * Handles an incoming cancel buildrequest.
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     * @throws Exception
     */
    public function cancelBuildRequest(Request $request, PlayerService $player): JsonResponse
    {
        $building_id = $request->input('technologyId');
        $building_queue_id = $request->input('listId');

        $this->queue->cancel($player->planets->current(), $building_queue_id, $building_id);

        return response()->json([
            'status' => 'success',
            'message' => 'Building construction canceled.',
        ]);
    }
}
