<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Resources that a base paid in an auction. All bids of a player in the same auction add up.
 *
 * @property int $id
 * @property int $auction_id
 * @property int $user_id
 * @property int $planet_id
 * @property int $metal
 * @property int $crystal
 * @property int $deuterium
 * @property int $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['auction_id', 'user_id', 'planet_id', 'metal', 'crystal', 'deuterium', 'value'])]
class AuctionBid extends Model
{
}
