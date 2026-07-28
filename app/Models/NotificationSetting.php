<?php

// app/Models/NotificationSetting.php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationSetting extends Model
{
    protected $table = 'notification_settings';

    protected $fillable = [
        'user_id',
        'alert_type',
        'via_web',
        'via_email',
        'via_telegram',
        'via_sms',
    ];

    protected $casts = [
        'via_web'      => 'boolean',
        'via_email'    => 'boolean',
        'via_telegram' => 'boolean',
        'via_sms'      => 'boolean',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
    ];

    // =========================================================================
    // Relationships
    // =========================================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // Constants — all valid alert types
    // =========================================================================

    public const ALERT_TYPES = [
        'trade_completed',
        'goal_reached',
        'isre_alert',
        'system_error',
    ];

    public const ALERT_LABELS = [
        'trade_completed' => 'Trade Completed',
        'goal_reached'    => 'Goal Reached',
        'isre_alert'      => 'AI / Stake Recommendations',
        'system_error'    => 'System Errors',
    ];

    public const ALERT_DESCRIPTIONS = [
        'trade_completed' => 'Notified when a trade is closed (won, lost, or tie).',
        'goal_reached'    => 'Notified when your financial goal balance is reached.',
        'isre_alert'      => 'Notified when Python generates a new stake recommendation.',
        'system_error'    => 'Notified on critical system or bot errors.',
    ];

    public const ALERT_ICONS = [
        'trade_completed' => '📊',
        'goal_reached'    => '🎯',
        'isre_alert'      => '🤖',
        'system_error'    => '🚨',
    ];
}
