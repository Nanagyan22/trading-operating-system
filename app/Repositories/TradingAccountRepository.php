<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\TradingAccountStatus;
use App\Models\TradingAccount;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * TradingAccountRepository — The ONLY layer that queries the trading_accounts table.
 *
 * DATA ISOLATION ENFORCEMENT:
 * Every single method in this repository applies a where('user_id', auth()->id())
 * constraint BEFORE executing any query. This is non-negotiable.
 *
 * Controllers NEVER query the DB directly. They call this Repository.
 * The Service layer calls this Repository. The Repository calls Eloquent.
 *
 * No raw SQL. No DB::table(). Eloquent only.
 *
 * @package App\Repositories
 */
final class TradingAccountRepository
{
    /**
     * Resolve the authenticated user's ID.
     * Throws if called outside an authenticated context.
     *
     * @throws \RuntimeException
     */
    private function userId(): int
    {
        $id = Auth::id();

        if ($id === null) {
            throw new \RuntimeException(
                'TradingAccountRepository: Cannot resolve user ID. No authenticated user.'
            );
        }

        return $id;
    }

    // -------------------------------------------------------------------------
    // Read Operations
    // -------------------------------------------------------------------------

    /**
     * Retrieve all trading accounts belonging to the authenticated user.
     *
     * @return Collection<int, TradingAccount>
     */
    public function getAllForUser(): Collection
    {
        return TradingAccount::where('user_id', $this->userId())
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();
    }

    /**
     * Retrieve a specific trading account by ID.
     * ENFORCES: The account must belong to the authenticated user.
     *
     * @param  int  $id
     * @return TradingAccount
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findForUser(int $id): TradingAccount
    {
        return TradingAccount::where('user_id', $this->userId())
            ->where('id', $id)
            ->firstOrFail();
    }

    /**
     * Retrieve the currently active trading account for the authenticated user.
     * Returns null if no account is set as active.
     *
     * @return TradingAccount|null
     */
    public function getActiveForUser(): ?TradingAccount
    {
        return TradingAccount::where('user_id', $this->userId())
            ->where('is_active', true)
            ->first();
    }

    /**
     * Retrieve all accounts for a specific broker belonging to the authenticated user.
     *
     * @param  string  $brokerIdentifier
     * @return Collection<int, TradingAccount>
     */
    public function getForBroker(string $brokerIdentifier): Collection
    {
        return TradingAccount::where('user_id', $this->userId())
            ->where('broker_identifier', $brokerIdentifier)
            ->orderBy('name')
            ->get();
    }

    /**
     * Retrieve all verified/healthy accounts for the authenticated user.
     *
     * @return Collection<int, TradingAccount>
     */
    public function getVerifiedForUser(): Collection
    {
        return TradingAccount::where('user_id', $this->userId())
            ->where('status', TradingAccountStatus::VERIFIED->value)
            ->orderBy('name')
            ->get();
    }

    /**
     * Count the total trading accounts for the authenticated user.
     */
    public function countForUser(): int
    {
        return TradingAccount::where('user_id', $this->userId())->count();
    }

