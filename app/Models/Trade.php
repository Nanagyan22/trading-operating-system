<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TradeDirection;
use App\Enums\TradeExecutionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Trade — Represents a single trade across its full lifecycle.
 *
 * LIFECYCLE:
 *   1. Laravel creates with status = PENDING.
 *   2. Python updates to EXECUTING when Playwright starts.
 *   3. Python updates to WON/LOST/TIE with profit_loss when broker confirms.
 *
 * PYTHON WRITES:
 *   - status (EXECUTING → WON/LOST/TIE)
 *   - profit_loss, payout_percentage, entry_price, exit_price
 *   - broker_trade_id, executed_at, closed_at, failure_reason
 *
 * LARAVEL WRITES:
 *   - The initial PENDING row
 *   - status = CANCELLED (user cancellation)
 *
 * DATA ISOLATION:
 *   All queries MUST go through TradeRepository with user_id enforcement.
 *
 * @property int                      $id
 * @property int                      $user_id
 * @property int                      $trading_account_id
 * @property int|null                 $parsed_signal_id
 * @property string                   $asset
 * @property TradeDirection           $direction
 * @property int                      $duration_seconds
 * @property float                    $stake_amount
 * @property string|null              $broker_trade_id
 * @property float|null               $payout_percentage
 * @property float|null               $entry_price
 * @property float|null               $exit_price
 * @property TradeExecutionStatus     $status
 * @property float|null               $profit_loss
 * @property string|null              $failure_reason
 * @property \Carbon\Carbon|null      $executed_at
 * @property \Carbon\Carbon|null      $closed_at
 */
