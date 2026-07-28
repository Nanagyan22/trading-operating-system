<?php

// app/Models/RiskSetting.php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskSetting extends Model
{
    /**
     * This table uses only updated_at — no created_at column.
     */
    public const CREATED_AT = null;
    public const UPDATED_AT = 'updated_at';

    protected $table = 'risk_settings';

    protected $fillable = [
        'user_id',
        'trading_account_id',
        'max_daily_loss',
        'max_daily_trades',
        'stop_trading_on_breach',
        'is_circuit_broken',
        'circuit_broken_at',
    ];

    protected $casts = [
        'max_daily_loss'         => 'decimal:2',
        'max_daily_trades'       => 'integer',
        'stop_trading_on_breach' => 'boolean',
        'is_circuit_broken'      => 'boolean',
        'circuit_broken_at'      => 'datetime',
        'updated_at'             => 'datetime',
    ];

    // =========================================================================
    // Relationships
    // =========================================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tradingAccount(): BelongsTo
    {
        return $this->belongsTo(TradingAccount::class);
    }

    // =========================================================================
    // Helper / Business Logic Methods
    // =========================================================================

    /**
     * Whether this account is currently locked by the circuit breaker.
     */
    public function isLocked(): bool
    {
        return $this->is_circuit_broken;
    }

    /**
     * Whether the account is currently allowed to trade.
     */
    public function canTrade(): bool
    {
        return ! $this->is_circuit_broken;
    }

    /**
     * Whether any daily limits have been configured (non-zero).
     */
    public function hasActiveLimits(): bool
    {
        return $this->max_daily_loss > 0 || $this->max_daily_trades > 0;
    }

    /**
     * Human-readable time since the circuit was broken.
     * Returns null when the circuit is not broken.
     */
    public function circuitBrokenSince(): ?string
    {
        if (! $this->is_circuit_broken || $this->circuit_broken_at === null) {
            return null;
        }

        return $this->circuit_broken_at->diffForHumans();
    }

    /**
     * Calculate what percentage of the daily loss limit has been consumed.
     * Returns 0 when no limit is set.
     *
     * @param  float  $currentDailyLoss  Absolute (positive) monetary loss today
     */
    public function lossLimitPercentage(float $currentDailyLoss): float
    {
        if ((float) $this->max_daily_loss <= 0) {
            return 0.0;
        }

        return min(100.0, ($currentDailyLoss / (float) $this->max_daily_loss) * 100);
    }

    /**
     * Calculate what percentage of the daily trade limit has been consumed.
     * Returns 0 when no limit is set.
     */
    public function tradeLimitPercentage(int $currentDailyTrades): float
    {
        if ($this->max_daily_trades <= 0) {
            return 0.0;
        }

        return min(100.0, ($currentDailyTrades / $this->max_daily_trades) * 100);
    }
}
