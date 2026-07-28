<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Strategy — The core execution pipeline configuration.
 *
 * A Strategy wires together three things:
 *   1. A Telegram Session  → where signal messages are scraped from.
 *   2. A Telegram Channel  → the specific channel within that session.
 *   3. A Trading Account   → the broker account that executes the trades.
 *
 * DATA ISOLATION:
 * All queries MUST include ->where('user_id', auth()->id()).
 * This model does not self-enforce isolation — the Controller/Service layer does.
 *
 * RELATIONSHIP TO PYTHON ENGINE:
 * When a strategy is active, the Python service reads:
 *   - telegram_sessions.session_string     → to authenticate with Telegram
 *   - user_telegram_channels.channel_id   → to know which channel to monitor
 *   - user_telegram_channels.strategy_identifier → which parser to use
 *   - trading_accounts.credentials        → to authenticate with the broker
 *
 * @property int              $id
 * @property int              $user_id
 * @property int|null         $trading_account_id
 * @property int|null         $telegram_session_id
 * @property string           $name
 * @property string|null      $description
 * @property array|null       $parameters
 * @property bool             $is_active
 * @property \Carbon\Carbon   $created_at
 * @property \Carbon\Carbon   $updated_at
 */
final class Strategy extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'strategies';

    protected $fillable = [
        'user_id',
        'trading_account_id',
        'telegram_session_id',
        'name',
        'description',
        'parameters',
        'is_active',
    ];

    protected $casts = [
        'parameters' => 'array',
        'is_active'  => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * The user who owns this strategy.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The broker trading account used to execute signals.
     * Nullable — strategy can be created before an account is linked.
     */
    public function tradingAccount(): BelongsTo
    {
        return $this->belongsTo(TradingAccount::class, 'trading_account_id');
    }

    /**
     * The Telegram session that provides the signal source.
     * Nullable — strategy can be created before Telegram is connected.
     */
    public function telegramSession(): BelongsTo
    {
        return $this->belongsTo(TelegramSession::class, 'telegram_session_id');
    }

    /**
     * The Telegram channels assigned to this strategy.
     * A strategy can monitor multiple channels simultaneously.
     */
    public function channels(): HasMany
    {
        return $this->hasMany(TelegramChannel::class, 'strategy_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Strategies that are fully configured and ready to run.
     */
    public function scopeReady($query)
    {
        return $query->whereNotNull('trading_account_id')
                     ->whereNotNull('telegram_session_id')
                     ->where('is_active', true);
    }

    // -------------------------------------------------------------------------
    // Computed Methods
    // -------------------------------------------------------------------------

    /**
     * Whether this strategy has all required components configured.
     * A strategy is "complete" when it has a broker account AND
     * a Telegram session with at least one active channel.
     */
    public function isComplete(): bool
    {
        return $this->trading_account_id !== null
            && $this->telegram_session_id !== null;
    }

    /**
     * Whether the strategy is fully operational:
     * configured + active + broker account is ready + Telegram is connected.
     */
    public function isOperational(): bool
    {
        if (!$this->is_active || !$this->isComplete()) {
            return false;
        }

        $accountReady  = $this->tradingAccount?->isReady() ?? false;
        $sessionActive = $this->telegramSession?->isConnected() ?? false;

        return $accountReady && $sessionActive;
    }

    /**
     * Human-readable configuration status for the UI.
     */
    public function getConfigurationStatusAttribute(): string
    {
        if ($this->isOperational()) {
            return 'Operational';
        }

        if (!$this->trading_account_id) {
            return 'Missing Broker Account';
        }

        if (!$this->telegram_session_id) {
            return 'Missing Signal Source';
        }

        if (!$this->tradingAccount?->isReady()) {
            return 'Broker Account Not Ready';
        }

        if (!$this->telegramSession?->isConnected()) {
            return 'Telegram Not Connected';
        }

        return 'Inactive';
    }

    /**
     * Safe array for API/dashboard responses.
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        return [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'description'          => $this->description,
            'is_active'            => $this->is_active,
            'is_complete'          => $this->isComplete(),
            'is_operational'       => $this->isOperational(),
            'configuration_status' => $this->configuration_status,
            'trading_account'      => $this->tradingAccount?->toSafeArray(),
            'telegram_session'     => $this->telegramSession?->toSafeArray(),
            'channels_count'       => $this->channels()->count(),
            'created_at'           => $this->created_at->toISOString(),
        ];
    }
}
