<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Models\User;
use OGame\Services\ChatService;
use OGame\Services\ContactStateService;
use OGame\Services\PlayerService;

class ChatController extends OGameController
{
    private const int MAX_LENGTH = 2000;

    /**
     * Shows the conversations, which the interface draws from the state.
     *
     * @throws Exception
     */
    public function index(Request $request, ContactStateService $contacts): View
    {
        $this->setBodyId('chat');

        return view('ingame.base')->with([
            'page' => 'chat',
            'screen' => 'chat',
            'state' => $contacts->conversations($request->integer('playerId'), $request->integer('allianceId')),
        ]);
    }

    /**
     * Messages of a conversation: the latest ones, or those before another one.
     */
    public function thread(Request $request, ContactStateService $contacts): JsonResponse
    {
        $thread = $contacts->thread($request->integer('playerId'), $request->integer('allianceId'), $request->integer('before') ?: null);

        return $thread === null ? $this->failure('no_conversation') : response()->json($thread);
    }

    /**
     * Sends a message to a player or to the alliance.
     */
    public function send(Request $request, ChatService $chat, PlayerService $player): JsonResponse
    {
        $text = trim($request->string('text')->value());
        if ($text === '') {
            return $this->failure('empty');
        }
        if (mb_strlen($text) > self::MAX_LENGTH) {
            return $this->failure('too_long');
        }

        $replyTo = $request->integer('replyTo') ?: null;

        if ($request->filled('allianceId')) {
            $allianceId = $request->integer('allianceId');
            if ($player->getUser()->alliance_id !== $allianceId) {
                return $this->failure('no_conversation');
            }
            $chat->sendAllianceMessage($player->getId(), $allianceId, $text, $replyTo);

            return response()->json(['success' => true]);
        }

        $recipientId = $request->integer('playerId');
        if ($recipientId === $player->getId() || !User::whereKey($recipientId)->exists()) {
            return $this->failure('no_conversation');
        }
        if (User::findOrFail($recipientId)->isSimulated()) {
            return $this->failure('no_reader');
        }
        if (!$chat->canMessagePlayer($player->getId(), $recipientId)) {
            return $this->failure('ignored');
        }
        $chat->sendDirectMessage($player->getId(), $recipientId, $text, $replyTo);

        return response()->json(['success' => true]);
    }

    private function failure(string $reason): JsonResponse
    {
        return response()->json(['success' => false, 'message' => __("t_interface.chat.{$reason}")], 422);
    }
}
