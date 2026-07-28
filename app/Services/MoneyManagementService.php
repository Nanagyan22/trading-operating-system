<?php

// app/Services/MoneyManagementService.php

declare(strict_types=1);

namespace App\Services;

use App\Enums\StakingStrategy;
use App\Models\MoneyManagementSetting;
use App\Repositories\MoneyManagementRepository;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * MoneyManagementService
 *
 * Owns all business logic for staking strategy persistence and
 * the "losing-streak preview" simulation used by the UI calculator.
 */
final class MoneyManagementService
{
    public function __construct(
        private readonly MoneyManagementRepository $repository,
    ) {}

    // =========================================================================
    // Persistence
    // =========================================================================

    /**
     * Save (create or update) money management settings for one trading account.
     *
     * @param  int                   $tradingAccountId
     * @param  array<string, mixed>  $validated  – already-validated request data
     * @return MoneyManagementSetting
     */
    public function saveSettings(int $tradingAccountId, array $validated): MoneyManagementSetting
    {
        $strategy = StakingStrategy::from($validated['strategy_type']);

        $data = [
            'strategy_type'    => $strategy->value,
            'base_stake_amount' => $validated['base_stake_amount'],
            'max_stake_amount'  => $validated['max_stake_amount'],
            // Null-out fields that don't belong to the chosen strategy
            'martingale_multiplier' => $strategy->requiresMultiplier()
                ? $validated['martingale_multiplier']
                : null,
            'compound_percentage'   => $strategy->requiresPercentage()
                ? $validated['compound_percentage']
                : null,
        ];

        return $this->repository->upsertSetting($tradingAccountId, $data);
    }

    // =========================================================================
    // Simulation / Preview Calculator
    // =========================================================================

    /**
     * Simulate what stake sizes look like over a consecutive losing streak.
     *
     * Returns an array of rows, one per "round":
     *
     * [
     *   [
     *     'round'         => 1,
     *     'stake'         => 10.00,
     *     'balance_after' => 990.00,   // balance after losing this stake
     *     'is_capped'     => false,    // true when max_stake_amount was applied
     *   ],
     *   ...
     * ]
     *
     * @param  int  $settingId         Primary key of the MoneyManagementSetting
     * @param  int  $consecutiveLosses Number of consecutive losing trades to model
     * @param  float|null $startingBalance Override starting balance (uses latest snapshot otherwise)
     * @return array<int, array<string, mixed>>
     *
     * @throws InvalidArgumentException When the setting is not found or not owned by the user
     */
    public function simulateStakingProgression(
        int $settingId,
        int $consecutiveLosses = 5,
        ?float $startingBalance = null
    ): array {
        $setting = $this->repository->findSettingById($settingId);

        if ($setting === null) {
            throw new InvalidArgumentException(
                "Money management setting [{$settingId}] not found or access denied."
            );
        }

        $balance = $startingBalance
            ?? $this->resolveStartingBalance($setting);

        $rows    = [];
        $stake   = (float) $setting->base_stake_amount;
        $max     = (float) $setting->max_stake_amount;
        $strategy = $setting->strategy_type; // Cast to StakingStrategy enum

        for ($round = 1; $round <= $consecutiveLosses; $round++) {
            // Calculate stake for this round BEFORE deducting from balance
            $rawStake = $this->calculateStake(
                strategy:    $strategy,
                currentStake: $stake,
                balance:     $balance,
                setting:     $setting,
            );

            $isCapped = $rawStake > $max;
            $stake    = min($rawStake, $max);

            // Guard: stake can never exceed balance (prevents negative balances in preview)
            $stake = min($stake, $balance);

            $balanceAfter = max(0.0, $balance - $stake);

            $rows[] = [
                'round'          => $round,
                'stake'          => round($stake, 2),
                'balance_before' => round($balance, 2),
                'balance_after'  => round($balanceAfter, 2),
                'is_capped'      => $isCapped,
                'drawdown_pct'   => $balance > 0
                    ? round((($balance - $balanceAfter) / $balance) * 100, 2)
                    : 0.0,
            ];

            // The balance for the NEXT round is what remains after this loss
            $balance = $balanceAfter;

            // If balance is fully depleted, stop early
            if ($balance <= 0.0) {
                break;
            }

            // Prepare next round's base stake for Martingale
            // (Compound recalculates from balance each time, so no carry needed)
            if ($strategy === StakingStrategy::MARTINGALE) {
                $stake = $rawStake * (float) $setting->martingale_multiplier;
            }
        }

        return $rows;
    }

    /**
     * Fetch all settings for the authenticated user (for the index page).
     *
     * @return Collection<int, MoneyManagementSetting>
     */
    public function getSettingsForCurrentUser(): Collection
    {
        return $this->repository->allSettingsForCurrentUser();
    }

    /**
     * Find a specific setting by ID (ownership enforced in repository).
     */
    public function findSetting(int $id): ?MoneyManagementSetting
    {
        return $this->repository->findSettingById($id);
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Calculate the stake for the current round based on the active strategy.
     */
    private function calculateStake(
        StakingStrategy        $strategy,
        float                  $currentStake,
        float                  $balance,
        MoneyManagementSetting $setting,
    ): float {
        return match ($strategy) {
            // FLAT: always use the base stake, never changes
            StakingStrategy::FLAT => (float) $setting->base_stake_amount,

            // MARTINGALE: use whatever was passed in as $currentStake
            // (caller is responsible for multiplying between rounds)
            StakingStrategy::MARTINGALE => $currentStake,

            // COMPOUND: percentage of the current balance
            StakingStrategy::COMPOUND => $balance * ((float) $setting->compound_percentage / 100),
        };
    }

    /**
     * Resolve a starting balance for the simulation.
     * Tries the latest balance snapshot; falls back to base_stake_amount × 100
     * as a reasonable default so the preview is always drawable.
     */
    private function resolveStartingBalance(MoneyManagementSetting $setting): float
    {
        $snapshot = app(MoneyManagementRepository::class)
            ->latestSnapshot($setting->trading_account_id);

        if ($snapshot !== null) {
            return (float) $snapshot->balance;
        }

        // Fallback: assume 100× base stake as a demonstration balance
        return (float) $setting->base_stake_amount * 100;
    }
}
