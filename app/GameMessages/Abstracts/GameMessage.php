<?php

namespace OGame\GameMessages\Abstracts;

use Illuminate\Support\Facades\Lang;
use OGame\Facades\AppUtil;
use OGame\Models\Message;
use OGame\Models\Planet;
use OGame\Models\User;
use OGame\Services\ObjectService;

/**
 * GameMessage class which contains unique parsing logic for a specific message type.
 */
abstract class GameMessage
{
    /**
     * @var string The key of the message. This is used to identify the message in the language files.
     */
    protected string $key;

    /**
     * @var array<string> The params that the message requires to be filled.
     */
    protected array $params;

    /**
     * @var string The tab of the message. This is used to group messages in the game messages page.
     */
    protected string $tab;

    /**
     * @var string The subtab of the message. This is used to group messages in the game messages page.
     */
    protected string $subtab;

    /**
     * @var Message The message model from the database.
     */
    protected Message $message;

    /**
     * GameMessage constructor.
     *
     * @param Message $message
     */
    public function __construct(Message $message)
    {
        // Clone the message to prevent any changes to the original message affecting this object.
        // This is important because otherwise mutations such as setting the viewed flag after loading this object
        // would affect this object's state as well.
        $this->message = clone $message;
        $this->initialize();
    }

    /**
     * Initialize the message with the key, params, tab and subtab.
     *
     * @return void
     */
    abstract protected function initialize(): void;

    /**
     * Returns whether the message is unread.
     *
     * @return bool
     */
    public function isUnread(): bool
    {
        return !$this->message->viewed;
    }

    /**
     * Get the ID of the message.
     *
     * @return int
     */
    public function getId(): int
    {
        return $this->message->id;
    }

    /**
     * Get the key of the message.
     *
     * @return string
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * When the message was sent, as a timestamp.
     */
    public function getTime(): int
    {
        return (int)$this->message->created_at?->timestamp;
    }

    /**
     * Returns the static sender of the message.
     *
     * @return string
     */
    public function getFrom(): string
    {
        return __('t_messages.' . $this->key . '.from');
    }

    /**
     * Returns the subject of the message.
     *
     * @return string
     */
    public function getSubject(): string
    {
        // Check if all the params are provided by checking all individual param names.
        if ($this->message->params === null) {
            $this->message->params = [];
        }

        $params = $this->checkParams($this->message->params);

        // Get the message subject from the language files.
        $translatedSubject = __('t_messages.' . $this->key . '.subject', $params);

        // Replace placeholders in translated body with actual values.
        return $this->replacePlaceholders($translatedSubject);
    }

    /**
     * Get the body of the message filled with provided params.
     *
     * @return string
     */
    public function getBody(): string
    {
        // Check if all the params are provided by checking all individual param names.
        if ($this->message->params === null) {
            $this->message->params = [];
        }

        $params = $this->checkParams($this->message->params);

        // Certain reserved params such as resources should be formatted with number_format.
        $params = $this->formatReservedParams($params);

        // Get the message body from the language files.
        $translatedBody = __('t_messages.' . $this->key . '.body', $params);

        // Replace placeholders in translated body with actual values.
        return $this->replacePlaceholders($translatedBody);
    }

    /**
     * Figures of the report, for messages that are more than a text.
     *
     * @return array<string, mixed>|null
     */
    public function getDetails(): array|null
    {
        return null;
    }

    /**
     * How the interface refers to a place. A base that no longer exists has no name.
     *
     * @param int|string|null $platformLevel Level of the pirate platform, if it is one.
     * @return array{name: string|null, coordinates: string, type: int}
     */
    protected function place(int $galaxy, int $system, int $position, int $type, int|string|null $platformLevel = null): array
    {
        $name = $platformLevel !== null ? __('t_interface.platforms.name', ['level' => $platformLevel]) : Planet::where(['galaxy' => $galaxy, 'system' => $system, 'planet' => $position, 'planet_type' => $type])->value('name');

        return ['name' => $name, 'coordinates' => "{$galaxy}:{$system}:{$position}", 'type' => $type];
    }

    /**
     * Name and coordinates in a line of text.
     *
     * @param array{name: string|null, coordinates: string, type: int} $place
     */
    protected function describe(array $place): string
    {
        return trim("{$place['name']} [{$place['coordinates']}]");
    }

