<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SignalStatus;
use App\Enums\TradeDirection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ParsedSignal — Structured, actionable trading signal.
 *
 * Created by: Python (from raw Telegram messages) OR Laravel (manual entry).
 *
 * LIFECYCLE:
 * pending → queued (on Redis publish) → executed (Phase 9 trade result links here)
 *         ↓
 *      ignored / invalid / expired
 *
 * DATA ISOLATION:
 * All queries MUST go through SignalRepository which enforces
 * where('user_id', auth()->id()) on every method.
 *
 * @property int            $id
 * @property int            $user_id
 * @property int|null       $raw_signal_id
 * @property string         $strategy_identifier
 * @property string         $asset
 * @property TradeDirection $direction
 * @property int            $duration_seconds
 * @property float|null     $entry_price
 * @property float|null     $suggested_stake
 * @property float          $confidence_score
 * @property SignalStatus   $status
 * @property string|null    $notes
 * @property string|null    $ignore_reason
 * @property string|null    $broker_identifier
 * @property \Carbon\Carbon $signal_issued_at
 * @property \Carbon\Carbon|null $expires_at
 * @property \Carbon\Carbon|null $queued_at
 */
final class ParsedSignal extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'parsed_signals';

    protected $fillable = [
        'user_id',
        'raw_signal_id',
        'strategy_identifier',
        'asset',
        'direction',
        'duration_seconds',
        'entry_price',
        'suggested_stake',
        'confidence_score',
        'status',
        'notes',
        'ignore_reason',
        'broker_identifier',
        'signal_issued_at',
        'scheduled_at',
        'expires_at',
        'queued_at',
    ];

    protected $casts = [
        'direction'        => TradeDirection::class,
        'status'           => SignalStatus::class,
        'duration_seconds' => 'integer',
        'entry_price'      => 'float',
        'suggested_stake'  => 'float',
        'confidence_score' => 'float',
        'signal_issued_at' => 'datetime',
        'scheduled_at'     => 'datetime', // <-- ADD THIS
        'expires_at'       => 'datetime',
        'queued_at'        => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rawSignal(): BelongsTo
    {
        return $this->belongsTo(RawSignal::class, 'raw_signal_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopePending($query)
    {
        return $query->where('status', SignalStatus::PENDING->value);
    }

    public function scopeQueued($query)
    {
        return $query->where('status', SignalStatus::QUEUED->value);
    }

    public function scopeActionable($query)
    {
        return $query->whereIn('status', [
            SignalStatus::PENDING->value,
            SignalStatus::QUEUED->value,
        ]);
    }

    public function scopeForAsset($query, string $asset)
    {
        return $query->where('asset', $asset);
    }

    public function scopeForStrategy($query, string $strategyIdentifier)
    {
        return $query->where('strategy_identifier', $strategyIdentifier);
    }

    // -------------------------------------------------------------------------
    // Computed Methods
    // -------------------------------------------------------------------------

    /**
     * Whether the signal has passed its expiry window.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    /**
     * Whether this is a manually entered signal (no raw_signal_id).
     */
    public function isManual(): bool
    {
        return $this->raw_signal_id === null;
    }

    /**
     * Human-readable duration string for UI display.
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
     * Strategy display name from config — no extra query needed.
     */
    public function getStrategyDisplayNameAttribute(): string
    {
        return config(
            "strategies.integrations.{$this->strategy_identifier}.display_name",
            ucwords(str_replace('_', ' ', $this->strategy_identifier))
        );
    }

    /**
     * Confidence as a display percentage string.
     */
    public function getConfidencePercentAttribute(): string
    {
        return round($this->confidence_score * 100) . '%';
    }

    /**
     * Safe array for API/dashboard use — no sensitive data.
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        return [
            'id'                    => $this->id,
            'raw_signal_id'         => $this->raw_signal_id,
            'strategy_identifier'   => $this->strategy_identifier,
            'strategy_display_name' => $this->strategy_display_name,
            'asset'                 => $this->asset,
            'direction'             => $this->direction->value,
            'direction_label'       => $this->direction->label(),
            'duration_seconds'      => $this->duration_seconds,
            'duration_label'        => $this->duration_label,
            'entry_price'           => $this->entry_price,
            'suggested_stake'       => $this->suggested_stake,
            'confidence_score'      => $this->confidence_score,
            'confidence_percent'    => $this->confidence_percent,
            'status'                => $this->status->value,
            'status_label'          => $this->status->label(),
            'notes'                 => $this->notes,
            'is_manual'             => $this->isManual(),
            'is_expired'            => $this->isExpired(),
            'broker_identifier'     => $this->broker_identifier,
            'signal_issued_at'      => $this->signal_issued_at->toISOString(),
            'expires_at'            => $this->expires_at?->toISOString(),
            'queued_at'             => $this->queued_at?->toISOString(),
            'created_at'            => $this->created_at->toISOString(),
        ];
    }
}
