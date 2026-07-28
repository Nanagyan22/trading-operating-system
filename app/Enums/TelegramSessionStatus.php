<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * TelegramSessionStatus — Lifecycle states of a Telegram MTProto session.
 *
 * State machine:
 * pending → waiting_for_code → connected
 *                            ↓
 *                         error / disconnected
 *
 * Laravel writes 'pending' on code request.
 * Python Telethon service writes all other states.
 */
enum TelegramSessionStatus: string
{
    case PENDING          = 'pending';
    case WAITING_FOR_CODE = 'waiting_for_code';
    case CONNECTED        = 'connected';
    case DISCONNECTED     = 'disconnected';
    case ERROR            = 'error';

    public function label(): string
    {
        return match($this) {
            self::PENDING          => 'Pending',
            self::WAITING_FOR_CODE => 'Waiting for Code',
            self::CONNECTED        => 'Connected',
            self::DISCONNECTED     => 'Disconnected',
            self::ERROR            => 'Error',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::CONNECTED        => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
            self::WAITING_FOR_CODE => 'bg-yellow-500/20 text-yellow-400 ring-yellow-500/30',
            self::PENDING          => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            self::DISCONNECTED     => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            self::ERROR            => 'bg-red-500/20 text-red-400 ring-red-500/30',
        };
    }

    public function dotClass(): string
    {
        return match($this) {
            self::CONNECTED        => 'bg-emerald-400',
            self::WAITING_FOR_CODE => 'bg-yellow-400',
            self::PENDING          => 'bg-slate-500',
            self::DISCONNECTED     => 'bg-slate-500',
            self::ERROR            => 'bg-red-400',
        };
    }

    /**
     * Whether the session is in an actionable connected state.
     */
    public function isConnected(): bool
    {
        return $this === self::CONNECTED;
    }

    /**
     * Whether the session is awaiting the user to enter their OTP code.
     */
    public function isAwaitingCode(): bool
    {
        return $this === self::WAITING_FOR_CODE;
    }

    /**
     * Whether the session is in an error or terminal state.
     */
    public function isError(): bool
    {
        return in_array($this, [self::ERROR, self::DISCONNECTED], strict: true);
    }

    /**
     * UI step number for the 3-step connection wizard.
     * Used by the Blade view to determine which panel to show.
     */
    public function uiStep(): int
    {
        return match($this) {
            self::PENDING,
            self::DISCONNECTED,
            self::ERROR            => 1,
            self::WAITING_FOR_CODE => 2,
            self::CONNECTED        => 3,
        };
    }
}
