<?php

// app/Enums/StakingStrategy.php

declare(strict_types=1);

namespace App\Enums;

enum StakingStrategy: string
{
    case FLAT       = 'FLAT';
    case MARTINGALE = 'MARTINGALE';
    case COMPOUND   = 'COMPOUND';

    /**
     * Human-readable label for UI display.
     */
    public function label(): string
    {
        return match($this) {
            self::FLAT       => 'Flat Staking',
            self::MARTINGALE => 'Martingale',
            self::COMPOUND   => 'Compound (% of Balance)',
        };
    }

    /**
     * Detailed description shown in the UI tooltip / help text.
     */
    public function description(): string
    {
        return match($this) {
            self::FLAT =>
                'Every trade uses the same fixed stake amount regardless of wins or losses. '
                . 'Lowest risk, predictable exposure.',

            self::MARTINGALE =>
                'After each loss the stake is multiplied by the configured multiplier. '
                . 'After a win the stake resets to the base amount. '
                . 'High risk — can exhaust capital rapidly during a losing streak.',

            self::COMPOUND =>
                'Stake is calculated as a fixed percentage of the current account balance. '
                . 'Profits naturally increase position size; losses naturally reduce it. '
                . 'Balanced growth with built-in drawdown protection.',
        };
    }

    /**
     * Return all cases as an associative array suitable for <select> elements.
     *
     * @return array<string, string>
     */
    public static function forSelect(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }
        return $options;
    }

    /**
     * Whether this strategy requires the martingale_multiplier field.
     */
    public function requiresMultiplier(): bool
    {
        return $this === self::MARTINGALE;
    }

    /**
     * Whether this strategy requires the compound_percentage field.
     */
    public function requiresPercentage(): bool
    {
        return $this === self::COMPOUND;
    }
}
