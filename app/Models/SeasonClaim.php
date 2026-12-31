<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A reward of a season that a player has collected.
 *
 * @property int $id
 * @property int $user_id
 * @property int $season
 * @property int $level
 * @property 'free'|'pass' $track
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'season', 'level', 'track'])]
class SeasonClaim extends Model
{
}