final class Trade extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'trades';

    protected $fillable = [
        'user_id',
        'trading_account_id',
        'parsed_signal_id',
        'asset',
        'direction',
        'duration_seconds',
        'stake_amount',
        'broker_trade_id',
        'payout_percentage',
        'entry_price',
        'exit_price',
        'status',
        'profit_loss',
        'failure_reason',
        'executed_at',
        'closed_at',
    ];

    protected $casts = [
        'direction'          => TradeDirection::class,
        'status'             => TradeExecutionStatus::class,
        'duration_seconds'   => 'integer',
        'stake_amount'       => 'float',
        'payout_percentage'  => 'float',
        'entry_price'        => 'float',
        'exit_price'         => 'float',
        'profit_loss'        => 'float',
        'executed_at'        => 'datetime',
        'closed_at'          => 'datetime',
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

    public function parsedSignal(): BelongsTo
    {
        return $this->belongsTo(ParsedSignal::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopePending($query)
    {
        return $query->where('status', TradeExecutionStatus::PENDING->value);
    }

    public function scopeExecuting($query)
    {
        return $query->where('status', TradeExecutionStatus::EXECUTING->value);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            TradeExecutionStatus::PENDING->value,
            TradeExecutionStatus::EXECUTING->value,
        ]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', '!=', TradeExecutionStatus::PENDING->value)
                     ->where('status', '!=', TradeExecutionStatus::EXECUTING->value);
    }

    public function scopeWon($query)
    {
        return $query->where('status', TradeExecutionStatus::WON->value);
    }

    public function scopeLost($query)
    {
        return $query->where('status', TradeExecutionStatus::LOST->value);
    }

    public function scopeForAccount($query, int $accountId)
    {
        return $query->where('trading_account_id', $accountId);
    }

    public function scopeForAsset($query, string $asset)
    {
        return $query->where('asset', strtoupper($asset));
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    // -------------------------------------------------------------------------
    // Computed Accessors
    // -------------------------------------------------------------------------

    /**
     * Whether this trade resulted in a profit.
     */
    public function getIsWinningAttribute(): bool
    {
        return $this->status === TradeExecutionStatus::WON
            && ($this->profit_loss ?? 0) > 0;
    }

    /**
     * Whether this trade resulted in a loss.
     */
    public function getIsLosingAttribute(): bool
    {
        return $this->status === TradeExecutionStatus::LOST
            && ($this->profit_loss ?? 0) < 0;
    }

    /**
     * Return on investment percentage for this trade.
     * Returns 0.0 if trade is not yet settled or stake is zero.
     */
    public function getRoiPercentageAttribute(): float
    {
        if ($this->profit_loss === null || $this->stake_amount <= 0) {
            return 0.0;
        }

        return round(($this->profit_loss / $this->stake_amount) * 100, 2);
    }

    /**
     * Potential profit if the trade wins (based on payout_percentage).
     */
    public function getPotentialProfitAttribute(): ?float
    {
        if ($this->payout_percentage === null) {
            return null;
        }

        return round($this->stake_amount * ($this->payout_percentage / 100), 2);
    }

    /**
     * Human-readable duration.
     */
    public function getDurationLabelAttribute(): string
    {
        $minutes = (int) floor($this->duration_seconds / 60);
        $seconds = $this->duration_seconds % 60;

        if ($seconds === 0) {
            return $minutes . 'm';
        }

        return $minutes > 0 ? "{$minutes}m {$seconds}s" : "{$seconds}s";
    }

    /**
     * Time remaining before the trade expires.
     * Returns null if already closed or not yet executed.
     */
    public function getTimeRemainingAttribute(): ?int
    {
        if (!$this->executed_at || $this->status->isTerminal()) {
            return null;
        }

        $expiresAt = $this->executed_at->addSeconds($this->duration_seconds);
        $remaining = now()->diffInSeconds($expiresAt, false);

        return max(0, (int) $remaining);
    }

    /**
     * Formatted time remaining string for the UI countdown.
     */
    public function getTimeRemainingFormattedAttribute(): string
    {
        $remaining = $this->time_remaining;

        if ($remaining === null) {
            return '—';
        }

        $minutes = (int) floor($remaining / 60);
        $seconds = $remaining % 60;

        return sprintf('%d:%02d', $minutes, $seconds);
    }

    /**
     * Whether this trade is eligible for user cancellation.
     */
    public function getIsCancellableAttribute(): bool
    {
        return $this->status->isCancellable();
    }

    /**
     * Trading account display name — avoids extra query if eager-loaded.
     */
    public function getAccountDisplayNameAttribute(): string
    {
        return $this->tradingAccount?->name ?? 'Unknown Account';
    }

    /**
     * Strategy identifier from the linked parsed signal.
     */
    public function getStrategyIdentifierAttribute(): ?string
    {
        return $this->parsedSignal?->strategy_identifier;
    }

    /**
     * Strategy display name from config.
     */
    public function getStrategyDisplayNameAttribute(): string
    {
        $id = $this->strategy_identifier;

        if ($id === null) {
            return 'Direct';
        }

        return config(
            "strategies.integrations.{$id}.display_name",
            ucwords(str_replace('_', ' ', $id))
        );
    }

    /**
     * Safe array for API/dashboard — no sensitive account data.
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        return [
            'id'                    => $this->id,
            'trading_account_id'    => $this->trading_account_id,
            'account_display_name'  => $this->account_display_name,
            'parsed_signal_id'      => $this->parsed_signal_id,
            'asset'                 => $this->asset,
            'direction'             => $this->direction->value,
            'direction_label'       => $this->direction->label(),
            'duration_seconds'      => $this->duration_seconds,
            'duration_label'        => $this->duration_label,
            'stake_amount'          => $this->stake_amount,
            'broker_trade_id'       => $this->broker_trade_id,
            'payout_percentage'     => $this->payout_percentage,
            'entry_price'           => $this->entry_price,
            'exit_price'            => $this->exit_price,
            'status'                => $this->status->value,
            'status_label'          => $this->status->label(),
            'profit_loss'           => $this->profit_loss,
            'failure_reason'        => $this->failure_reason,
            'is_winning'            => $this->is_winning,
            'is_losing'             => $this->is_losing,
            'roi_percentage'        => $this->roi_percentage,
            'potential_profit'      => $this->potential_profit,
            'is_cancellable'        => $this->is_cancellable,
            'time_remaining'        => $this->time_remaining,
            'time_remaining_fmt'    => $this->time_remaining_formatted,
            'strategy_identifier'   => $this->strategy_identifier,
            'strategy_display_name' => $this->strategy_display_name,
            'executed_at'           => $this->executed_at?->toISOString(),
            'closed_at'             => $this->closed_at?->toISOString(),
            'created_at'            => $this->created_at->toISOString(),
        ];
    }
}
