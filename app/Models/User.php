<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;


/**
 * User Model
 *
 * Core authentication model. Kept minimal — only auth-related
 * fields live here. Extended information lives in UserProfile
 * and UserSetting models.
 *
 * @property int         $id
 * @property string      $name
 * @property string      $email
 * @property string|null $email_verified_at
 * @property string      $password
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 *
 * @property-read UserProfile|null $profile
 * @property-read UserSetting|null $setting
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     * Never expose password or remember token in API responses.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'created_at'        => 'datetime',
        'updated_at'        => 'datetime',
    ];

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    /**
     * Get the user's extended profile.
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * Get the user's platform settings.
     */
    public function setting(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    // =========================================================================
    // ACCESSORS
    // =========================================================================

    /**
     * Get the user's timezone from their profile.
     * Falls back to UTC if no profile exists.
     */
    public function getTimezoneAttribute(): string
    {
        return $this->profile?->timezone ?? 'UTC';
    }

    /**
     * Get the user's currency symbol from their settings.
     * Falls back to $ if no settings exist.
     */
    public function getCurrencySymbolAttribute(): string
    {
        return $this->setting?->currency_symbol ?? '$';
    }

    /**
     * Get the user's currency code from their settings.
     * Falls back to USD if no settings exist.
     */
    public function getCurrencyAttribute(): string
    {
        return $this->setting?->currency ?? 'USD';
    }

    /**
     * Get initials from the user's name for avatar fallback.
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', trim($this->name));
        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }
        return strtoupper(substr($this->name, 0, 2));
    }

        // Inside the User class body:

    /**
     * Route notifications for the TxtConnect SMS channel.
     * Called by TxtConnectSmsChannel before sending.
     *
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return string|null
     */
    public function routeNotificationForTxtConnect(mixed $notification): ?string
    {
        // Return E.164 formatted phone number, e.g. +447911123456
        return $this->phone ?? null;
    }

    /**
     * The user's notification settings relationship.
     */
    public function notificationSettings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(NotificationSetting::class);
    }
}
