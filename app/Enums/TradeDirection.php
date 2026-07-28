<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * TradeDirection — Strongly-typed direction for trade execution.
 * Prevents raw string bugs ('buy' vs 'BUY' vs 'Buy').
 */
enum TradeDirection: string
{
    case BUY  = 'buy';
    case SELL = 'sell';

    // Added to prevent 500 Errors from Signal Parsers saving 'call' or 'put'
    case CALL = 'call';
    case PUT  = 'put';

    /**
     * Return a human-readable label.
     */
    public function label(): string
    {
        return match($this) {
            self::BUY, self::CALL => 'Call / Buy',
            self::SELL, self::PUT => 'Put / Sell',
        };
    }

    /**
     * Return the Tailwind CSS color class for UI rendering.
     */
    public function colorClass(): string
    {
        return match($this) {
            self::BUY, self::CALL => 'text-emerald-400', // Matches your profit/buy color
            self::SELL, self::PUT => 'text-red-400',
        };
    }
}
