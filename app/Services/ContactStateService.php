<?php

namespace OGame\Services;

use Exception;
use Illuminate\Database\Eloquent\Collection;
use OGame\Models\Alliance;
use OGame\Models\BuddyRequest;
use OGame\Models\ChatMessage;
use OGame\Models\IgnoredPlayer;
use OGame\Models\User;

/**
 * Describes to the interface who the player is in contact with: conversations and comrades.
 */
class ContactStateService
{
    /**
     * Messages of a conversation that are loaded at once.
     */
    private const int THREAD_LENGTH = 50;

    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private ChatService $chat,
        private BuddyService $buddies,
        private CommanderStateService $commanders,
    ) {
    }

    /**
     * The conversations, and the messages of the one that is open.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function conversations(int $partnerId = 0, int $allianceId = 0): array
    {
        $userId = $this->player->getId();
        $alliance = $this->player->getUser()->alliance;
        $thread = $this->thread($partnerId, $allianceId);

        $comrades = $this->comrades()->modelKeys();
        $members = $alliance === null ? [] : User::where('alliance_id', $alliance->id)->whereKeyNot($userId)->pluck('id')->all();
        $recent = array_column($this->chat->getRecentConversations($userId), null, 'partner_id');

        $people = User::whereKey([...$comrades, ...$members, ...array_keys($recent), ...($thread === null ? [] : [$partnerId])])->whereKeyNot($userId)->get();
        $list = [];
        foreach ($this->commanders->describe($people, [...$comrades, ...$members]) as $id => $commander) {
            $conversation = $recent[$id] ?? null;
            $list[] = [
                ...$commander,
                'relation' => in_array($id, $comrades, true) ? 'comrade' : (in_array($id, $members, true) ? 'member' : 'other'),
                'unread' => $conversation['unread_count'] ?? 0,
                'last' => $conversation === null ? null : [
                    'text' => $conversation['last_message'],
                    'time' => $conversation['last_message_date']->timestamp,
                    'mine' => $conversation['is_own'],
                ],
            ];
        }
        usort($list, fn (array $a, array $b): int => [$b['last']['time'] ?? 0, $a['name']] <=> [$a['last']['time'] ?? 0, $b['name']]);

        return [
            ...$this->interface->frame(),
            'contacts' => [
                'people' => $list,
                'alliance' => $alliance === null ? null : $this->channel($alliance),
                'thread' => $thread,
            ],
        ];
    }

    /**
     * Messages with another player or with the alliance, or null if there is no such conversation.
     * Opening the end of a conversation marks it as read.
     *
     * @return array{player: int|null, alliance: int|null, messages: array<int, array<string, mixed>>, more: bool}|null
     */
    public function thread(int $partnerId, int $allianceId, int|null $beforeId = null): array|null
    {
        $userId = $this->player->getId();

        if ($allianceId !== 0) {
            if ($this->player->getUser()->alliance_id !== $allianceId) {
                return null;
            }
            $messages = $this->chat->getAllianceMessages($allianceId, self::THREAD_LENGTH, $beforeId);
        } else {
            if ($partnerId === $userId || !User::whereKey($partnerId)->exists()) {
                return null;
            }
            $messages = $this->chat->getConversation($userId, $partnerId, self::THREAD_LENGTH, $beforeId);
            if ($beforeId === null) {
                $this->chat->markAsRead($userId, $partnerId);
            }
        }

        return [
            'player' => $allianceId === 0 ? $partnerId : null,
            'alliance' => $allianceId === 0 ? null : $allianceId,
            'messages' => $messages->map(fn (ChatMessage $message): array => [
                'id' => $message->id,
                'mine' => $message->sender_id === $userId,
                'author' => $message->sender->username,
                'authorId' => $message->sender_id,
                'text' => $message->message,
                'time' => (int)$message->created_at?->timestamp,
                'reply' => $message->replyTo === null ? null : ['author' => $message->replyTo->sender->username, 'text' => $message->replyTo->message],
            ])->values()->all(),
            'more' => $messages->count() === self::THREAD_LENGTH,
        ];
    }

    /**
     * Comrades, requests in both directions and ignored players.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function comradesPage(): array
    {
        $userId = $this->player->getId();
        $comrades = $this->comrades();
        $received = $this->buddies->getReceivedRequests($userId);
        $sent = $this->buddies->getSentRequests($userId);
        $ignored = $this->buddies->getIgnoredPlayers($userId)->map(fn (IgnoredPlayer $entry): User => $entry->ignoredUser);
        $this->buddies->markRequestsAsViewed($userId);

        $commanders = $this->commanders->describe(
            $comrades->toBase()->merge($received->pluck('sender'))->merge($sent->pluck('receiver'))->merge($ignored),
            $comrades->modelKeys(),
        );
        $request = fn (BuddyRequest $request, int $otherId): array => [
            'id' => $request->id,
            'message' => $request->message,
            'time' => (int)$request->created_at?->timestamp,
            'commander' => $commanders[$otherId],
        ];

        return [
            ...$this->interface->frame(),
            'comrades' => [
                'list' => array_map(fn (int $id): array => $commanders[$id], $comrades->modelKeys()),
                'received' => $received->map(fn (BuddyRequest $item): array => $request($item, $item->sender_user_id))->values()->all(),
                'sent' => $sent->map(fn (BuddyRequest $item): array => $request($item, $item->receiver_user_id))->values()->all(),
                'ignored' => $ignored->map(fn (User $user): array => $commanders[$user->id])->values()->all(),
            ],
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function comrades(): Collection
    {
        $userId = $this->player->getId();

        return new Collection($this->buddies->getBuddies($userId)
            ->map(fn (BuddyRequest $request): User => $request->sender_user_id === $userId ? $request->receiver : $request->sender)
            ->sortBy('username', SORT_NATURAL | SORT_FLAG_CASE)->values()->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function channel(Alliance $alliance): array
    {
        $last = ChatMessage::where('alliance_id', $alliance->id)->with('sender')->latest('id')->first();

        return [
            'id' => $alliance->id,
            'tag' => $alliance->alliance_tag,
            'name' => $alliance->alliance_name,
            'members' => $alliance->members()->count(),
            'last' => $last === null ? null : [
                'text' => "{$last->sender->username}: {$last->message}",
                'time' => (int)$last->created_at?->timestamp,
                'mine' => $last->sender_id === $this->player->getId(),
            ],
        ];
    }
}
