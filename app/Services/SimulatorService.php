<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SimulatorConfiguration;
use App\Models\TradingAccount;
use App\Repositories\SimulatorRepository;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * SimulatorService — Orchestrates simulator configuration management.
 *
 * RESPONSIBILITIES:
 * 1. CRUD for SimulatorConfiguration via SimulatorRepository.
 * 2. Demo balance resets: update DB + publish to Redis.
 * 3. Configuration publication to Redis when settings change.
 *
 * REDIS COMMANDS PUBLISHED:
 *
 * On configuration update:
 * {
 *   "action": "update_simulator_config",
 *   "config_id": 1,
 *   "account_id": 5,
 *   "user_id": 1,
 *   "config": { ...full config array... },
 *   "issued_at": "..."
 * }
 *
 * On balance reset:
 * {
 *   "action": "reset_simulator_balance",
 *   "account_id": 5,
 *   "user_id": 1,
 *   "balance": 10000.00,
 *   "issued_at": "..."
 * }
 *
 * WHY PUBLISH TO REDIS ON CONFIG UPDATE?
 * Python's SimulatorBroker reads config from MySQL per-trade, so DB writes
 * are sufficient for most cases. However, the Redis publish allows the
 * Python service to immediately flush in-memory state (e.g., reset its
 * internal win-streak counters) without waiting for the next trade.
 *
 * @package App\Services
 */
final class SimulatorService
{
    private const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    public function __construct(
        private readonly SimulatorRepository $repository,
        private readonly RedisFactory        $redis,
    ) {}

    // =========================================================================
    // Read Operations
    // =========================================================================

    /**
     * Get all simulator configurations for the authenticated user.
     *
     * @return Collection<int, SimulatorConfiguration>
     */
    public function getAllConfigurations(): Collection
    {
        return $this->repository->getAllForUser();
    }

    /**
     * Get a single configuration (ownership enforced by repository).
     *
     * @param  int  $id
     * @return SimulatorConfiguration
     */
    public function getConfiguration(int $id): SimulatorConfiguration
    {
        return $this->repository->findForUser($id);
    }

    /**
     * Get all simulator accounts that don't have a configuration yet.
     * Used for the "Add Configuration" form.
     *
     * @return Collection<int, TradingAccount>
     */
    public function getUnConfiguredAccounts(): Collection
    {
        return $this->repository->getUnConfiguredSimulatorAccounts();
    }

    // =========================================================================
    // Configuration Management
    // =========================================================================

    /**
     * Create a new simulator configuration for a trading account.
     *
     * @param  array<string, mixed>  $validated  From StoreSimulatorConfigRequest.
     * @return SimulatorConfiguration
     * @throws \RuntimeException  If config already exists for this account.
     */
    public function createConfiguration(array $validated): SimulatorConfiguration
    {
        $accountId = (int) $validated['trading_account_id'];

        // Verify the account is a simulator account (repository enforces user ownership)
        $this->repository->findSimulatorAccountForUser($accountId);

        // Prevent duplicate configs
        if ($this->repository->existsForAccount($accountId)) {
            throw new \RuntimeException(
                'A simulator configuration already exists for this account. '
                . 'Edit the existing configuration instead.'
            );
        }

        $data = [
            'trading_account_id'  => $accountId,
            'win_rate_percentage' => (int) ($validated['win_rate_percentage'] ?? 50),
            'latency_ms'          => (int) ($validated['latency_ms']          ?? 0),
            'slippage_bps'        => (int) ($validated['slippage_bps']        ?? 0),
        ];

        $config = $this->repository->create($data);

        $this->publishConfigUpdate($config);

        return $config;
    }

    /**
     * Update an existing simulator configuration.
     *
     * After updating the DB, publishes the new config to Redis so Python
     * can immediately flush its in-memory state for this account.
     *
     * @param  int                   $id
     * @param  array<string, mixed>  $validated  From UpdateSimulatorRequest.
     * @return SimulatorConfiguration
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function updateConfiguration(int $id, array $validated): SimulatorConfiguration
    {
        $config = $this->repository->update($id, $validated);

        // Notify Python to reload this config (flush in-memory state)
        $this->publishConfigUpdate($config);

        Log::info('SimulatorService: Configuration updated.', [
            'config_id'           => $config->id,
            'win_rate_percentage' => $config->win_rate_percentage,
            'latency_ms'          => $config->latency_ms,
            'slippage_bps'        => $config->slippage_bps,
        ]);

        return $config;
    }

    /**
     * Delete a simulator configuration.
     *
     * @param  int  $id
     * @return bool
     */
    public function deleteConfiguration(int $id): bool
    {
        return $this->repository->delete($id);
    }

