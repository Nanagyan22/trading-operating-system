<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UserProfile Model
 *
 * Represents the extended personal information for a user.
 * Every user has exactly one profile row.
 *
 * @property int         $id
 * @property int         $user_id
 * @property string|null $display_name
 * @property string|null $phone
 * @property string|null $country
 * @property string      $timezone
 * @property string|null $bio
 * @property string|null $avatar_path
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 *
 * @property-read User   $user
 * @property-read string $avatar_url
 * @property-read string $display_label
 */
class UserProfile extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'display_name',
        'phone',
        'country',
        'timezone',
        'bio',
        'avatar_path',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    /**
     * The user this profile belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // ACCESSORS
    // =========================================================================

    /**
     * Get the full URL to the user's avatar.
     * Returns a generated default avatar URL if no avatar is set.
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar_path && \Storage::disk('public')->exists($this->avatar_path)) {
            return \Storage::disk('public')->url($this->avatar_path);
        }

        // Return a consistent default avatar using UI Avatars API
        $name = urlencode($this->display_label);
        return "https://ui-avatars.com/api/?name={$name}&size=200&background=0284c7&color=ffffff&bold=true";
    }

    /**
     * Get the best display label for this user.
     * Returns display_name if set, otherwise falls back to user's name.
     */
    public function getDisplayLabelAttribute(): string
    {
        if (!empty($this->display_name)) {
            return $this->display_name;
        }

        return $this->user?->name ?? 'User';
    }

    /**
     * Get a list of all valid PHP timezones for select dropdowns.
     *
     * @return array<string, string>
     */
    public static function getTimezoneOptions(): array
    {
        $timezones = \DateTimeZone::listIdentifiers();
        $options   = [];

        foreach ($timezones as $timezone) {
            $dt     = new \DateTime('now', new \DateTimeZone($timezone));
            $offset = $dt->format('P');
            $options[$timezone] = "(UTC{$offset}) {$timezone}";
        }

        asort($options);

        return $options;
    }

    /**
     * Get a curated list of country names for select dropdowns.
     *
     * @return array<string, string>
     */
    public static function getCountryOptions(): array
    {
        return [
            'Afghanistan'          => 'Afghanistan',
            'Albania'              => 'Albania',
            'Algeria'              => 'Algeria',
            'Argentina'            => 'Argentina',
            'Australia'            => 'Australia',
            'Austria'              => 'Austria',
            'Bangladesh'           => 'Bangladesh',
            'Belgium'              => 'Belgium',
            'Brazil'               => 'Brazil',
            'Canada'               => 'Canada',
            'Chile'                => 'Chile',
            'China'                => 'China',
            'Colombia'             => 'Colombia',
            'Czech Republic'       => 'Czech Republic',
            'Denmark'              => 'Denmark',
            'Egypt'                => 'Egypt',
            'Ethiopia'             => 'Ethiopia',
            'Finland'              => 'Finland',
            'France'               => 'France',
            'Germany'              => 'Germany',
            'Ghana'                => 'Ghana',
            'Greece'               => 'Greece',
            'Hungary'              => 'Hungary',
            'India'                => 'India',
            'Indonesia'            => 'Indonesia',
            'Iran'                 => 'Iran',
            'Iraq'                 => 'Iraq',
            'Ireland'              => 'Ireland',
            'Israel'               => 'Israel',
            'Italy'                => 'Italy',
            'Japan'                => 'Japan',
            'Jordan'               => 'Jordan',
            'Kenya'                => 'Kenya',
            'Malaysia'             => 'Malaysia',
            'Mexico'               => 'Mexico',
            'Morocco'              => 'Morocco',
            'Netherlands'          => 'Netherlands',
            'New Zealand'          => 'New Zealand',
            'Nigeria'              => 'Nigeria',
            'Norway'               => 'Norway',
            'Pakistan'             => 'Pakistan',
            'Peru'                 => 'Peru',
            'Philippines'          => 'Philippines',
            'Poland'               => 'Poland',
            'Portugal'             => 'Portugal',
            'Romania'              => 'Romania',
            'Russia'               => 'Russia',
            'Saudi Arabia'         => 'Saudi Arabia',
            'Senegal'              => 'Senegal',
            'Singapore'            => 'Singapore',
            'South Africa'         => 'South Africa',
            'South Korea'          => 'South Korea',
            'Spain'                => 'Spain',
            'Sri Lanka'            => 'Sri Lanka',
            'Sweden'               => 'Sweden',
            'Switzerland'          => 'Switzerland',
            'Tanzania'             => 'Tanzania',
            'Thailand'             => 'Thailand',
            'Tunisia'              => 'Tunisia',
            'Turkey'               => 'Turkey',
            'Uganda'               => 'Uganda',
            'Ukraine'              => 'Ukraine',
            'United Arab Emirates' => 'United Arab Emirates',
            'United Kingdom'       => 'United Kingdom',
            'United States'        => 'United States',
            'Venezuela'            => 'Venezuela',
            'Vietnam'              => 'Vietnam',
            'Zimbabwe'             => 'Zimbabwe',
        ];
    }
}
