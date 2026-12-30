<?php

namespace OGame\GameMessages;

use OGame\GameMessages\Abstracts\GameMessage;

class PlatformAbandoned extends GameMessage
{
    protected function initialize(): void
    {
        $this->key = 'platform_abandoned';
        $this->params = ['coordinates'];
        $this->tab = 'fleets';
        $this->subtab = 'other';
    }
}
