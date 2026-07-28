<?php

// app/Models/BalanceSnapshot.php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalanceSnapshot extends Model
{
    /**
     * Only created_at is auto-managed; there is no updated_at column.
     */
    public const UPDATED_AT = null;
    public const CREATED_AT = 'created_at';

    protected $table = 'balance_snapshots';

    protected $fillable = [
        'user_id',
        'trading_account_id',
        'balance',
        'snapshot_date',
    ];

    protected $casts = [
        'balance'       => 'decimal:2',
        'snapshot_date' => 'date',
        'created_at'    => 'datetime',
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
}
