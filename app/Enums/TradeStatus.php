<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * TradeStatus — Lifecycle state of a trade execution.
 */
enum TradeStatus: string
{
    case PENDING    = 'pending';
    case OPEN       = 'open';
    case WIN        = 'win';
    case LOSS       = 'loss';
    case DRAW       = 'draw';
    case CANCELLED  = 'cancelled';
    case ERROR      = 'error';

    public function label(): string
    {
        return match($this) {
            self::PENDING   => 'Pending',
            self::OPEN      => 'Open',
            self::WIN       => 'Win',
            self::LOSS      => 'Loss',
            self::DRAW      => 'Draw / Tie',
            self::CANCELLED => 'Cancelled',
            self::ERROR     => 'Error',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::WIN,
            self::LOSS,
            self::DRAW,
            self::CANCELLED,
            self::ERROR,
        ], strict: true);
    }
}