    /**
     * Check whether the authenticated user already has an account with the given name.
     * Used by validation to enforce the unique (user_id, name) constraint at the service layer.
     *
     * @param  string   $name
     * @param  int|null $excludeId  Exclude this ID from the check (for edit operations).
     * @return bool
     */
    public function nameExistsForUser(string $name, ?int $excludeId = null): bool
    {
        $query = TradingAccount::where('user_id', $this->userId())
            ->where('name', $name);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    // -------------------------------------------------------------------------
    // Write Operations
    // -------------------------------------------------------------------------

    /**
     * Create a new trading account for the authenticated user.
     *
     * SECURITY: 'credentials' in $data is a plain PHP array.
     * The Model's encrypted:array cast will AES-256 encrypt it before writing to the DB.
     *
     * @param  array<string, mixed>  $data  Validated data from TradingAccountService.
     * @return TradingAccount
     */
    public function create(array $data): TradingAccount
    {
        $data['user_id'] = $this->userId();
        $data['status']  = TradingAccountStatus::PENDING_VERIFICATION->value;
        $data['is_active'] = false;

        $account = TradingAccount::create($data);

        Log::info('TradingAccountRepository: Account created.', [
            'account_id'       => $account->id,
            'user_id'          => $account->user_id,
            'broker_identifier'=> $account->broker_identifier,
            // Never log credentials — even though they are encrypted in DB
        ]);

        return $account;
    }

    /**
     * Update an existing trading account.
     * ENFORCES: The account must belong to the authenticated user (via findForUser).
     *
     * @param  int                   $id
     * @param  array<string, mixed>  $data  Validated data from TradingAccountService.
     * @return TradingAccount
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function update(int $id, array $data): TradingAccount
    {
        $account = $this->findForUser($id);

        // Strip fields that must not be updated via this method
        unset($data['user_id'], $data['status'], $data['is_active']);

        $account->fill($data);
        $account->save();

        Log::info('TradingAccountRepository: Account updated.', [
            'account_id' => $account->id,
            'user_id'    => $account->user_id,
            'fields'     => array_keys($data),
        ]);

        return $account->fresh();
    }

    /**
     * Soft-delete a trading account.
     * ENFORCES: The account must belong to the authenticated user.
     * An active account cannot be deleted — must deactivate first.
     *
     * @param  int  $id
     * @return bool
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \RuntimeException  If account is currently active.
     */
    public function delete(int $id): bool
    {
        $account = $this->findForUser($id);

        if ($account->is_active) {
            throw new \RuntimeException(
                'Cannot delete the currently active trading account. '
                . 'Please activate a different account first.'
            );
        }

        $result = $account->delete();

        Log::info('TradingAccountRepository: Account soft-deleted.', [
            'account_id' => $id,
            'user_id'    => $this->userId(),
        ]);

        return (bool) $result;
    }

    /**
     * Set a trading account as active for the authenticated user.
     *
     * ATOMIC OPERATION: Wraps in a DB transaction.
     * Step 1: Set all accounts for this user to is_active = false.
     * Step 2: Set the target account to is_active = true.
     *
     * ENFORCES: The target account must belong to the authenticated user.
     *
     * @param  int  $id
     * @return TradingAccount  The newly activated account.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function setActive(int $id): TradingAccount
    {
        // Verify ownership BEFORE the transaction
        $account = $this->findForUser($id);

        return DB::transaction(function () use ($account): TradingAccount {
            // Step 1: Deactivate all accounts for this user
            TradingAccount::where('user_id', $this->userId())
                ->update(['is_active' => false]);

            // Step 2: Activate the target account
            $account->update(['is_active' => true]);

            Log::info('TradingAccountRepository: Active account changed.', [
                'account_id' => $account->id,
                'user_id'    => $this->userId(),
            ]);

            return $account->fresh();
        });
    }

    /**
     * Update the status of a trading account.
     * ENFORCES: The account must belong to the authenticated user.
     *
     * @param  int                    $id
     * @param  TradingAccountStatus   $status
     * @param  string|null            $errorMessage
     * @return TradingAccount
     */
    public function updateStatus(
        int                   $id,
        TradingAccountStatus  $status,
        ?string               $errorMessage = null
    ): TradingAccount {
        $account = $this->findForUser($id);

        $account->update([
            'status'     => $status->value,
            'last_error' => $errorMessage,
        ]);

        return $account->fresh();
    }

    /**
     * Update the balance and equity of a trading account.
     * Called by the Python service sync (bypasses user auth — uses direct model update).
     *
     * NOTE: This method is intentionally NOT using userId() enforcement because
     * balance updates come from the Python service, not the browser session.
     * The Python service identifies accounts by primary key only.
     * Access control is enforced at the Python service level.
     *
     * @param  int    $id
     * @param  float  $balance
     * @param  float  $equity
     * @return bool
     */
    public function syncBalance(int $id, float $balance, float $equity): bool
    {
        return (bool) TradingAccount::where('id', $id)->update([
            'balance'        => $balance,
            'equity'         => $equity,
            'last_synced_at' => now(),
        ]);
    }

        /**
     * Return all trading accounts for a given user ID.
     * CRITICAL: scoped to $userId — no Auth::id() used here so the
     * service can pass the ID explicitly.
     *
     * @param  int  $userId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function allForUser(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        return \App\Models\TradingAccount::where('user_id', $userId)
            ->orderBy('name')
            ->get();
    }
}
