<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The container that a player opened on a day.
 *
 * @property int $id
 * @property int $user_id
 * @property string $day
 * @property string $item
 * @property string $quality
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'day', 'item', 'quality'])]
class UserImport extends Model
{
}
