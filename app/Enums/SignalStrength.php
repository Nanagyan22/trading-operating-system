<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * SignalStrength — Confidence level of a parsed trading signal.
 *
 * Determined by the strategy's validateSignal() method.
 * Used by the AI Recommendation Engine (Phase 7) and
 * the risk management layer to scale stake size.
 */
enum SignalStrength: string
{
    case STRONG = 'strong';
    case MEDIUM = 'medium';
    case WEAK   = 'weak';

    public function label(): string
    {
        return match($this) {
            self::STRONG => 'Strong',
            self::MEDIUM => 'Medium',
            self::WEAK   => 'Weak',
        };
    }

    /**
     * Numeric confidence score (0.0 – 1.0) for the AI Engine.
     */
    public function confidenceScore(): float
    {
        return match($this) {
            self::STRONG => 0.90,
            self::MEDIUM => 0.65,
            self::WEAK   => 0.40,
        };
    }

    public function colorClass(): string
    {
        return match($this) {
            self::STRONG => 'text-emerald-400',
            self::MEDIUM => 'text-yellow-400',
            self::WEAK   => 'text-red-400',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::STRONG => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
            self::MEDIUM => 'bg-yellow-500/20 text-yellow-400 ring-yellow-500/30',
            self::WEAK   => 'bg-red-500/20 text-red-400 ring-red-500/30',
        };
    }
}
