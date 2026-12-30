<?php

namespace OGame\Services;

use Exception;
use OGame\GameMessages\Abstracts\GameMessage;

/**
 * Describes to the interface the reports and letters that the player has received.
 */
class ReportStateService
{
    public function __construct(private InterfaceStateService $interface, private MessageService $messages, private PlayerService $player, private StoryService $story)
    {
    }

    /**
     * Everything on the reports screen: the frame plus a page of a folder.
     *
     * @param string|null $folder By default the first one with something new
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(string|null $folder = null, int $page = 1): array
    {
        $unread = $this->messages->getUnreadByFolder();
        if ($folder === null || !isset(MessageService::FOLDERS[$folder])) {
            $folder = array_key_first(array_filter($unread)) ?? array_key_first(MessageService::FOLDERS);
        }
        $reports = $this->messages->openFolder($folder, max(1, $page));
        if ($reports->isEmpty() && $page > 1) {
            // The last report of the last page may be gone.
            $reports = $this->messages->openFolder($folder, $reports->lastPage());
        }

        $keys = array_map(fn (GameMessage $message): string => $message->getKey(), $reports->items());
        foreach (['espionage_report' => 'report', 'battle_report' => 'battle'] as $key => $objective) {
            if (in_array($key, $keys)) {
                $this->story->achieve($this->player, $objective);
            }
        }

        return [
            // The frame counts what is new, so it comes after opening the folder.
            ...$this->interface->frame(),
            'reports' => [
                'folder' => $folder,
                'unread' => [...$unread, $folder => 0],
                'list' => array_map($this->report(...), $reports->items()),
                'page' => $reports->currentPage(),
                'pages' => $reports->lastPage(),
                'total' => $reports->total(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function report(GameMessage $message): array
    {
        return [
            'id' => $message->getId(),
            'key' => $message->getKey(),
            'time' => $message->getTime(),
            'new' => $message->isUnread(),
            'from' => $message->getFrom(),
            'subject' => $message->getSubject(),
            'text' => $message->getBody(),
            'details' => $message->getDetails(),
        ];
    }
}
