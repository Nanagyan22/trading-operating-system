<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TelegramSessionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * TelegramSession — Represents a user's authenticated Telegram MTProto session.
 *
 * SECURITY — AES-256 Encryption at Rest:
 * - 'session_string' cast as 'encrypted' — contains full Telethon auth material.
 *   Exposure = complete Telegram account access. Treat like a private key.
 * - 'phone_number' cast as 'encrypted' — PII compliance.
 * - Both are in $hidden — never serialized in JSON responses or logs.
 *
 * DATA FLOW:
 * - Laravel writes: phone_number, status = 'pending', code_requested_at.
 * - Python writes: status, session_string, telegram_user_id, last_error, etc.
 * - The shared MySQL database is the synchronization point.
 *
 * @property int                    $id
 * @property int                    $user_id
 * @property string                 $phone_number    AES-256 encrypted
 * @property string|null            $session_string  AES-256 encrypted
 * @property TelegramSessionStatus  $status
 * @property string|null            $last_error
 * @property string|null            $telegram_user_id
 * @property string|null            $telegram_username
 * @property string|null            $telegram_first_name
 * @property \Carbon\Carbon|null    $code_requested_at
 * @property \Carbon\Carbon|null    $connected_at
 * @property \Carbon\Carbon|null    $last_activity_at
 */
final class TelegramSession extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'telegram_sessions';

    protected $fillable = [
        'user_id',
        'phone_number',
        'session_string',
        'status',
        'last_error',
        'telegram_user_id',
        'telegram_username',
        'telegram_first_name',
        'code_requested_at',
        'connected_at',
        'last_activity_at',
    ];

    /**
     * CRITICAL SECURITY CASTS:
     *
     * 'phone_number'  => 'encrypted'       — AES-256, PII compliance.
     * 'session_string'=> 'encrypted'       — AES-256, MTProto credentials.
     * 'status'        => TelegramSessionStatus::class — Enum, prevents raw string bugs.
     */
    protected $casts = [
        'phone_number'       => 'encrypted',
        'session_string'     => 'encrypted',
        'status'             => TelegramSessionStatus::class,
        'code_requested_at'  => 'datetime',
        'connected_at'       => 'datetime',
        'last_activity_at'   => 'datetime',
    ];

    /**
     * NEVER expose encrypted credentials in JSON serialization, logs, or API responses.
     */
    protected $hidden = [
        'phone_number',
        'session_string',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function channels(): HasMany
    {
        return $this->hasMany(TelegramChannel::class, 'telegram_session_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeConnected($query)
    {
        return $query->where('status', TelegramSessionStatus::CONNECTED->value);
    }

    public function scopeAwaitingCode($query)
    {
        return $query->where('status', TelegramSessionStatus::WAITING_FOR_CODE->value);
    }

    // -------------------------------------------------------------------------
    // Computed Methods
    // -------------------------------------------------------------------------

    /**
     * Whether the session is fully connected and active.
     */
    public function isConnected(): bool
    {
        return $this->status->isConnected();
    }

    /**
     * Whether the session is waiting for the user to enter their OTP.
     */
    public function isAwaitingCode(): bool
    {
        return $this->status->isAwaitingCode();
    }

    /**
     * The current UI step for the 3-step connection wizard.
     */
    public function currentStep(): int
    {
        return $this->status->uiStep();
    }

    /**
     * Display name for the connected Telegram account.
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->telegram_first_name) {
            $name = $this->telegram_first_name;
            if ($this->telegram_username) {
                $name .= ' (@' . $this->telegram_username . ')';
            }
            return $name;
        }

        return $this->telegram_username
            ? '@' . $this->telegram_username
            : 'Connected Account';
    }

    /**
     * Safe array for API/dashboard responses — no credentials included.
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        return [
            'id'                  => $this->id,
            'status'              => $this->status->value,
            'status_label'        => $this->status->label(),
            'display_name'        => $this->display_name,
            'telegram_username'   => $this->telegram_username,
            'telegram_first_name' => $this->telegram_first_name,
            'telegram_user_id'    => $this->telegram_user_id,
            'is_connected'        => $this->isConnected(),
            'is_awaiting_code'    => $this->isAwaitingCode(),
            'current_step'        => $this->currentStep(),
            'last_error'          => $this->last_error,
            'code_requested_at'   => $this->code_requested_at?->toISOString(),
            'connected_at'        => $this->connected_at?->toISOString(),
            'last_activity_at'    => $this->last_activity_at?->toISOString(),
            'created_at'          => $this->created_at->toISOString(),
        ];
    }
}
