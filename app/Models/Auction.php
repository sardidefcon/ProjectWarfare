<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An item that goes to the player who bids the most resources.
 *
 * @property int $id
 * @property string $item
 * @property string $quality
 * @property int $minimum
 * @property int $ends_at
 * @property int|null $closed_at
 * @property int|null $winner_id
 * @property Collection<int, AuctionBid> $bids
 * @property User|null $winner
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['item', 'quality', 'minimum', 'ends_at', 'closed_at', 'winner_id'])]
class Auction extends Model
{
    /**
     * @return HasMany<AuctionBid, $this>
     */
    public function bids(): HasMany
    {
        return $this->hasMany(AuctionBid::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }
}
