<?php

// app/Services/RiskService.php

declare(strict_types=1);

namespace App\Services;

use App\Models\RiskSetting;
use App\Repositories\RiskRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use InvalidArgumentException;
use RuntimeException;

/**
 * RiskService
 *
 * Owns all business logic for:
 *   1. Persisting risk settings.
 *   2. Evaluating whether an account is within its risk limits.
 *   3. Resetting the circuit breaker and publishing a Redis resume command.
 */
final class RiskService
{
    // The Redis channel Python subscribes to for operational commands
    private const REDIS_CHANNEL = 'trading.commands';

    public function __construct(
        private readonly RiskRepository $repository,
    ) {}

    // =========================================================================
    // Persistence
    // =========================================================================

    /**
     * Save (create or update) risk settings for a trading account.
     *
     * @param  int                   $tradingAccountId
     * @param  array<string, mixed>  $validated  Already-validated request data
     * @return RiskSetting
     */
    public function saveSettings(int $tradingAccountId, array $validated): RiskSetting
    {
        $data = [
            'max_daily_loss'         => $validated['max_daily_loss'],
            'max_daily_trades'       => $validated['max_daily_trades'],
            'stop_trading_on_breach' => (bool) ($validated['stop_trading_on_breach'] ?? true),
            // Circuit breaker state is managed programmatically, not via the form
        ];

        return $this->repository->upsert($tradingAccountId, $data);
    }

    // =========================================================================
    // Risk Status Evaluation
    // =========================================================================

    /**
     * Check whether a trading account is currently within its risk limits.
     *
     * Calculates today's actual P&L and trade count, then compares them
     * against the configured limits.
     *
     * Returns a rich status array consumed by the controller / view:
     *
     * [
     *   'account_id'         => 42,
     *   'is_circuit_broken'  => false,
     *   'today_pnl'          => -45.00,
     *   'today_loss'         => 45.00,
     *   'today_trades'       => 7,
     *   'max_daily_loss'     => 100.00,
     *   'max_daily_trades'   => 10,
     *   'loss_pct'           => 45.0,
     *   'trade_pct'          => 70.0,
     *   'loss_breached'      => false,
     *   'trade_breached'     => false,
     *   'overall_status'     => 'safe' | 'warning' | 'breached',
     * ]
     *
     * @throws InvalidArgumentException When no risk setting exists for the account
     */
    public function checkRiskStatus(int $accountId): array
    {
        $summary = $this->repository->dashboardSummary($accountId);

        if ($summary === null) {
            throw new InvalidArgumentException(
                "No risk settings found for trading account [{$accountId}]."
            );
        }

        /** @var RiskSetting $setting */
        $setting      = $summary['setting'];
        $todayLoss    = $summary['today_loss'];
        $todayTrades  = $summary['today_trades'];
        $todayPnl     = $summary['today_pnl'];
        $lossPct      = $summary['loss_pct'];
        $tradePct     = $summary['trade_pct'];

        $lossBreached  = (float) $setting->max_daily_loss > 0
            && $todayLoss >= (float) $setting->max_daily_loss;

        $tradeBreached = $setting->max_daily_trades > 0
            && $todayTrades >= $setting->max_daily_trades;

        // Determine overall status for the UI gauge
        $overallStatus = $this->resolveOverallStatus(
            $lossPct,
            $tradePct,
            $setting->isLocked(),
        );

        // If a limit was just breached AND stop_trading_on_breach is on,
        // ensure the circuit is tripped in DB
        if (($lossBreached || $tradeBreached) && $setting->stop_trading_on_breach) {
            if (! $setting->isLocked()) {
                $this->repository->tripCircuitBreaker($accountId);
                $setting->is_circuit_broken = true;
                $setting->circuit_broken_at = now();

                Log::warning('RiskService: Circuit breaker tripped.', [
                    'account_id'    => $accountId,
                    'loss_breached' => $lossBreached,
                    'trade_breached' => $tradeBreached,
                ]);
            }
        }

        return [
            'account_id'          => $accountId,
            'is_circuit_broken'   => $setting->isLocked(),
            'circuit_broken_at'   => $setting->circuit_broken_at?->toISOString(),
            'circuit_broken_since' => $setting->circuitBrokenSince(),
            'today_pnl'           => $todayPnl,
            'today_loss'          => $todayLoss,
            'today_trades'        => $todayTrades,
            'max_daily_loss'      => (float) $setting->max_daily_loss,
            'max_daily_trades'    => $setting->max_daily_trades,
            'loss_pct'            => round($lossPct, 2),
            'trade_pct'           => round($tradePct, 2),
            'loss_breached'       => $lossBreached,
            'trade_breached'      => $tradeBreached,
            'stop_on_breach'      => $setting->stop_trading_on_breach,
            'overall_status'      => $overallStatus,
        ];
    }

