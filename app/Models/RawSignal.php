<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * RawSignal — Immutable record of a raw Telegram message.
 *
 * Written by: Python Telethon service (primary) OR Laravel (manual signals).
 * Never modified after creation — immutable audit log.
 *
 * Relationships:
 * - belongs to a TelegramChannel (nullable for manual signals)
 * - belongs to a User (denormalized)
 * - has one ParsedSignal (nullable — not all raw messages parse successfully)
 *
 * @property int         $id
 * @property int         $user_id
 * @property int|null    $channel_id
 * @property string|null $telegram_message_id
 * @property string      $raw_text
 * @property string|null $sender_name
 * @property string      $source_type
 * @property bool        $was_parsed
 * @property string|null $parse_failure_reason
 * @property \Carbon\Carbon $received_at
 */
final class RawSignal extends Model
{
    use HasFactory;

    protected $table = 'raw_signals';

    /**
     * RawSignal records are immutable after creation.
     * Python updates was_parsed and parse_failure_reason —
     * those are the only post-creation writes allowed.
     */
    protected $fillable = [
        'user_id',
        'channel_id',
        'telegram_message_id',
        'raw_text',
        'sender_name',
        'source_type',
        'was_parsed',
        'parse_failure_reason',
        'received_at',
    ];

    protected $casts = [
        'was_parsed'  => 'boolean',
        'received_at' => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(TelegramChannel::class, 'channel_id');
    }

    public function parsedSignal(): HasOne
    {
        return $this->hasOne(ParsedSignal::class, 'raw_signal_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeParsed($query)
    {
        return $query->where('was_parsed', true);
    }

    public function scopeUnparsed($query)
    {
        return $query->where('was_parsed', false);
    }

    public function scopeFromTelegram($query)
    {
        return $query->where('source_type', 'telegram');
    }

    // -------------------------------------------------------------------------
    // Computed
    // -------------------------------------------------------------------------

    /**
     * Truncated raw text for UI display (prevents long messages breaking layout).
     */
    public function getPreviewAttribute(): string
    {
        return mb_strlen($this->raw_text) > 120
            ? mb_substr($this->raw_text, 0, 120) . '…'
            : $this->raw_text;
    }

    /**
     * Source type icon path data for UI rendering.
     */
    public function getSourceIconPathAttribute(): string
    {
        return match($this->source_type) {
            'telegram' => 'M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.447 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.12L7.14 14.125l-2.95-.924c-.64-.203-.657-.64.135-.954l11.57-4.461c.537-.194 1.006.131.999.435z',
            default    => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
        };
    }
}
