<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Something that a player has done in the campaign: an objective, a chapter or all of it.
 *
 * @property int $id
 * @property int $user_id
 * @property string $step
 * @property int $done_at
 * @property bool $rewarded Whether its reward has arrived.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'step', 'done_at', 'rewarded'])]
class StoryStep extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['rewarded' => 'boolean'];
    }
}
