<?php

namespace OGame\Http\Controllers\Abstracts;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OGame\Http\Controllers\OGameController;
use OGame\Http\Traits\ObjectAjaxTrait;
use OGame\Services\PlayerService;
use OGame\Services\UnitQueueService;

abstract class AbstractUnitsController extends OGameController
{
    use ObjectAjaxTrait;

    /**
     * AbstractUnitsController constructor.
     */
    public function __construct(protected UnitQueueService $queue)
    {
        parent::__construct();
    }

    /**
     * Handles an incoming add build request.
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

        // Explicitly verify CSRF token because this request supports both POST and GET.
        if (!hash_equals($request->session()->token(), $request->input('_token'))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token.',
            ]);
        }

        $building_id = $request->input('technologyId');
        $amount = $request->input('amount');

        try {
            $this->queue->add($player->planets->current(), $building_id, $amount);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Added to build order.',
        ]);
    }
}
