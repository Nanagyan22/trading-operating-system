<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SimulatorConfiguration;
use App\Models\TradingAccount;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * SimulatorRepository — The ONLY layer that queries simulator_configurations.
 *
 * DATA ISOLATION ENFORCEMENT:
 * Every method applies where('user_id', $this->userId()) BEFORE any query.
 * No exceptions. Eloquent only. No raw SQL.
 *
 * ALSO manages simulator-related TradingAccount reads (balance reset).
 * All TradingAccount queries here also enforce user_id isolation.
 *
 * @package App\Repositories
 */
final class SimulatorRepository
{
    /**
     * Resolve the authenticated user's ID.
     *
     * @throws \RuntimeException
     */
    private function userId(): int
    {
        $id = Auth::id();

        if ($id === null) {
            throw new \RuntimeException(
                'SimulatorRepository: Cannot resolve user ID. No authenticated user.'
            );
        }

        return $id;
    }

    // =========================================================================
    // SimulatorConfiguration — Read Operations
    // =========================================================================

    /**
     * Retrieve all simulator configurations for the authenticated user,
     * with their associated trading accounts eager-loaded.
     *
     * @return Collection<int, SimulatorConfiguration>
     */
    public function getAllForUser(): Collection
    {
        return SimulatorConfiguration::where('user_id', $this->userId())
            ->with([
                'tradingAccount:id,name,broker_identifier,account_type,balance,currency,status,is_active',
            ])
            ->orderByDesc('is_active')
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Retrieve a specific simulator configuration by ID.
     * ENFORCES: Config must belong to the authenticated user.
     *
     * @param  int  $id
     * @return SimulatorConfiguration
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findForUser(int $id): SimulatorConfiguration
    {
        return SimulatorConfiguration::where('user_id', $this->userId())
            ->where('id', $id)
            ->with(['tradingAccount:id,name,broker_identifier,account_type,balance,currency,status'])
            ->firstOrFail();
    }

    /**
     * Find a config by its associated trading account ID.
     * ENFORCES: Both the config and account must belong to the authenticated user.
     *
     * @param  int  $tradingAccountId
     * @return SimulatorConfiguration|null
     */
    public function findByAccountForUser(int $tradingAccountId): ?SimulatorConfiguration
    {
        return SimulatorConfiguration::where('user_id', $this->userId())
            ->where('trading_account_id', $tradingAccountId)
            ->with(['tradingAccount:id,name,broker_identifier,account_type,balance,currency,status'])
            ->first();
    }

    /**
     * Check if a configuration already exists for a given account.
     *
     * @param  int  $tradingAccountId
     * @return bool
     */
    public function existsForAccount(int $tradingAccountId): bool
    {
        return SimulatorConfiguration::where('user_id', $this->userId())
            ->where('trading_account_id', $tradingAccountId)
            ->exists();
    }

    /**
     * Retrieve all simulator-type trading accounts for the authenticated user
     * that do NOT yet have a configuration.
     * Used to populate the "Add Configuration" dropdown.
     *
     * @return Collection<int, TradingAccount>
     */
    public function getUnConfiguredSimulatorAccounts(): Collection
    {
        $configuredAccountIds = SimulatorConfiguration::where('user_id', $this->userId())
            ->pluck('trading_account_id');

        return TradingAccount::where('user_id', $this->userId())
            ->where('broker_identifier', 'simulator')
            ->whereNotIn('id', $configuredAccountIds)
            ->orderBy('name')
            ->get();
    }

    // =========================================================================
    // SimulatorConfiguration — Write Operations
    // =========================================================================

    /**
     * Create a new simulator configuration.
     *
     * @param  array<string, mixed>  $data
     * @return SimulatorConfiguration
     */
    public function create(array $data): SimulatorConfiguration
    {
        $data['user_id'] = $this->userId();

        $config = SimulatorConfiguration::create($data);

        Log::info('SimulatorRepository: Configuration created.', [
            'config_id'          => $config->id,
            'user_id'            => $config->user_id,
            'trading_account_id' => $config->trading_account_id,
        ]);

        return $config->load('tradingAccount');
    }

    /**
     * Update a simulator configuration.
     * ENFORCES: Config must belong to the authenticated user.
     *
     * @param  int                   $id
     * @param  array<string, mixed>  $data
     * @return SimulatorConfiguration
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function update(int $id, array $data): SimulatorConfiguration
    {
        $config = $this->findForUser($id);

        // Strip fields that must not be changed via update
        unset($data['user_id'], $data['trading_account_id']);

        $config->fill($data);
        $config->save();

        Log::info('SimulatorRepository: Configuration updated.', [
            'config_id' => $config->id,
            'user_id'   => $config->user_id,
            'fields'    => array_keys($data),
        ]);

        return $config->fresh(['tradingAccount']);
    }

    /**
     * Delete a simulator configuration.
     * ENFORCES: Config must belong to the authenticated user.
     *
     * @param  int  $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $config = $this->findForUser($id);
        return (bool) $config->delete();
    }

    // =========================================================================
    // TradingAccount — Balance Operations (user-isolated)
    // =========================================================================

    /**
     * Find a simulator trading account by ID.
     * ENFORCES: Account must belong to the authenticated user AND be a simulator.
     *
     * @param  int  $accountId
     * @return TradingAccount
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \RuntimeException  If account is not a simulator account.
     */
    public function findSimulatorAccountForUser(int $accountId): TradingAccount
    {
        $account = TradingAccount::where('user_id', $this->userId())
            ->where('id', $accountId)
            ->firstOrFail();

        if (!$account->isSimulated()) {
            throw new \RuntimeException(
                "Account \"{$account->name}\" (ID: {$accountId}) is not a simulator account. "
                . "Balance reset is only available for simulator accounts."
            );
        }

        return $account;
    }

    /**
     * Update the balance of a trading account.
     * ENFORCES: Account must belong to the authenticated user.
     *
     * @param  int    $accountId
     * @param  float  $newBalance
     * @return TradingAccount
     */
    public function updateAccountBalance(int $accountId, float $newBalance): TradingAccount
    {
        $account = TradingAccount::where('user_id', $this->userId())
            ->where('id', $accountId)
            ->firstOrFail();

        $account->update([
            'balance'       => $newBalance,
            'equity'        => $newBalance, // Reset equity to match balance on reset
        ]);

        Log::info('SimulatorRepository: Demo balance reset.', [
            'account_id'  => $accountId,
            'user_id'     => $this->userId(),
            'new_balance' => $newBalance,
        ]);

        return $account->fresh();
    }

    /**
     * Mark the last_reset_at timestamp on a configuration.
     *
     * @param  int  $configId
     * @return SimulatorConfiguration
     */
    public function markBalanceReset(int $configId): SimulatorConfiguration
    {
        $config = $this->findForUser($configId);
        $config->update(['last_reset_at' => now()]);

        return $config->fresh(['tradingAccount']);
    }
}
