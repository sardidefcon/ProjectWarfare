<?php

namespace OGame\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Lab404\Impersonate\Models\Impersonate;
use OGame\Enums\Absence;
use OGame\Enums\CharacterClass;
use OGame\Notifications\ConfirmEmail;
use OGame\Notifications\ResetPassword;
use OGame\Services\SettingsService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

/**
 *
 *
 * @property int $id
 * @property string $username
 * @property string $avatar Portrait of the player, one of config/avatars.php or one that they have won.
 * @property string|null $frame Around the portrait. This and what follows are of config/cosmetics.php.
 * @property string|null $title
 * @property string|null $emblem
 * @property string|null $flag
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property string|null $two_factor_confirmed_at
 * @property string $lang
 * @property string|null $last_ip
 * @property string|null $time
 * @property string|null $register_ip
 * @property string|null $register_time
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $planet_current
 * @property int|null $alliance_id
 * @property Carbon|null $alliance_left_at
 * @property Carbon|null $outlaw_until
 * @property-read Alliance|null $alliance
 * @property-read Highscore|null $highscore
 * @property int $dark_matter
 * @property int $merits What missions have given since the beginning. Those of each season are in PlayerSeason.
 * @property bool|null $story_guide Whether Captain Varga explains things. Null until they answer her welcome.
 * @property int $tactical_retreat_ratio
 * @property Carbon|null $dark_matter_last_regen
 * @property bool $vacation_mode
 * @property Carbon|null $vacation_mode_activated_at
 * @property Carbon|null $vacation_mode_until
 * @property int|null $character_class
 * @property bool $character_class_free_used
 * @property Carbon|null $character_class_changed_at
 * @property Carbon|null $class_change_until Until when a change of class is free.
 * @property bool $first_login
 * @property bool $commander_created
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read UserTech|null $tech
 * @property-read SimulatedPlayer|null $simulation
 * @method static UserFactory factory($count = null, $state = [])
 * @method static Builder|User newModelQuery()
 * @method static Builder|User newQuery()
 * @method static Builder|User query()
 * @method static Builder|User whereCreatedAt($value)
 * @method static Builder|User whereEmail($value)
 * @method static Builder|User whereId($value)
 * @method static Builder|User whereLang($value)
 * @method static Builder|User whereLastIp($value)
 * @method static Builder|User wherePassword($value)
 * @method static Builder|User wherePlanetCurrent($value)
 * @method static Builder|User whereRegisterIp($value)
 * @method static Builder|User whereRegisterTime($value)
 * @method static Builder|User whereTime($value)
 * @method static Builder|User whereTwoFactorConfirmedAt($value)
 * @method static Builder|User whereTwoFactorRecoveryCodes($value)
 * @method static Builder|User whereTwoFactorSecret($value)
 * @method static Builder|User whereUpdatedAt($value)
 * @method static Builder|User whereUsername($value)
 * @property-read Collection<int, Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read Collection<int, Role> $roles
 * @property-read int|null $roles_count
 * @method static Builder|User permission($permissions, $without = false)
 * @method static Builder|User role($roles, $guard = null, $without = false)
 * @method static Builder|User withoutPermission($permissions)
 * @method static Builder|User withoutRole($roles, $guard = null)
 * @property string|null $username_updated_at
 * @method static Builder|User whereUsernameUpdatedAt($value)
 * @mixin \Eloquent
 */
