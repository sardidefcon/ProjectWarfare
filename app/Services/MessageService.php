<?php

namespace OGame\Services;

use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use OGame\Factories\GameMessageFactory;
use OGame\GameMessages\Abstracts\GameMessage;
use OGame\GameMessages\BattleReport;
use OGame\GameMessages\EspionageReport;
use OGame\GameMessages\FleetLostContact;
use OGame\GameMessages\WelcomeMessage;
use OGame\Models\Message;
use RuntimeException;

/**
 * Class MessageService.
 *
 * Message Service.
 *
 * @package OGame\Services
 */
class MessageService
{
    /**
     * Folders of the reports screen, and the kinds of messages that each one holds.
     */
    public const array FOLDERS = [
        'recon' => ['espionage'],
        'combat' => ['combat_reports'],
        'expeditions' => ['expeditions'],
        'transport' => ['transport'],
        'fleets' => ['other'],
        'letters' => ['messages', 'information', 'membership', 'management'],
        'bases' => ['economy', 'universe'],
    ];

    private const int PER_PAGE = 25;

    /**
     * @var array<string, array<int, string>>|null Keys of the messages in each folder
     */
    private static array|null $keys = null;

    /**
     * MessageService constructor.
     */
    public function __construct(
        /**
         * The PlayerService object.
         */
        private PlayerService $player
    ) {
    }

    /**
     * Sends a system message to a player by using a template and passing params.
     *
     * @param PlayerService $player
     * @param class-string<GameMessage> $gameMessageClass
     * @param array<string,mixed> $params
     * @return void
     */
    public function sendSystemMessageToPlayer(PlayerService $player, string $gameMessageClass, array $params): void
    {
        // Ensure the provided class is a subclass of GameMessage
        if (!is_subclass_of($gameMessageClass, GameMessage::class)) {
            throw new InvalidArgumentException('Invalid game message class: ' . $gameMessageClass);
        }

        try {
            /** @var GameMessage $gameMessage */
            $gameMessage = resolve($gameMessageClass);

            $message = new Message();
            $message->user_id = $player->getId();
            $message->key = $gameMessage->getKey();
            $message->params = $params;
            $this->deliver($message, $player);
        } catch (Exception) {
            throw new RuntimeException('Could not create GameMessage instance while trying to send message.');
        }
    }

    /**
     * Sends an espionage report message to a player with a specific espionage report.
     *
     * @param PlayerService $player
     * @param int $espionageReportId
     * @return Message The created message.
     */
    public function sendEspionageReportMessageToPlayer(PlayerService $player, int $espionageReportId): Message
    {
        try {
            $gameMessage = resolve(EspionageReport::class);
        } catch (Exception) {
            throw new RuntimeException('Could not create espionage report message.');
        }

        $message = new Message();
        $message->user_id = $player->getId();
        $message->key = $gameMessage->getKey();
        $message->espionage_report_id = $espionageReportId;
        $this->deliver($message, $player);

        return $message;
    }

    /**
     * Sends a battle report message to a player with a specific battle report.
     *
     * @param PlayerService $player
     * @param int $battleReportId
     * @return Message The created message.
     */
    public function sendBattleReportMessageToPlayer(PlayerService $player, int $battleReportId): Message
    {
        try {
            $gameMessage = resolve(BattleReport::class);
        } catch (Exception) {
            throw new RuntimeException('Could not create battle report message.');
        }

        $message = new Message();
        $message->user_id = $player->getId();
        $message->key = $gameMessage->getKey();
        $message->battle_report_id = $battleReportId;
        $this->deliver($message, $player);

        return $message;
    }

    /**
     * Sends a fleet lost contact message to a player.
     *
     * @param PlayerService $player
     * @param string $coordinates
     * @return Message The created message.
     */
    public function sendFleetLostContactMessageToPlayer(PlayerService $player, string $coordinates): Message
    {
        try {
            $gameMessage = resolve(FleetLostContact::class);
        } catch (Exception) {
            throw new RuntimeException('Could not create fleet lost contact message.');
        }

        $message = new Message();
        $message->user_id = $player->getId();
        $message->key = $gameMessage->getKey();
        $message->params = ['coordinates' => $coordinates];
        $this->deliver($message, $player);

        return $message;
    }

    /**
     * Sends a welcome message to the current player.
     *
     * @return void
     */
    public function sendWelcomeMessage(): void
    {
        $this->sendSystemMessageToPlayer($this->player, WelcomeMessage::class, ['player' => '[player]' . $this->player->getId() . '[/player]']);
    }

    /**
     * Get total unread message count for current player.
     *
     * @return int
     */
    public function getUnreadMessagesCount(): int
    {
        return Message::where('user_id', $this->player->getId())
            ->where('viewed', 0)
            ->count();
    }

    /**
     * How many messages of each folder have not been seen yet.
     *
     * @return array<string, int>
     */
    public function getUnreadByFolder(): array
    {
        $unread = Message::where('user_id', $this->player->getId())
            ->where('viewed', 0)
            ->selectRaw('`key`, COUNT(*) as amount')
            ->groupBy('key')
            ->pluck('amount', 'key');

        return array_map(fn (array $keys): int => (int)$unread->only($keys)->sum(), $this->keysByFolder());
    }

    /**
     * Messages of a folder, the newest first. Those on the page count as seen from now on, but
     * the result still tells which ones were new.
     *
     * @return LengthAwarePaginator<int, GameMessage>
     */
    public function openFolder(string $folder, int $page = 1): LengthAwarePaginator
    {
        $messages = Message::where('user_id', $this->player->getId())
            ->whereIn('key', $this->keysByFolder()[$folder])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, page: $page);

        $opened = $messages->through(fn (Message $message): GameMessage => GameMessageFactory::createGameMessage($message));

        Message::whereKey(array_map(fn (GameMessage $message): int => $message->getId(), $opened->items()))
            ->where('viewed', 0)
            ->update(['viewed' => 1]);

        return $opened;
    }

    /**
     * Deletes a message for the current player.
     */
    public function deleteMessage(int $messageId): void
    {
        Message::where('id', $messageId)
            ->where('user_id', $this->player->getId())
            ->delete();
    }

    /**
     * Deletes the messages of a folder that the current player has already seen.
     */
    public function emptyFolder(string $folder): void
    {
        Message::where('user_id', $this->player->getId())
            ->whereIn('key', $this->keysByFolder()[$folder])
            ->where('viewed', 1)
            ->delete();
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function keysByFolder(): array
    {
        if (self::$keys === null) {
            $subtabs = array_map(fn (GameMessage $message): string => $message->getSubtab(), GameMessageFactory::getAllGameMessages());
            self::$keys = array_map(fn (array $kinds): array => array_keys(array_intersect($subtabs, $kinds)), self::FOLDERS);
        }

        return self::$keys;
    }

    /**
     * Messages for players run by the game are lost, as nobody would ever read them.
     */
    private function deliver(Message $message, PlayerService $player): void
    {
        if (!$player->getUser()->isSimulated()) {
            $message->save();
        }
    }
}
