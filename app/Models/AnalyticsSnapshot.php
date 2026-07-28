<?php

// app/Models/AnalyticsSnapshot.php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsSnapshot extends Model
{
    protected $table = 'analytics_snapshots';

    protected $fillable = [
        'user_id',
        'trading_account_id',
        'metric_type',
        'metric_data',
        'calculated_at',
    ];

    protected $casts = [
        'metric_data'    => 'array',
        'calculated_at'  => 'datetime',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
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
    // Helpers
    // =========================================================================

    /**
     * Retrieve a specific key from the metric_data JSON payload.
     */
    public function metricValue(string $key, mixed $default = null): mixed
    {
        return $this->metric_data[$key] ?? $default;
    }

    /**
     * How old this snapshot is in human-readable form.
     */
    public function age(): string
    {
        return $this->calculated_at->diffForHumans();
    }
}
