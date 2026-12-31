<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Something that a player has won to show to others.
 *
 * @property int $id
 * @property int $user_id
 * @property string $kind One of the kinds of config/cosmetics.php.
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'kind', 'name'])]
class UserCosmetic extends Model
{
}
