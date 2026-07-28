<?php

// app/Models/TradingGoal.php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class TradingGoal extends Model
{
    protected $table = 'trading_goals';

    protected $fillable = [
        'user_id',
        'target_amount',
        'target_date',
        'starting_balance',
        'status',
    ];

    protected $casts = [
        'target_amount'    => 'decimal:2',
        'starting_balance' => 'decimal:2',
        'target_date'      => 'date',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];

    // =========================================================================
    // Relationships
    // =========================================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // Accessors
    // =========================================================================

    /**
     * Progress percentage: what percentage of the journey from
     * starting_balance → target_amount has been completed,
     * based on the sum of current balances across all trading accounts.
     *
     * Clamped between 0 and 100.
     */
    protected function progressPercentage(): Attribute
    {
        return Attribute::make(
            get: function (): float {
                // Sum current balances across all user trading accounts
                $currentBalance = (float) DB::table('trading_accounts')
                    ->where('user_id', $this->user_id)
                    ->sum('balance');

                $start  = (float) $this->starting_balance;
                $target = (float) $this->target_amount;
                $range  = $target - $start;

                if ($range <= 0) {
                    return 100.0;
                }

                $progress = (($currentBalance - $start) / $range) * 100;

                return round(min(max($progress, 0.0), 100.0), 2);
            }
        );
    }

    /**
     * Current balance computed from trading accounts.
     * Exposed as an accessor so the view can display it without extra queries.
     */
    protected function currentBalance(): Attribute
    {
        return Attribute::make(
            get: fn (): float => (float) DB::table('trading_accounts')
                ->where('user_id', $this->user_id)
                ->sum('balance')
        );
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isReached(): bool
    {
        return $this->status === 'reached';
    }
}
