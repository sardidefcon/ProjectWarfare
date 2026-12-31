<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OGame\Services\ItemService;
use OGame\Services\PlayerService;
use OGame\Services\StaffStateService;
use OGame\Services\StoryService;
use OGame\Services\SupplyService;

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

    /**
     * Buys an item, which goes to the inventory.
     */
    public function buy(Request $request, PlayerService $player, ItemService $items): JsonResponse
    {
        [$item, $quality] = $this->chosenItem($request);

        try {
            $items->buy($player->getUser(), $item, $quality);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Uses an item of the inventory.
     */
    public function spend(Request $request, PlayerService $player, ItemService $items, StoryService $story): JsonResponse
    {
        [$item, $quality] = $this->chosenItem($request);

        try {
            $items->spend($player, $item, $quality);
            $story->achieve($player, 'item');
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Buys resources, which arrive at the current base at once.
     */
    public function supplies(Request $request, PlayerService $player, SupplyService $supplies): JsonResponse
    {
        $request->validate([
            'resource' => ['required', Rule::in(['metal', 'crystal', 'deuterium'])],
            'size' => ['required', Rule::in(config('staff.supplies.sizes'))],
        ]);

        try {
            $supplies->deliver($player, $request->string('resource')->value(), $request->integer('size'));
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * @return array{string, string}
     */
    private function chosenItem(Request $request): array
    {
        $request->validate([
            'item' => ['required', Rule::in(array_keys(config('staff.items')))],
            'quality' => ['required', Rule::in(array_keys(config('staff.qualities')))],
        ]);

        return [$request->string('item')->value(), $request->string('quality')->value()];
    }
}
