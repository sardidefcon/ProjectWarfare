<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Services\BuddyService;
use OGame\Services\CommanderStateService;
use OGame\Services\ContactStateService;

class BuddiesController extends OGameController
{
    public function __construct(private BuddyService $buddies)
    {
    }

    /**
     * Shows the comrades, which the interface draws from the state.
     *
     * @throws Exception
     */
    public function index(ContactStateService $contacts): View
    {
        $this->setBodyId('buddies');

        return view('ingame.base')->with(['page' => 'comrades', 'screen' => 'comrades', 'state' => $contacts->comradesPage()]);
    }

    /**
     * Players whose name contains a text.
     */
    public function search(Request $request, CommanderStateService $commanders): JsonResponse
    {
        $input = $request->validate(['name' => 'required|string|min:2|max:30']);

        return response()->json(['players' => array_values($commanders->describe($this->buddies->searchUsers($input['name'], (int)auth()->id()), []))]);
    }

    /**
     * Shows the buddy request dialog of the pages with the old design.
     */
    public function showRequestDialog(Request $request): View
    {
        return view('ingame.buddies.dialog')->with([
            'playerId' => $request->input('id'),
            'playerName' => $request->input('name', 'player'),
        ]);
    }

    /**
     * Asks another player to be comrades.
     */
    public function sendRequest(Request $request): JsonResponse
    {
        $input = $request->validate([
            'receiver_id' => 'required|integer|exists:users,id',
            'message' => 'nullable|string|max:5000',
        ]);

        return $this->perform(fn () => $this->buddies->sendRequest((int)auth()->id(), (int)$input['receiver_id'], $input['message'] ?? null), 'request_sent');
    }

    public function cancelRequest(int $requestId): JsonResponse
    {
        return $this->perform(fn () => $this->buddies->cancelRequest($requestId, (int)auth()->id()), 'request_cancelled');
    }

    public function acceptRequest(int $requestId): JsonResponse
    {
        return $this->perform(fn () => $this->buddies->acceptRequest($requestId, (int)auth()->id()), 'request_accepted');
    }

    public function rejectRequest(int $requestId): JsonResponse
    {
        return $this->perform(fn () => $this->buddies->rejectRequest($requestId, (int)auth()->id()), 'request_rejected');
    }

    /**
     * Ends the friendship with another player.
     */
    public function remove(int $playerId): JsonResponse
    {
        return $this->perform(fn () => $this->buddies->deleteBuddy($playerId, (int)auth()->id()), 'buddy_deleted');
    }

    public function ignorePlayer(Request $request): JsonResponse
    {
        $input = $request->validate(['ignored_user_id' => 'required|integer|exists:users,id']);

        return $this->perform(fn () => $this->buddies->ignorePlayer((int)auth()->id(), (int)$input['ignored_user_id']), 'player_ignored');
    }

    public function unignorePlayer(Request $request): JsonResponse
    {
        $input = $request->validate(['ignored_user_id' => 'required|integer|exists:users,id']);

        return $this->perform(fn () => $this->buddies->unignorePlayer((int)auth()->id(), (int)$input['ignored_user_id']), 'player_unignored');
    }

    /**
     * Runs an order and reports how it went. The service explains why something is not possible.
     */
    private function perform(callable $order, string $message): JsonResponse
    {
        try {
            $order();
        } catch (Exception $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 400);
        }

        return response()->json(['success' => true, 'message' => __("t_buddies.success.{$message}")]);
    }
}
