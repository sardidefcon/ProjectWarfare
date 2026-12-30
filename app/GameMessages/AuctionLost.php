<?php

namespace OGame\GameMessages;

use OGame\GameMessages\Abstracts\GameMessage;

class AuctionLost extends GameMessage
{
    protected function initialize(): void
    {
        $this->key = 'auction_lost';
        $this->params = ['item'];
        $this->tab = 'economy';
        $this->subtab = 'economy';
    }
}
