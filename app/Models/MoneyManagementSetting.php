<?php

// app/Models/MoneyManagementSetting.php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StakingStrategy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoneyManagementSetting extends Model
{
    /**
     * This table has no auto-managed created_at;
     * only updated_at is managed by MySQL on update.
     */
    public const CREATED_AT = null;
    public const UPDATED_AT = 'updated_at';

    protected $table = 'money_management_settings';

    protected $fillable = [
        'user_id',
        'trading_account_id',
        'strategy_type',
        'base_stake_amount',
        'max_stake_amount',
        'martingale_multiplier',
        'compound_percentage',
    ];

    protected $casts = [
        'strategy_type'         => StakingStrategy::class,
        'base_stake_amount'     => 'decimal:2',
        'max_stake_amount'      => 'decimal:2',
        'martingale_multiplier' => 'decimal:4',
        'compound_percentage'   => 'decimal:4',
        'updated_at'            => 'datetime',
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
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Convenience accessor: resolved StakingStrategy enum instance.
     */
    public function getStrategyEnumAttribute(): StakingStrategy
    {
        return $this->strategy_type;
    }
}