    // =========================================================================
    // Circuit Breaker Reset
    // =========================================================================

    /**
     * Manually reset the circuit breaker for a trading account.
     *
     * Steps:
     *   1. Verify ownership and existence of the risk setting.
     *   2. Update is_circuit_broken = false in MySQL.
     *   3. Publish a resume_trading command to the Redis trading.commands channel.
     *
     * @throws InvalidArgumentException When no risk setting is found
     * @throws RuntimeException         When the Redis publish fails
     */
    public function resetCircuitBreaker(int $accountId): void
    {
        $setting = $this->repository->findByAccount($accountId);

        if ($setting === null) {
            throw new InvalidArgumentException(
                "No risk settings found for trading account [{$accountId}]."
            );
        }

        // Update the database
        $updated = $this->repository->resetCircuitBreaker($accountId);

        if (! $updated) {
            throw new RuntimeException(
                "Failed to reset circuit breaker for account [{$accountId}]."
            );
        }

        Log::info('RiskService: Circuit breaker manually reset.', [
            'account_id' => $accountId,
            'user_id'    => auth()->id(),
        ]);

        // Publish the resume command to the Python trading bridge
        $this->publishResumeCommand($accountId);
    }

    // =========================================================================
    // Data retrieval for the index view
    // =========================================================================

    /**
     * Fetch all risk settings for the current user with their live stats.
     *
     * @return Collection<int, RiskSetting>
     */
    public function getAllSettings(): Collection
    {
        return $this->repository->allForCurrentUser();
    }

    /**
     * Build dashboard summaries for all accounts belonging to the current user.
     *
     * @return array<int, array<string, mixed>>
     */
    public function allDashboardSummaries(): array
    {
        $settings  = $this->repository->allForCurrentUser();
        $summaries = [];

        foreach ($settings as $setting) {
            try {
                $summaries[] = $this->checkRiskStatus($setting->trading_account_id);
            } catch (\Throwable $e) {
                Log::error('RiskService: Failed to compute risk summary.', [
                    'account_id' => $setting->trading_account_id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        return $summaries;
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Determine the overall risk status label based on percentage thresholds.
     *
     *   safe     → both limits below 70 %
     *   warning  → either limit between 70–99 %
     *   breached → circuit is broken OR either limit at 100 %
     */
    private function resolveOverallStatus(
        float $lossPct,
        float $tradePct,
        bool  $isLocked
    ): string {
        if ($isLocked || $lossPct >= 100.0 || $tradePct >= 100.0) {
            return 'breached';
        }

        if ($lossPct >= 70.0 || $tradePct >= 70.0) {
            return 'warning';
        }

        return 'safe';
    }

    /**
     * Publish a JSON resume_trading command to the Redis trading.commands channel.
     * Python's subscriber picks this up and re-enables trading for the account.
     */
    private function publishResumeCommand(int $accountId): void
    {
        $payload = json_encode([
            'action'     => 'resume_trading',
            'account_id' => $accountId,
            'timestamp'  => now()->toISOString(),
            'issued_by'  => 'laravel_risk_manager',
        ], JSON_THROW_ON_ERROR);

        $recipients = Redis::publish(self::REDIS_CHANNEL, $payload);

        Log::info('RiskService: Published resume_trading command.', [
            'account_id' => $accountId,
            'channel'    => self::REDIS_CHANNEL,
            'recipients' => $recipients,
            'payload'    => $payload,
        ]);
    }
}
