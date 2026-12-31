<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use OGame\Enums\SimulatedState;

/**
 * Marks an account as run by the game, and says how.
 *
 * @property int $id
 * @property int $user_id
 * @property SimulatedState $state
 * @property int $level Development, as in config/simulated.php.
 * @property int|null $grows_at When it reaches the next level, or null if it does not.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'state', 'level', 'grows_at'])]
class SimulatedPlayer extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['state' => SimulatedState::class];
    }
}
