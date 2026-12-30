<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An item that raises the production of a resource at a base, now or in the past.
 *
 * @property int $id
 * @property int $planet_id
 * @property string $resource
 * @property string $quality
 * @property int $percent
 * @property int $starts_at
 * @property int $ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['planet_id', 'resource', 'quality', 'percent', 'starts_at', 'ends_at'])]
class PlanetBooster extends Model
{
}
