<?php

namespace OGame\GameMessages;

use OGame\GameMessages\Abstracts\GameMessage;

class PlatformDestroyed extends GameMessage
{
    protected function initialize(): void
    {
        $this->key = 'platform_destroyed';
        $this->params = ['coordinates'];
        $this->tab = 'fleets';
        $this->subtab = 'other';
    }

    /**
     * Mentions the wreckage, in case the player wants to send salvage ships.
     */
    public function getBody(): string
    {
        return parent::getBody() . (($this->message->params['wreckage'] ?? false) ? ' ' . __('t_messages.platform_destroyed.wreckage') : '');
    }
}