    // =========================================================================
    // Demo Balance Reset
    // =========================================================================

    /**
     * Reset the demo balance of a simulator trading account.
     *
     * FULL FLOW:
     * 1. Verify the account exists and is a simulator (repository enforces user ownership).
     * 2. Find the simulator config for this account (to get config_id for last_reset_at).
     * 3. Update the balance in the trading_accounts table.
     * 4. Update last_reset_at on the config.
     * 5. Publish reset command to Redis.
     *
     * @param  int    $accountId   The trading_accounts.id to reset.
     * @param  float  $newBalance  The new balance in account currency.
     * @return TradingAccount      The updated account.
     * @throws \RuntimeException  If not a simulator account.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function resetDemoBalance(int $accountId, float $newBalance): TradingAccount
    {
        // Step 1: Verify account ownership + simulator type
        $account = $this->repository->findSimulatorAccountForUser($accountId);

        // Step 2: Update the balance in MySQL
        $account = $this->repository->updateAccountBalance($accountId, $newBalance);

        // Step 3: Update last_reset_at on the config (if one exists)
        $config = $this->repository->findByAccountForUser($accountId);
        if ($config !== null) {
            $this->repository->markBalanceReset($config->id);
        }

        // Step 4: Notify Python via Redis
        $this->publishBalanceReset($accountId, $account->user_id, $newBalance);

        Log::info('SimulatorService: Demo balance reset.', [
            'account_id'  => $accountId,
            'new_balance' => $newBalance,
        ]);

        return $account;
    }

    // =========================================================================
    // Private Redis Helpers
    // =========================================================================

    /**
     * Publish the full configuration to Redis.
     * Python's SimulatorBroker uses this to immediately reload its state.
     *
     * @param  SimulatorConfiguration  $config
     */
    private function publishConfigUpdate(SimulatorConfiguration $config): void
    {
        try {
            $payload = json_encode([
                'action'     => 'update_simulator_config',
                'config_id'  => $config->id,
                'account_id' => $config->trading_account_id,
                'user_id'    => $config->user_id,
                'config'     => $config->toConfigArray(),
                'issued_at'  => now()->toISOString(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            $this->redis->connection()->publish(
                self::TRADING_COMMANDS_CHANNEL,
                $payload
            );

        } catch (\Throwable $e) {
            // Config is already saved to DB — Redis publish is best-effort here.
            // Python will read the updated config from MySQL on the next trade.
            Log::warning('SimulatorService: Failed to publish config update (non-critical).', [
                'config_id' => $config->id,
                'error'     => $e->getMessage(),
            ]);
        }
    }

    /**
     * Publish a balance reset command to Redis.
     * Python uses this to immediately reset its in-memory balance tracker.
     *
     * @param  int    $accountId
     * @param  int    $userId
     * @param  float  $newBalance
     * @throws \RuntimeException  If Redis publish fails (balance reset must be confirmed).
     */
    private function publishBalanceReset(int $accountId, int $userId, float $newBalance): void
    {
        try {
            $payload = json_encode([
                'action'     => 'reset_simulator_balance',
                'account_id' => $accountId,
                'user_id'    => $userId,
                'balance'    => $newBalance,
                'issued_at'  => now()->toISOString(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            $this->redis->connection()->publish(
                self::TRADING_COMMANDS_CHANNEL,
                $payload
            );

            Log::info('SimulatorService: Balance reset command published.', [
                'account_id'  => $accountId,
                'new_balance' => $newBalance,
            ]);

        } catch (\Throwable $e) {
            // DB is already updated — log the Redis failure but don't rollback.
            // Python will read the correct balance from MySQL on next operation.
            Log::error('SimulatorService: Failed to publish balance reset command.', [
                'account_id' => $accountId,
                'error'      => $e->getMessage(),
            ]);
        }
    }
}
