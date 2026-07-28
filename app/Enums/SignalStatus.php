<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * SignalStatus — Lifecycle states of a parsed trading signal.
 *
 * State machine:
 *
 * PENDING → QUEUED → EXECUTED (Phase 9: trade_results)
 *         ↓
 *      IGNORED / INVALID / EXPIRED
 *
 * PENDING:  Signal created, not yet dispatched to Python.
 * QUEUED:   Signal published to Redis 'trading.commands'. Python is processing.
 * EXECUTED: Python confirmed trade placement (trade_results row exists).
 * IGNORED:  User manually ignored this signal.
 * INVALID:  Validation failed (bad asset, expired, unsupported duration).
 * EXPIRED:  expires_at passed before the signal could be queued.
 */
enum SignalStatus: string
{
    case PENDING  = 'pending';
    case QUEUED   = 'queued';
    case EXECUTED = 'executed';
    case IGNORED  = 'ignored';
    case INVALID  = 'invalid';
    case EXPIRED  = 'expired';

    public function label(): string
    {
        return match($this) {
            self::PENDING  => 'Pending',
            self::QUEUED   => 'Queued',
            self::EXECUTED => 'Executed',
            self::IGNORED  => 'Ignored',
            self::INVALID  => 'Invalid',
            self::EXPIRED  => 'Expired',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::PENDING  => 'bg-yellow-500/20 text-yellow-400 ring-yellow-500/30',
            self::QUEUED   => 'bg-blue-500/20 text-blue-400 ring-blue-500/30',
            self::EXECUTED => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
            self::IGNORED  => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            self::INVALID  => 'bg-red-500/20 text-red-400 ring-red-500/30',
            self::EXPIRED  => 'bg-orange-500/20 text-orange-400 ring-orange-500/30',
        };
    }

    public function dotClass(): string
    {
        return match($this) {
            self::PENDING  => 'bg-yellow-400',
            self::QUEUED   => 'bg-blue-400',
            self::EXECUTED => 'bg-emerald-400',
            self::IGNORED  => 'bg-slate-500',
            self::INVALID  => 'bg-red-400',
            self::EXPIRED  => 'bg-orange-400',
        };
    }

    /**
     * Whether this is a terminal state (no further transitions possible).
     */
    public function isTerminal(): bool
    {
        return in_array($this, [
            self::EXECUTED,
            self::IGNORED,
            self::INVALID,
            self::EXPIRED,
        ], strict: true);
    }

    /**
     * Whether this signal is still actionable (can be queued or ignored).
     */
    public function isActionable(): bool
    {
        return $this === self::PENDING;
    }
}
