<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * SignalSource — Where a trading signal originated from.
 *
 * Used by SignalDTO to track provenance.
 * Critical for the Replay System (Phase 8) which needs to know
 * whether a signal came from Telegram, a manual entry, or the simulator.
 */
enum SignalSource: string
{
    case TELEGRAM   = 'telegram';
    case MANUAL     = 'manual';
    case SIMULATOR  = 'simulator';
    case API        = 'api';
    case REPLAY     = 'replay';

    public function label(): string
    {
        return match($this) {
            self::TELEGRAM  => 'Telegram VIP Channel',
            self::MANUAL    => 'Manual Entry',
            self::SIMULATOR => 'Simulator',
            self::API       => 'External API',
            self::REPLAY    => 'Replay Engine',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::TELEGRAM  => 'bg-blue-500/20 text-blue-400 ring-blue-500/30',
            self::MANUAL    => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            self::SIMULATOR => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
            self::API       => 'bg-purple-500/20 text-purple-400 ring-purple-500/30',
            self::REPLAY    => 'bg-amber-500/20 text-amber-400 ring-amber-500/30',
        };
    }
}
