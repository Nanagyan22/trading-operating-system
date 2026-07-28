<?php

// app/Models/ReplaySession.php

declare(strict_types=1);

namespace App\Models;

use App\Models\Strategy;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReplaySession extends Model
{
    protected $table = 'replay_sessions';

    protected $fillable = [
        'user_id',
        'strategy_id',
        'asset',
        'start_date',
        'end_date',
        'initial_balance',
        'final_balance',
        'status',
    ];

    protected $casts = [
        'start_date'      => 'date',
        'end_date'        => 'date',
        'initial_balance' => 'decimal:2',
        'final_balance'   => 'decimal:2',
        'created_at'      => 'datetime',
        'updated_at'      => 'datetime',
    ];

    // =========================================================================
    // Relationships
    // =========================================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function strategy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Strategy::class);
    }

    public function replayTrades(): HasMany
    {
        return $this->hasMany(ReplayTrade::class, 'replay_session_id');
    }

    // =========================================================================
    // Accessors
    // =========================================================================

    /**
     * Net profit (or loss) = final_balance - initial_balance.
     * Returns null when the session has not yet completed (final_balance is null).
     */
    protected function totalProfit(): Attribute
    {
        return Attribute::make(
            get: function (): ?float {
                if ($this->final_balance === null) {
                    return null;
                }
                return round(
                    (float) $this->final_balance - (float) $this->initial_balance,
                    2
                );
            }
        );
    }

    /**
     * Whether the session is in a terminal state.
     */
    public function isFinished(): bool
    {
        return in_array($this->status, ['completed', 'failed'], true);
    }

    /**
     * Whether the session is actively being processed by Python.
     */
    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    /**
     * Whether the session is waiting for Python to pick it up.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