#[Fillable([
    'username', 'email', 'password', 'lang', 'espionage_probes_amount',
])]
#[Hidden([
    'password',
])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use HasFactory;
    use HasRoles;
    use Impersonate;
    use Notifiable;

    /**
     * Disable use of default "remember_token" laravel behavior.
     * @var bool
     */
    public $remember_token = false;

    /**
     * Boot method to attach model events.
     */
    protected static function boot(): void
    {
        parent::boot();

        // Automatically assign admin role to the first non-Legor user
        static::created(function (User $user) {
            // Skip Legor
            if ($user->username === 'High Command') {
                return;
            }

            // Check if this is the first non-Legor user
            $nonLegorUserCount = User::where('username', '!=', 'High Command')->where('id', '!=', $user->id)->whereDoesntHave('simulation')->count();

            if ($nonLegorUserCount === 0) {
                // This is the first real user - assign admin role and rename to Admin
                $user->assignRole('admin');
                $user->username = 'Admin';
                $user->save();
            }
        });
    }

    /**
     * Get the user tech record associated with the user.
     *
     * @return HasOne
     */
    public function tech(): HasOne
    {
        return $this->hasOne(UserTech::class);
    }

    /**
     * Get the dark matter transactions for the user.
     *
     * @return HasMany
     */
    public function darkMatterTransactions()
    {
        return $this->hasMany(DarkMatterTransaction::class);
    }

    /**
     * Get the highscore record associated with the user.
     *
     * @return HasOne
     */
    public function highscore(): HasOne
    {
        return $this->hasOne(Highscore::class, 'player_id');
    }

    /**
     * Get the alliance that the user belongs to.
     *
     * @return BelongsTo
     */
    public function alliance(): BelongsTo
    {
        return $this->belongsTo(Alliance::class, 'alliance_id');
    }

    /**
     * Only for players run by the game.
     */
    public function simulation(): HasOne
    {
        return $this->hasOne(SimulatedPlayer::class);
    }

    /**
     * Whether the player is run by the game. Nobody is there to read messages.
     */
    public function isSimulated(): bool
    {
        return $this->simulation !== null;
    }

    /**
     * Why the player is not there, as everybody can see it.
     */
    public function absence(): Absence|null
    {
        return Absence::of((int)$this->time, (bool)$this->vacation_mode);
    }

    /**
     * Whether the player has been away for at least a week, on vacation or not.
     */
    public function isInactive(): bool
    {
        return Absence::of((int)$this->time, false) !== null;
    }

    /**
     * Whether the player goes without newbie protection for having attacked somebody much stronger.
     */
    public function isOutlaw(): bool
    {
        return $this->outlaw_until !== null && $this->outlaw_until->isFuture();
    }

    /**
     * Where notifications by mail go. Players run by the game have no mailbox.
     */
    public function routeNotificationForMail(): string|null
    {
        return $this->isSimulated() ? null : $this->email;
    }

    /**
     * Check if the user is currently online.
     * A user is considered online if they were active within the last 15 minutes.
     *
     * @return bool
     */
    public function isOnline(): bool
    {
        if (!$this->time) {
            return false;
        }

        // User is online if last activity was within 15 minutes (900 seconds)
        $lastActivity = (int)$this->time;
        $currentTime = time();
        $timeDifference = $currentTime - $lastActivity;

        return $timeDifference <= 900; // 15 minutes
    }

    /**
     * Get the user's character class as an enum.
     *
     * @return CharacterClass|null
     */
    public function getCharacterClassEnum(): CharacterClass|null
    {
        if ($this->character_class === null) {
            return null;
        }

        return CharacterClass::tryFrom($this->character_class);
    }

    /**
     * Check if user is a Collector.
     *
     * @return bool
     */
    public function isCollector(): bool
    {
        return $this->character_class === CharacterClass::COLLECTOR->value;
    }

    /**
     * Check if user is a General.
     *
     * @return bool
     */
    public function isGeneral(): bool
    {
        return $this->character_class === CharacterClass::GENERAL->value;
    }

    /**
     * Check if user is a Discoverer.
     *
     * @return bool
     */
    public function isDiscoverer(): bool
    {
        return $this->character_class === CharacterClass::DISCOVERER->value;
    }

    /**
     * Check if user has a character class selected.
     *
     * @return bool
     */
    public function hasCharacterClass(): bool
    {
        return $this->character_class !== null;
    }

    /**
     * All ban records for this user.
     *
     * @return HasMany
     */
    public function bans(): HasMany
    {
        return $this->hasMany(Ban::class);
    }

    /**
     * Returns the current active ban, or null if the user is not banned.
     *
     * @return Ban|null
     */
    public function currentBan(): Ban|null
    {
        /** @var Ban|null $ban */
        $ban = $this->bans()
            ->where('canceled', false)
            ->where(function ($q) {
                $q->whereNull('banned_until')
                    ->orWhere('banned_until', '>', now());
            })
            ->latest()
            ->first();

        return $ban;
    }

    /**
     * Check if the user is currently banned.
     */
    public function isBanned(): bool
    {
        return $this->bans()
            ->where('canceled', false)
            ->where(function ($q) {
                $q->whereNull('banned_until')
                    ->orWhere('banned_until', '>', now());
            })
            ->exists();
    }

    /**
     * The language of the emails they receive.
     */
    public function preferredLocale(): string
    {
        return $this->lang;
    }

    /**
     * Sends the link that confirms the email address, on servers that ask for it.
     */
    public function sendEmailVerificationNotification(): void
    {
        if (resolve(SettingsService::class)->confirmEmailOn()) {
            $this->notify(new ConfirmEmail());
        }
    }

    /**
     * Sends the link to choose a new password.
     *
     * @param string $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));
    }

    /**
     * Only admins can impersonate other users.
     */
    public function canImpersonate(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Users can be impersonated except when they are the same as the impersonator (enforced in UI).
     */
    public function canBeImpersonated(): bool
    {
        // Entering would make an inactive player active.
        return !$this->isSimulated();
    }

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'vacation_mode' => 'boolean',
            'story_guide' => 'boolean',
            'vacation_mode_activated_at' => 'datetime',
            'vacation_mode_until' => 'datetime',
            'dark_matter_last_regen' => 'datetime',
            'character_class_free_used' => 'boolean',
            'character_class_changed_at' => 'datetime',
            'class_change_until' => 'datetime',
            'first_login' => 'boolean',
            'commander_created' => 'boolean',
            'alliance_left_at' => 'datetime',
            'outlaw_until' => 'datetime',
        ];
    }
}
