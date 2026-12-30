<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An oil platform taken by the pirates of the Black Tide. It stays in the table for a while
 * after it is gone, because fleets may still be on their way to it.
 *
 * @property int $id
 * @property int $galaxy
 * @property int $system
 * @property int $level
 * @property int|null $user_id Only this player sees it, or null for everyone.
 * @property array<string, int> $units Garrison, by machine name.
 * @property int $fuel
 * @property int $influence
 * @property int $expires_at
 * @property int|null $destroyed_at
 * @property int|null $destroyed_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['galaxy', 'system', 'level', 'user_id', 'units', 'fuel', 'influence', 'expires_at', 'destroyed_at', 'destroyed_by'])]
class PiratePlatform extends Model
{
    /**
     * Whether the pirates were still there at a given time.
     */
    public function standsAt(int $time): bool
    {
        return !$this->isDestroyedAt($time) && $this->expires_at > $time;
    }

    public function isDestroyedAt(int $time): bool
    {
        return $this->destroyed_at !== null && $this->destroyed_at <= $time;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['units' => 'array'];
    }
}