    /**
     * What a missile strike did to the defenses. Older messages keep it as an array, newer ones as JSON.
     *
     * @return array<int, string>
     */
    protected function defensesHit(): array
    {
        $data = $this->message->params['defenses_data'] ?? [];
        $defenses = is_array($data) ? $data : (json_decode($data, true) ?? []);

        return [__('t_messages.missiles.defenses'), ...($defenses === [] ? [__('t_interface.ui.none')] : array_map(
            fn (array $defense): string => __('t_messages.missiles.defense', [
                ...$defense,
                'name' => isset($defense['object']) ? ObjectService::getObjectByMachineName($defense['object'])->title : $defense['name'],
            ]),
            array_values($defenses),
        ))];
    }

    /**
     * Names and amounts of objects, by their machine name.
     *
     * @param array<string, int> $amounts
     * @return array<int, array{object: string, name: string, amount: int}>
     */
    protected function objects(array $amounts): array
    {
        $objects = [];
        foreach (array_filter($amounts) as $machineName => $amount) {
            $objects[] = ['object' => $machineName, 'name' => ObjectService::getObjectByMachineName($machineName)->title, 'amount' => (int)$amount];
        }

        return $objects;
    }

    /**
     * Get the params that the message requires to be filled.
     *
     * @return array<int, string>
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * Get the tab of the message. This is used to group messages in the game messages page.
     *
     * @return string
     */
    public function getTab(): string
    {
        return $this->tab;
    }

    /**
     * Get the subtab of the message. This is used to group messages in the game messages page.
     *
     * @return string
     */
    public function getSubtab(): string
    {
        return $this->subtab;
    }

    /**
     * Check the provided params and fill in missing ones with "?undefined?".
     *
     * @param array<string, string> $params
     * @return array<string, string>
     */
    protected function checkParams(array $params): array
    {
        // Check if all the params are provided by checking all individual param names.
        foreach ($this->params as $param) {
            if (!array_key_exists($param, $params)) {
                // Replace param in message with "?undefined?" to indicate that the param is missing.
                $params[$param] = '?undefined?';
            }
        }

        return $params;
    }

    /**
     * Format reserved params such as resources.
     *
     * @param array<string, string> $params
     * @return array<string, string>
     */
    protected function formatReservedParams(array $params): array
    {
        // Certain reserved params such as resources should be formatted with number_format.
        foreach ($params as $key => $value) {
            // Objects are kept by machine name, so that each player reads them in their language.
            if (in_array($key, ['ship_name', 'item'], true) && Lang::has("t_resources.{$value}.title")) {
                $params[$key] = __("t_resources.{$value}.title") . (isset($params['quality']) ? ', ' . __("t_interface.ui.qualities.{$params['quality']}") : '');
            }
            if (in_array($key, [
                'metal',
                'crystal',
                'deuterium',
                'harvested_metal',
                'harvested_crystal',
                'harvested_deuterium',
                'storage_capacity',
                'ship_amount',
                'resource_amount',
            ])) {
                $params[$key] = AppUtil::formatNumber((int)$value);
            }
        }

        return $params;
    }

    /**
     * Replace the ids of players and places in a text with their names. The result is plain text:
     * names come from players and are not safe to use as HTML.
     */
    protected function replacePlaceholders(string $text): string
    {
        return preg_replace_callback_array([
            '/\[player\](\d+)\[\/player\]/' => fn (array $match): string => User::find((int)$match[1])->username ?? __('Unknown'),
            '/\[planet\](\d+)\[\/planet\]/' => fn (array $match): string => $this->planetName((int)$match[1]),
            '/\[(coordinates|debrisfield)\](\d+:\d+:\d+)\[\/\1\]/' => fn (array $match): string => ($match[1] === 'debrisfield' ? __('t_interface.ui.debris') . ' ' : '') . "[{$match[2]}]",
        ], $text) ?? '';
    }

    /**
     * Current name of a base, or the one it had when the message was sent.
     */
    protected function base(int $planetId, string $name, string $coordinates): string
    {
        return $planetId > 0 ? $this->planetName($planetId) : "{$name} [{$coordinates}]";
    }

    private function planetName(int $planetId): string
    {
        $planet = Planet::find($planetId);

        return $planet === null ? __('Unknown Base') : "{$planet->name} [{$planet->galaxy}:{$planet->system}:{$planet->planet}]";
    }
}
