<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SimulatorConfiguration — Paper trading behaviour parameters.
 *
 * PYTHON CONTRACT:
 * Column names in this model are part of the Python SimulatorBroker API contract.
 * Python reads these columns directly from MySQL before each simulated trade:
 *   - win_rate_percentage  → probability calculation
 *   - latency_ms           → sleep duration before "placing" trade
 *   - slippage_bps         → entry price adjustment
 *   - variance_percentage  → randomness applied to win rate
 *   - payout_percentage_override → override realistic payouts
 *   - max_concurrent_trades → concurrency limit
 *   - min_stake / max_stake → validation before execution
 *
 * DATA ISOLATION:
 * All queries MUST go through SimulatorRepository with user_id enforcement.
 *
 * @property int         $id
 * @property int         $user_id
 * @property int         $trading_account_id
 * @property int         $win_rate_percentage   0–100
 * @property int         $latency_ms            0–5000
 * @property int         $slippage_bps          0–500
 * @property int         $variance_percentage   0–20
 * @property int|null    $payout_percentage_override
 * @property int         $max_concurrent_trades
 * @property float       $min_stake
 * @property float       $max_stake
 * @property bool        $is_active
 * @property bool        $auto_execute_signals
 * @property \Carbon\Carbon|null $last_reset_at
 */
final class SimulatorConfiguration extends Model
{
    use HasFactory;

    protected $table = 'simulator_configurations';

    protected $fillable = [
        'user_id',
        'trading_account_id',
        'win_rate_percentage',
        'latency_ms',
        'slippage_bps',
        'variance_percentage',
        'payout_percentage_override',
        'max_concurrent_trades',
        'min_stake',
        'max_stake',
        'is_active',
        'auto_execute_signals',
        'last_reset_at',
    ];

    protected $casts = [
        'win_rate_percentage'        => 'integer',
        'latency_ms'                 => 'integer',
        'slippage_bps'               => 'integer',
        'variance_percentage'        => 'integer',
        'payout_percentage_override' => 'integer',
        'max_concurrent_trades'      => 'integer',
        'min_stake'                  => 'float',
        'max_stake'                  => 'float',
        'is_active'                  => 'boolean',
        'auto_execute_signals'       => 'boolean',
        'last_reset_at'              => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tradingAccount(): BelongsTo
    {
        return $this->belongsTo(TradingAccount::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // -------------------------------------------------------------------------
    // Computed Methods
    // -------------------------------------------------------------------------

    /**
     * Win rate as a decimal probability (for Python compatibility display).
     */
    public function getWinRateProbabilityAttribute(): float
    {
        return round($this->win_rate_percentage / 100, 4);
    }

    /**
     * Slippage as a percentage string for display.
     */
    public function getSlippagePercentAttribute(): string
    {
        return round($this->slippage_bps / 100, 2) . '%';
    }

    /**
     * Human-readable latency label.
     */
    public function getLatencyLabelAttribute(): string
    {
        if ($this->latency_ms === 0) {
            return 'Instant';
        }

        if ($this->latency_ms < 1000) {
            return $this->latency_ms . 'ms';
        }

        return round($this->latency_ms / 1000, 1) . 's';
    }

    /**
     * Win rate visual class for the UI progress bar.
     */
    public function getWinRateColorClassAttribute(): string
    {
        return match(true) {
            $this->win_rate_percentage >= 70 => 'bg-emerald-500',
            $this->win_rate_percentage >= 50 => 'bg-yellow-500',
            default                          => 'bg-red-500',
        };
    }

    /**
     * Serialize to array for Redis payload and API responses.
     *
     * @return array<string, mixed>
     */
    public function toConfigArray(): array
    {
        return [
            'id'                         => $this->id,
            'user_id'                    => $this->user_id,
            'trading_account_id'         => $this->trading_account_id,
            'win_rate_percentage'        => $this->win_rate_percentage,
            'win_rate_probability'       => $this->win_rate_probability,
            'latency_ms'                 => $this->latency_ms,
            'slippage_bps'               => $this->slippage_bps,
            'variance_percentage'        => $this->variance_percentage,
            'payout_percentage_override' => $this->payout_percentage_override,
            'max_concurrent_trades'      => $this->max_concurrent_trades,
            'min_stake'                  => $this->min_stake,
            'max_stake'                  => $this->max_stake,
            'is_active'                  => $this->is_active,
            'auto_execute_signals'       => $this->auto_execute_signals,
            'last_reset_at'              => $this->last_reset_at?->toISOString(),
        ];
    }
}
