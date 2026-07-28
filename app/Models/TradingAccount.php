<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\TradingAccountStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;

/**
 * TradingAccount — Represents a user's configured broker trading account.
 *
 * SECURITY — AES-256 Encryption at Rest:
 * The 'credentials' attribute is cast as 'encrypted:array'.
 * Laravel uses the APP_KEY (AES-256-CBC) to transparently encrypt on write
 * and decrypt on read. The ciphertext is stored in the 'credentials' TEXT column.
 * Raw credentials are NEVER stored in plaintext. NEVER log this attribute.
 *
 * DATA ISOLATION:
 * All queries against this model MUST go through TradingAccountRepository,
 * which enforces where('user_id', auth()->id()) on every method.
 * The Model itself does not enforce this — the Repository does.
 *
 * BROKER CONNECTION:
 * This model does NOT connect to any broker directly.
 * The Python Playwright service reads credentials from the shared DB,
 * connects to the broker website, and updates status/balance back to this table.
 *
 * @property int                   $id
 * @property int                   $user_id
 * @property string                $broker_identifier
 * @property string                $name
 * @property AccountType           $account_type
 * @property array|null            $credentials         AES-256 encrypted at rest
 * @property float                 $balance
 * @property float                 $equity
 * @property string                $currency
 * @property bool                  $is_active
 * @property TradingAccountStatus  $status
 * @property string|null           $last_error
 * @property string|null           $notes
 * @property \Carbon\Carbon|null   $last_synced_at
 * @property \Carbon\Carbon|null   $last_trade_at
 * @property \Carbon\Carbon        $created_at
 * @property \Carbon\Carbon        $updated_at
 * @property \Carbon\Carbon|null   $deleted_at
 */
final class TradingAccount extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'trading_accounts';

    /**
     * Mass-assignable attributes.
     * 'credentials' is intentionally included — the cast handles encryption.
     * 'is_active' is NOT here — it is toggled via a dedicated repository method
     * to ensure only one account is active per user at a time.
     */
    protected $fillable = [
        'user_id',
        'broker_identifier',
        'name',
        'account_type',
        'credentials',
        'balance',
        'equity',
        'currency',
        'status',
        'last_error',
        'notes',
        'last_synced_at',
        'last_trade_at',
    ];

    /**
     * Attribute casts.
     *
     * CRITICAL: 'credentials' => 'encrypted:array'
     * This is the single line that enforces AES-256 encryption at rest.
     * On save: PHP array → JSON → AES-256 encrypt → store ciphertext.
     * On read: ciphertext → AES-256 decrypt → JSON → PHP array.
     * Zero plaintext ever written to the database column.
     */
    protected $casts = [
        'credentials'   => 'encrypted:array',
        'balance'       => 'float',
        'equity'        => 'float',
        'is_active'     => 'boolean',
        'status'        => TradingAccountStatus::class,
        'account_type'  => AccountType::class,
        'last_synced_at'=> 'datetime',
        'last_trade_at' => 'datetime',
    ];

    /**
     * Attributes that must NEVER appear in logs, JSON exports, or error traces.
     * 'credentials' is hidden even though it is encrypted — defense in depth.
     */
    protected $hidden = [
        'credentials',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * The user who owns this trading account.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Filter to only the currently active account.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Filter to verified/healthy accounts only.
     */
    public function scopeVerified($query)
    {
        return $query->where('status', TradingAccountStatus::VERIFIED->value);
    }

    /**
     * Filter by broker identifier.
     */
    public function scopeForBroker($query, string $brokerIdentifier)
    {
        return $query->where('broker_identifier', $brokerIdentifier);
    }

    /**
     * Filter to live accounts only.
     */
    public function scopeLive($query)
    {
        return $query->where('account_type', AccountType::LIVE->value);
    }

    /**
     * Filter to demo accounts only.
     */
    public function scopeDemo($query)
    {
        return $query->where('account_type', AccountType::DEMO->value);
    }

    // -------------------------------------------------------------------------
    // Computed Attribute Methods
    // -------------------------------------------------------------------------

    /**
     * Retrieve a specific credential field by key.
     * Avoids exposing the full credentials array when only one field is needed.
     *
     * SECURITY: Never log the return value of this method.
     *
     * @param  string  $key
     * @param  mixed   $default
     * @return mixed
     */
    public function getCredential(string $key, mixed $default = null): mixed
    {
        $credentials = $this->credentials;

        if (!is_array($credentials)) {
            return $default;
        }

        return $credentials[$key] ?? $default;
    }

    /**
     * Whether this account has encrypted credentials stored.
     */
    public function hasCredentials(): bool
    {
        $credentials = $this->credentials;
        return is_array($credentials) && !empty($credentials);
    }

    /**
     * Whether the account is currently healthy and ready for trading.
     */
    public function isReady(): bool
    {
        return $this->is_active
            && $this->status->isHealthy()
            && $this->hasCredentials();
    }

    /**
     * Human-readable broker name derived from identifier.
     * Falls back to config if available, otherwise formats the identifier.
     */
    public function getBrokerDisplayNameAttribute(): string
    {
        return config(
            "brokers.integrations.{$this->broker_identifier}.display_name",
            ucwords(str_replace('_', ' ', $this->broker_identifier))
        );
    }

    /**
     * Returns the broker type (api | automated | simulator) from config.
     */
    public function getBrokerTypeAttribute(): string
    {
        return config(
            "brokers.integrations.{$this->broker_identifier}.type",
            'unknown'
        );
    }

    /**
     * Whether this account belongs to the simulator broker.
     */
    public function isSimulated(): bool
    {
        return $this->broker_identifier === 'simulator';
    }

    /**
     * Return a safe, credential-free array representation for API/dashboard responses.
     * Never include the 'credentials' key in outward-facing serialization.
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        return [
            'id'                  => $this->id,
            'broker_identifier'   => $this->broker_identifier,
            'broker_display_name' => $this->broker_display_name,
            'broker_type'         => $this->broker_type,
            'name'                => $this->name,
            'account_type'        => $this->account_type->value,
            'account_type_label'  => $this->account_type->label(),
            'balance'             => $this->balance,
            'equity'              => $this->equity,
            'currency'            => $this->currency,
            'is_active'           => $this->is_active,
            'is_ready'            => $this->isReady(),
            'has_credentials'     => $this->hasCredentials(),
            'is_simulated'        => $this->isSimulated(),
            'status'              => $this->status->value,
            'status_label'        => $this->status->label(),
            'last_error'          => $this->last_error,
            'notes'               => $this->notes,
            'last_synced_at'      => $this->last_synced_at?->toISOString(),
            'last_trade_at'       => $this->last_trade_at?->toISOString(),
            'created_at'          => $this->created_at->toISOString(),
        ];
    }
}
