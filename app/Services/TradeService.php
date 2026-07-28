<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TradeExecutionStatus;
use App\Models\Trade;
use App\Repositories\TradeRepository;
use App\Repositories\TradingAccountRepository;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * TradeService — Orchestrates trade lifecycle management.
 *
 * ARCHITECTURE:
 * This service does NOT execute trades. It manages the database records
 * and publishes commands to Redis for the Python Playwright service.
 *
 * TRADE CREATION FLOW:
 *   1. Validate that the user has an active, verified trading account.
 *   2. Insert a PENDING trade row into MySQL.
 *   3. Publish {"action":"execute_trade","trade_id":N} to Redis.
 *   4. Python reads the trade row, launches Playwright, places the trade.
 *   5. Python updates status → WON/LOST/TIE and writes profit_loss back.
 *
 * CANCELLATION FLOW:
 *   1. User clicks Cancel on a PENDING trade.
 *   2. Laravel updates status → CANCELLED in MySQL.
 *   3. Laravel publishes {"action":"cancel_trade","trade_id":N} to Redis.
 *   4. Python skips this trade_id if it hasn't picked it up yet.
 *   5. If Python already started executing, the cancel is a no-op (trade is live).
 *
 * @package App\Services
 */
final class TradeService
{
    private const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    public function __construct(
        private readonly TradeRepository          $tradeRepository,
        private readonly TradingAccountRepository $accountRepository,
        private readonly RedisFactory             $redis,
    ) {}

    // =========================================================================
    // Read Operations
    // =========================================================================

    /**
     * Get the pending trade queue for the authenticated user.
     *
     * @return Collection<int, Trade>
     */
    public function getPendingQueue(): Collection
    {
        return $this->tradeRepository->getPendingQueue();
    }

    /**
     * Get all active trades (pending + executing).
     *
     * @return Collection<int, Trade>
     */
    public function getActiveTrades(): Collection
    {
        return $this->tradeRepository->getActiveTrades();
    }

    /**
     * Get paginated trade history with optional filters.
     *
     * @param  array<string, mixed>  $filters
     * @param  int                   $perPage
     * @return LengthAwarePaginator<Trade>
     */
    public function getHistory(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return $this->tradeRepository->getHistory($filters, $perPage);
    }

    /**
     * Get a single trade (ownership enforced by repository).
     */
    public function getTrade(int $id): Trade
    {
        return $this->tradeRepository->findForUser($id);
    }

    /**
     * Get today's aggregated summary for the dashboard.
     *
     * @return array<string, mixed>
     */
    public function getTodaySummary(): array
    {
        return $this->tradeRepository->getTodaySummary();
    }

    /**
     * Get all-time trading statistics.
     *
     * @return array<string, mixed>
     */
    public function getAllTimeStats(): array
    {
        return $this->tradeRepository->getAllTimeStats();
    }

    /**
     * Get status counts for UI badges.
     *
     * @return array<string, int>
     */
    public function getStatusCounts(): array
    {
        return $this->tradeRepository->getStatusCountsForUser();
    }

    // =========================================================================
    // Trade Creation
    // =========================================================================

    /**
     * Create a new trade from a parsed signal and queue it for execution.
     *
     * @param  array<string, mixed>  $tradeData  Pre-assembled by the calling service/controller.
     * @return Trade
     * @throws \RuntimeException  If no active trading account exists or Redis fails.
     */
    public function createAndQueueTrade(array $tradeData): Trade
    {
        // Validate the trading account is active and verified
        $this->validateTradingAccount($tradeData['trading_account_id']);

        // Insert PENDING trade
        $trade = $this->tradeRepository->create($tradeData);

        // Publish to Redis for Python to pick up
        $this->publishExecuteCommand($trade);

        return $trade;
    }

    // =========================================================================
    // Trade Cancellation
    // =========================================================================

