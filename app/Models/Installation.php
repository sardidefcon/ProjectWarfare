<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use OGame\Enums\InstallationType;

/**
 * A great installation in the middle of a region. It starts in ruins and goes up in levels.
 *
 * @property int $id
 * @property int $galaxy
 * @property int $system
 * @property InstallationType $type
 * @property string|null $mineral The resource that a mine gives: metal or crystal.
 * @property array<int, int> $completions When the works of each level end. The last one can be in the future.
 * @property int $metal What there is for the next level.
 * @property int $crystal
 * @property int $deuterium
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['galaxy', 'system', 'type', 'mineral', 'completions', 'metal', 'crystal', 'deuterium'])]
class Installation extends Model
{
    public function levelAt(int $moment): int
    {
        return count(array_filter($this->completions, fn (int $end): bool => $end <= $moment));
    }

    /**
     * When the works in progress end, or null if there are none.
     */
    public function worksEnd(int $moment): int|null
    {
        $last = $this->completions === [] ? 0 : max($this->completions);

        return $last > $moment ? $last : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => InstallationType::class, 'completions' => 'array'];
    }
}
