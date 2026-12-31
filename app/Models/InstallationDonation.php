<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * All that a player has given to an installation.
 *
 * @property int $id
 * @property int $installation_id
 * @property int $user_id
 * @property int $metal
 * @property int $crystal
 * @property int $deuterium
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['installation_id', 'user_id', 'metal', 'crystal', 'deuterium'])]
class InstallationDonation extends Model
{
}