    /**
     * Cancel a pending trade.
     *
     * FULL FLOW:
     *   1. Verify the trade exists and belongs to the authenticated user (Repository).
     *   2. Verify the trade status is PENDING (Repository throws if not).
     *   3. Update the trade status to CANCELLED in MySQL.
     *   4. Publish {"action":"cancel_trade","trade_id":N} to Redis so Python skips it.
     *
     * WHY BOTH DB + REDIS?
     *   The DB update is the source of truth. The Redis message is a best-effort
     *   hint to Python to skip this trade immediately. If Python has already
     *   started executing (race condition), the DB update is what matters —
     *   Python will see the CANCELLED status when it checks before proceeding.
     *
     * @param  int  $tradeId
     * @return Trade  The cancelled trade.
     * @throws \RuntimeException  If trade is not PENDING.
     */
    public function cancelPendingTrade(int $tradeId): Trade
    {
        // Step 1-2: Cancel in DB (enforces PENDING status)
        $trade = $this->tradeRepository->cancelTrade($tradeId);

        // Step 3: Notify Python via Redis
        $this->publishCancelCommand($trade);

        Log::info('TradeService: Trade cancelled by user.', [
            'trade_id' => $trade->id,
            'user_id'  => $trade->user_id,
            'asset'    => $trade->asset,
        ]);

        return $trade;
    }

    // =========================================================================
    // Private Helpers
    // =========================================================================

    /**
     * Validate that the trading account is active and verified.
     *
     * @param  int  $accountId
     * @throws \RuntimeException  If account is not active/verified.
     */
    private function validateTradingAccount(int $accountId): void
    {
        $account = $this->accountRepository->findForUser($accountId);

        if (!$account->isReady() && !$account->isSimulated()) {
            throw new \RuntimeException(
                "Trading account \"{$account->name}\" is not ready. "
                . "Status: {$account->status->label()}. "
                . "Please verify your credentials or activate a different account."
            );
        }
    }

    /**
     * Publish an execute_trade command to Redis.
     *
     * @param  Trade  $trade
     * @throws \RuntimeException  If Redis publish fails.
     */
    private function publishExecuteCommand(Trade $trade): void
    {
        try {
            $payload = json_encode([
                'action'              => 'execute_trade',
                'trade_id'            => $trade->id,
                'user_id'             => $trade->user_id,
                'trading_account_id'  => $trade->trading_account_id,
                'parsed_signal_id'    => $trade->parsed_signal_id,
                'asset'               => $trade->asset,
                'direction'           => $trade->direction->value,
                'duration_seconds'    => $trade->duration_seconds,
                'stake_amount'        => $trade->stake_amount,
                'broker_identifier'   => $trade->tradingAccount->broker_identifier,
                'account_type'        => $trade->tradingAccount->account_type->value,
                'issued_at'           => now()->toISOString(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            $receivers = $this->redis
                ->connection()
                ->publish(self::TRADING_COMMANDS_CHANNEL, $payload);

            Log::info('TradeService: Execute command published to Redis.', [
                'trade_id'  => $trade->id,
                'receivers' => $receivers,
            ]);

        } catch (\Throwable $e) {
            Log::error('TradeService: Failed to publish execute command.', [
                'trade_id' => $trade->id,
                'error'    => $e->getMessage(),
            ]);

            throw new \RuntimeException(
                'Failed to queue trade for execution. '
                . 'The trade has been saved and can be retried.',
                previous: $e
            );
        }
    }

    /**
     * Publish a cancel_trade command to Redis.
     *
     * @param  Trade  $trade
     */
    private function publishCancelCommand(Trade $trade): void
    {
        try {
            $payload = json_encode([
                'action'   => 'cancel_trade',
                'trade_id' => $trade->id,
                'user_id'  => $trade->user_id,
                'issued_at'=> now()->toISOString(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            $this->redis
                ->connection()
                ->publish(self::TRADING_COMMANDS_CHANNEL, $payload);

        } catch (\Throwable $e) {
            // Cancel Redis publish is best-effort.
            // The DB status is already CANCELLED — that's the source of truth.
            Log::warning('TradeService: Failed to publish cancel command (non-critical).', [
                'trade_id' => $trade->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
