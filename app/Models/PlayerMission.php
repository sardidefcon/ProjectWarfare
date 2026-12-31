<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A mission of the day or of the week that a player has.
 *
 * @property int $id
 * @property int $user_id
 * @property 'day'|'week' $period
 * @property int $slot Place among those of the same day or week. The one for playing that day is 0.
 * @property string $kind
 * @property int $goal
 * @property int $progress
 * @property int $merits
 * @property int $influence
 * @property int $starts_at
 * @property int $expires_at
 * @property int|null $done_at
 * @property int|null $claimed_at When the player collected its reward.
 * @property int|null $changed_at When the player asked for it instead of another one.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'period', 'slot', 'kind', 'goal', 'progress', 'merits', 'influence', 'starts_at', 'expires_at', 'done_at', 'claimed_at', 'changed_at'])]
class PlayerMission extends Model
{
}
