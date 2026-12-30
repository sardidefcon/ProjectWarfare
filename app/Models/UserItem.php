<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Items of the shop that a player owns and has not used yet.
 *
 * @property int $id
 * @property int $user_id
 * @property string $item
 * @property string $quality
 * @property int $amount
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'item', 'quality', 'amount'])]
class UserItem extends Model
{
}
