<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * TradeExecutionStatus — Full lifecycle states of a trade.
 *
 * State Machine:
 *
 *          ┌─── WON   (profit_loss > 0)
 *          │
 * PENDING → EXECUTING ─┼─── LOST  (profit_loss < 0)
 *          │            │
 *          │            └─── TIE   (profit_loss = 0, rare)
 *          │
 *          ├─── CANCELLED  (user cancelled before execution)
 *          │
 *          └─── FAILED     (Playwright couldn't execute — browser error, broker error, etc.)
 *
 * WRITE PERMISSIONS:
 *   - PENDING:    Written by Laravel (signal queue / manual entry).
 *   - EXECUTING:  Written by Python (Playwright started clicking).
 *   - WON/LOST:   Written by Python (trade result received from broker).
 *   - TIE:        Written by Python (rare — payout returned at 0%).
 *   - CANCELLED:  Written by Laravel (user action) or Python (timeout).
 *   - FAILED:     Written by Python (execution error).
 */
enum TradeExecutionStatus: string
{
    case PENDING    = 'pending';
    case EXECUTING  = 'executing';
    case WON        = 'won';
    case LOST       = 'lost';
    case TIE        = 'tie';
    case CANCELLED  = 'cancelled';
    case FAILED     = 'failed';

    public function label(): string
    {
        return match($this) {
            self::PENDING   => 'Pending',
            self::EXECUTING => 'Executing',
            self::WON       => 'Won',
            self::LOST      => 'Lost',
            self::TIE       => 'Tie',
            self::CANCELLED => 'Cancelled',
            self::FAILED    => 'Failed',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::PENDING   => 'bg-yellow-500/20 text-yellow-400 ring-yellow-500/30',
            self::EXECUTING => 'bg-blue-500/20 text-blue-400 ring-blue-500/30',
            self::WON       => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
            self::LOST      => 'bg-red-500/20 text-red-400 ring-red-500/30',
            self::TIE       => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            self::CANCELLED => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            self::FAILED    => 'bg-red-500/20 text-red-400 ring-red-500/30',
        };
    }

    public function dotClass(): string
    {
        return match($this) {
            self::PENDING   => 'bg-yellow-400',
            self::EXECUTING => 'bg-blue-400',
            self::WON       => 'bg-emerald-400',
            self::LOST      => 'bg-red-400',
            self::TIE       => 'bg-slate-400',
            self::CANCELLED => 'bg-slate-500',
            self::FAILED    => 'bg-red-400',
        };
    }

    public function textColorClass(): string
    {
        return match($this) {
            self::WON       => 'text-emerald-400',
            self::LOST      => 'text-red-400',
            self::TIE,
            self::CANCELLED => 'text-slate-400',
            self::FAILED    => 'text-red-400',
            self::PENDING,
            self::EXECUTING => 'text-white',
        };
    }

    /**
     * Whether this is a terminal state — no further transitions possible.
     */
    public function isTerminal(): bool
    {
        return in_array($this, [
            self::WON,
            self::LOST,
            self::TIE,
            self::CANCELLED,
            self::FAILED,
        ], strict: true);
    }

    /**
     * Whether the trade is still live / in progress.
     */
    public function isActive(): bool
    {
        return in_array($this, [
            self::PENDING,
            self::EXECUTING,
        ], strict: true);
    }

    /**
     * Whether the trade has been executed (placed on the broker).
     */
    public function isExecuted(): bool
    {
        return in_array($this, [
            self::EXECUTING,
            self::WON,
            self::LOST,
            self::TIE,
        ], strict: true);
    }

    /**
     * Whether the trade is eligible for user cancellation.
     * Only PENDING trades can be cancelled — executing trades are already live on the broker.
     */
    public function isCancellable(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Tab group for the UI. Each trade belongs to exactly one tab.
     */
    public function tabGroup(): string
    {
        return match($this) {
            self::PENDING,
            self::EXECUTING => 'active',
            self::WON,
            self::LOST,
            self::TIE,
            self::CANCELLED,
            self::FAILED    => 'history',
        };
    }
}
