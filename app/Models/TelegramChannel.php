<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * TelegramChannel — A Telegram channel/group the user wants to monitor for signals.
 *
 * Written by the Python Telethon service after successful auth.
 * Users toggle is_active from the Laravel UI.
 * Python reads is_active + strategy_identifier to know what to monitor.
 *
 * DUAL STRATEGY COLUMNS (by design — do not remove either):
 * - strategy_identifier (VARCHAR) → Python reads this to select the parser class.
 * - strategy_id (FK → strategies) → Laravel Eloquent relationship for the UI layer.
 * Both coexist intentionally. They serve different systems.
 *
 * @property int              $id
 * @property int              $user_id
 * @property int              $telegram_session_id
 * @property int|null         $strategy_id
 * @property string           $channel_id
 * @property string|null      $channel_username
 * @property string           $channel_title
 * @property string           $channel_type
 * @property int|null         $member_count
 * @property bool             $is_active
 * @property string|null      $strategy_identifier
 * @property \Carbon\Carbon|null $last_message_at
 * @property int              $signals_received_count
 * @property \Carbon\Carbon   $created_at
 * @property \Carbon\Carbon   $updated_at
 */
final class TelegramChannel extends Model
{
    use HasFactory;

    protected $table = 'user_telegram_channels';

    protected $fillable = [
        'user_id',
        'telegram_session_id',
        'strategy_id',           // ← NEW: Laravel FK to strategies table
        'channel_id',
        'channel_username',
        'channel_title',
        'channel_type',
        'member_count',
        'is_active',
        'strategy_identifier',   // ← PRESERVED: Python parser class selector
        'last_message_at',
        'signals_received_count',
    ];

    protected $casts = [
        'is_active'              => 'boolean',
        'member_count'           => 'integer',
        'signals_received_count' => 'integer',
        'last_message_at'        => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TelegramSession::class, 'telegram_session_id');
    }

    /**
     * The Strategy this channel is assigned to.
     *
     * Nullable — a channel can exist in a "monitored but unassigned" state.
     * The Python service can still write signals from an unassigned channel;
     * they simply won't be routed to a trading account until assigned.
     */
    public function strategy(): BelongsTo
    {
        return $this->belongsTo(Strategy::class, 'strategy_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Only channels marked active for monitoring.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Filter by Python strategy parser identifier.
     * Used internally — not for user-facing queries.
     */
    public function scopeForStrategy($query, string $strategyIdentifier)
    {
        return $query->where('strategy_identifier', $strategyIdentifier);
    }

    /**
     * Channels assigned to a specific Strategy (Laravel FK).
     */
    public function scopeAssignedToStrategy($query, int $strategyId)
    {
        return $query->where('strategy_id', $strategyId);
    }

    /**
     * Channels not yet assigned to any Strategy.
     */
    public function scopeUnassigned($query)
    {
        return $query->whereNull('strategy_id');
    }

    /**
     * Enforce user data isolation.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    // -------------------------------------------------------------------------
    // Computed Methods
    // -------------------------------------------------------------------------

    /**
     * Human-readable channel type label.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->channel_type) {
            'channel'    => 'Channel',
            'group'      => 'Group',
            'supergroup' => 'Supergroup',
            'private'    => 'Private',
            default      => ucfirst($this->channel_type),
        };
    }

    /**
     * Formatted public link if the channel has a username.
     */
    public function getPublicUrlAttribute(): ?string
    {
        return $this->channel_username
            ? "https://t.me/{$this->channel_username}"
            : null;
    }

    /**
     * Display name: prefer @username, fall back to title.
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->channel_username) {
            return '@' . ltrim($this->channel_username, '@');
        }

        return $this->channel_title;
    }

    /**
     * Configured Python parser strategy display name.
     * Reads from config — falls back to formatted identifier string.
     */
    public function getStrategyDisplayNameAttribute(): string
    {
        if ($this->strategy_identifier === null) {
            return 'Not configured';
        }

        return config(
            "strategies.integrations.{$this->strategy_identifier}.display_name",
            ucwords(str_replace('_', ' ', $this->strategy_identifier))
        );
    }

    /**
     * Whether this channel is wired to a Laravel Strategy record.
     */
    public function isAssigned(): bool
    {
        return $this->strategy_id !== null;
    }

    /**
     * Safe serialization for API/dashboard responses.
     * Never exposes internal session or user IDs beyond what the UI needs.
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        return [
            'id'                     => $this->id,
            'channel_id'             => $this->channel_id,
            'channel_username'       => $this->channel_username,
            'channel_title'          => $this->channel_title,
            'channel_type'           => $this->channel_type,
            'type_label'             => $this->type_label,
            'display_name'           => $this->display_name,
            'member_count'           => $this->member_count,
            'is_active'              => $this->is_active,
            'is_assigned'            => $this->isAssigned(),
            'strategy_id'            => $this->strategy_id,
            'strategy_identifier'    => $this->strategy_identifier,
            'strategy_display_name'  => $this->strategy_display_name,
            'public_url'             => $this->public_url,
            'last_message_at'        => $this->last_message_at?->toISOString(),
            'signals_received_count' => $this->signals_received_count,
            'created_at'             => $this->created_at->toISOString(),
        ];
    }
}
