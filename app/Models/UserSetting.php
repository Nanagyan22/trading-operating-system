<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UserSetting Model
 *
 * Stores platform preferences for a user.
 * Every user has exactly one settings row.
 *
 * @property int     $id
 * @property int     $user_id
 * @property string  $currency
 * @property string  $currency_symbol
 * @property string  $date_format
 * @property string  $time_format
 * @property string  $number_format
 * @property string  $theme
 * @property bool    $email_notifications
 * @property bool    $sms_notifications
 * @property bool    $trade_notifications
 * @property bool    $signal_notifications
 * @property bool    $risk_notifications
 * @property bool    $daily_report_email
 * @property bool    $weekly_report_email
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 *
 * @property-read User $user
 */
class UserSetting extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'currency',
        'currency_symbol',
        'date_format',
        'time_format',
        'number_format',
        'theme',
        'email_notifications',
        'sms_notifications',
        'trade_notifications',
        'signal_notifications',
        'risk_notifications',
        'daily_report_email',
        'weekly_report_email',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_notifications'  => 'boolean',
        'sms_notifications'    => 'boolean',
        'trade_notifications'  => 'boolean',
        'signal_notifications' => 'boolean',
        'risk_notifications'   => 'boolean',
        'daily_report_email'   => 'boolean',
        'weekly_report_email'  => 'boolean',
        'created_at'           => 'datetime',
        'updated_at'           => 'datetime',
    ];

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    /**
     * The user these settings belong to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // STATIC HELPERS
    // =========================================================================

    /**
     * Get available currency options with their symbols.
     *
     * @return array<string, array{symbol: string, name: string}>
     */
    public static function getCurrencyOptions(): array
    {
        return [
            'USD' => ['symbol' => '$',  'name' => 'US Dollar'],
            'EUR' => ['symbol' => '€',  'name' => 'Euro'],
            'GBP' => ['symbol' => '£',  'name' => 'British Pound'],
            'JPY' => ['symbol' => '¥',  'name' => 'Japanese Yen'],
            'AUD' => ['symbol' => 'A$', 'name' => 'Australian Dollar'],
            'CAD' => ['symbol' => 'C$', 'name' => 'Canadian Dollar'],
            'CHF' => ['symbol' => 'Fr', 'name' => 'Swiss Franc'],
            'CNY' => ['symbol' => '¥',  'name' => 'Chinese Yuan'],
            'INR' => ['symbol' => '₹',  'name' => 'Indian Rupee'],
            'KES' => ['symbol' => 'KSh','name' => 'Kenyan Shilling'],
            'NGN' => ['symbol' => '₦',  'name' => 'Nigerian Naira'],
            'ZAR' => ['symbol' => 'R',  'name' => 'South African Rand'],
            'GHS' => ['symbol' => '₵',  'name' => 'Ghanaian Cedi'],
            'TZS' => ['symbol' => 'TSh','name' => 'Tanzanian Shilling'],
            'UGX' => ['symbol' => 'USh','name' => 'Ugandan Shilling'],
            'EGP' => ['symbol' => 'E£', 'name' => 'Egyptian Pound'],
            'MAD' => ['symbol' => 'د.م','name' => 'Moroccan Dirham'],
            'AED' => ['symbol' => 'د.إ','name' => 'UAE Dirham'],
            'SGD' => ['symbol' => 'S$', 'name' => 'Singapore Dollar'],
            'MYR' => ['symbol' => 'RM', 'name' => 'Malaysian Ringgit'],
            'BRL' => ['symbol' => 'R$', 'name' => 'Brazilian Real'],
            'MXN' => ['symbol' => '$',  'name' => 'Mexican Peso'],
        ];
    }

    /**
     * Get available date format options.
     *
     * @return array<string, string>
     */
    public static function getDateFormatOptions(): array
    {
        $today = now();
        return [
            'Y-m-d'   => $today->format('Y-m-d')   . ' (YYYY-MM-DD)',
            'd/m/Y'   => $today->format('d/m/Y')   . ' (DD/MM/YYYY)',
            'm/d/Y'   => $today->format('m/d/Y')   . ' (MM/DD/YYYY)',
            'd-m-Y'   => $today->format('d-m-Y')   . ' (DD-MM-YYYY)',
            'd M Y'   => $today->format('d M Y')   . ' (DD Mon YYYY)',
            'M d, Y'  => $today->format('M d, Y')  . ' (Mon DD, YYYY)',
        ];
    }

    /**
     * Get available time format options.
     *
     * @return array<string, string>
     */
    public static function getTimeFormatOptions(): array
    {
        $now = now();
        return [
            'H:i'   => $now->format('H:i')   . ' (24-hour)',
            'H:i:s' => $now->format('H:i:s') . ' (24-hour with seconds)',
            'h:i A' => $now->format('h:i A') . ' (12-hour)',
            'h:i:s A' => $now->format('h:i:s A') . ' (12-hour with seconds)',
        ];
    }

    /**
     * Resolve the currency symbol for a given currency code.
     */
    public static function symbolForCurrency(string $currencyCode): string
    {
        $options = self::getCurrencyOptions();
        return $options[$currencyCode]['symbol'] ?? '$';
    }
}
