<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * AccountType — Whether the trading account targets a live or demo session.
 * The Python Playwright service reads this to determine which account mode to activate.
 */
enum AccountType: string
{
    case LIVE = 'live';
    case DEMO = 'demo';

    public function label(): string
    {
        return match($this) {
            self::LIVE => 'Live Account',
            self::DEMO => 'Demo Account',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::LIVE => 'bg-red-500/20 text-red-400 ring-red-500/30',
            self::DEMO => 'bg-blue-500/20 text-blue-400 ring-blue-500/30',
        };
    }

    public function warningMessage(): string
    {
        return match($this) {
            self::LIVE => 'This account trades with REAL MONEY. Losses are permanent.',
            self::DEMO => 'This account uses virtual funds. Safe for testing.',
        };
    }
}
