<?php

namespace OGame\Console\Commands\Scheduler;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use OGame\Services\AuctionService;

/**
 * Settles the auction when its time is over, even if nobody is looking at it.
 */
#[Description('Settles the auction that is over and begins the next one.')]
#[Signature('ogamex:scheduler:advance-auction')]
class AdvanceAuction extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AuctionService $auctions): void
    {
        $auctions->current();
    }
}
