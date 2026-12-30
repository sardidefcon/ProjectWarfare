<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The last pretended attack on a base of a player.
 *
 * @property int $id
 * @property int $user_id
 * @property int $planet_id
 * @property int $started_at
 * @property int $hits_at
 * @property bool|null $saved Whether no ship was in port, or null until the attack has passed.
 * @property int $ships Those that were still in port.
 * @property int $exposed Resources that would have been lost.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'planet_id', 'started_at', 'hits_at', 'saved', 'ships', 'exposed'])]
class StoryDrill extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['saved' => 'boolean'];
    }
}
