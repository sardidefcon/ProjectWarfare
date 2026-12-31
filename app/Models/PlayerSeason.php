<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * How far a player is in a season.
 *
 * @property int $id
 * @property int $user_id
 * @property int $season
 * @property int $merits
 * @property int|null $pass_at When the player bought the pass.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'season', 'merits', 'pass_at'])]
class PlayerSeason extends Model
{
}
