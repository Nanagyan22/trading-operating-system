<?php

// app/Models/ReplayTrade.php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplayTrade extends Model
{
    protected $table = 'replay_trades';

    protected $fillable = [
        'replay_session_id',
        'asset',
        'direction',
        'stake_amount',
        'profit_loss',
        'status',
        'entry_time',
        'exit_time',
    ];

    protected $casts = [
        // GUARDRAIL: correct column names
        'stake_amount' => 'decimal:2',
        'profit_loss'  => 'decimal:2',
        'entry_time'   => 'datetime',
        'exit_time'    => 'datetime',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
    ];

    // =========================================================================
    // Relationships
    // =========================================================================

    public function replaySession(): BelongsTo
    {
        return $this->belongsTo(ReplaySession::class, 'replay_session_id');
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Whether this trade was profitable.
     */
    public function isWon(): bool
    {
        return $this->status === 'won';
    }

    /**
     * Whether this trade resulted in a loss.
     */
    public function isLost(): bool
    {
        return $this->status === 'lost';
    }

    /**
     * Duration of the trade in minutes (null if exit_time is not set).
     */
    public function durationMinutes(): ?int
    {
        if ($this->exit_time === null) {
            return null;
        }

        return (int) $this->entry_time->diffInMinutes($this->exit_time);
    }
}
