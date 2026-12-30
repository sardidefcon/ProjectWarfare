<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An officer that a player has hired, now or in the past.
 *
 * @property int $id
 * @property int $user_id
 * @property string $officer
 * @property int $hired_from
 * @property int $hired_until
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'officer', 'hired_from', 'hired_until'])]
class UserOfficer extends Model
{
}
