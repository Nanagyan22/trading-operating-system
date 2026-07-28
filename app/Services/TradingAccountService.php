<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\SignalDTO;
use App\Enums\TradingAccountStatus;
use App\Models\TradingAccount;
use App\Repositories\TradingAccountRepository;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * TradingAccountService — Business logic for managing trading accounts.
 *
 * RESPONSIBILITIES:
 * - Orchestrate create/update/delete through the Repository.
 * - Enforce business rules (e.g., unique names, max account limits).
 * - Publish verification commands to Redis for the Python service to pick up.
 * - Never query the DB directly — always through the Repository.
 *
 * WHAT THIS SERVICE DOES NOT DO:
 * - Does NOT make HTTP calls to brokers (they use Playwright, not APIs).
 * - Does NOT validate credentials in real-time (Python handles this asynchronously).
 * - Does NOT bypass the Repository's user_id enforcement.
 *
 * @package App\Services
 */
final class TradingAccountService
{
    /**
     * Redis channel for publishing commands to the Python Playwright service.
     */
    private const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    /**
     * Maximum trading accounts a single user can create.
     * Prevents resource abuse.
     */
    private const MAX_ACCOUNTS_PER_USER = 10;

    public function __construct(
        private readonly TradingAccountRepository $repository,
        private readonly RedisFactory             $redis,
    ) {}

    // -------------------------------------------------------------------------
    // Read Operations
    // -------------------------------------------------------------------------

    /**
     * Get all trading accounts for the authenticated user.
     *
     * @return Collection<int, TradingAccount>
     */
    public function getAccountsForUser(): Collection
    {
        return $this->repository->getAllForUser();
    }

    /**
     * Get a single account by ID (ownership enforced by repository).
     *
     * @param  int  $id
     * @return TradingAccount
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function getAccount(int $id): TradingAccount
    {
        return $this->repository->findForUser($id);
    }

    /**
     * Get the currently active account for the authenticated user.
     */
    public function getActiveAccount(): ?TradingAccount
    {
        return $this->repository->getActiveForUser();
    }

    // -------------------------------------------------------------------------
    // Write Operations
    // -------------------------------------------------------------------------

    /**
     * Create a new trading account.
     *
     * Business Rules:
     * 1. User must not exceed MAX_ACCOUNTS_PER_USER.
     * 2. Account name must be unique per user.
     * 3. After creation, publish a VERIFY_ACCOUNT command to Redis.
     *    The Python service will attempt to connect and update the status.
     * 4. Simulator accounts are auto-verified (no real connection needed).
     *
     * @param  array<string, mixed>  $validated  Validated data from StoreTradingAccountRequest.
     * @return TradingAccount
     * @throws \RuntimeException  On business rule violations.
     */
    public function createAccount(array $validated): TradingAccount
    {
        // Rule 1: Account limit
        $count = $this->repository->countForUser();
        if ($count >= self::MAX_ACCOUNTS_PER_USER) {
            throw new \RuntimeException(
                "You have reached the maximum limit of " . self::MAX_ACCOUNTS_PER_USER . " trading accounts."
            );
        }

        // Rule 2: Unique name per user
        if ($this->repository->nameExistsForUser($validated['name'])) {
            throw new \RuntimeException(
                "You already have an account named \"{$validated['name']}\". Please choose a different name."
            );
        }

        // Build the data payload — credentials stay as the array from the request
        // The Model cast will encrypt them on save
        $data = $this->buildAccountData($validated);

        $account = $this->repository->create($data);

        // Rule 3/4: Auto-verify simulator, queue verification for real brokers
        if ($account->isSimulated()) {
            $this->repository->updateStatus($account->id, TradingAccountStatus::VERIFIED);
            $account = $this->repository->findForUser($account->id);
        } else {
            $this->publishVerificationCommand($account);
        }

        return $account;
    }

    /**
     * Update an existing trading account.
     *
     * If credentials are updated, the account status resets to PENDING_VERIFICATION
     * and a new verification command is published to Redis.
     *
     * @param  int                   $id
     * @param  array<string, mixed>  $validated
     * @return TradingAccount
     * @throws \RuntimeException
     */
    public function updateAccount(int $id, array $validated): TradingAccount
    {
        $existing = $this->repository->findForUser($id);

        // Unique name check (excluding current account)
        if ($this->repository->nameExistsForUser($validated['name'], excludeId: $id)) {
            throw new \RuntimeException(
                "You already have an account named \"{$validated['name']}\". Please choose a different name."
            );
        }

        $credentialsUpdated = $this->credentialsChanged($existing, $validated);

        $data = $this->buildAccountData($validated, isUpdate: true);

        // If credentials changed: merge in new credentials, reset verification status
        if ($credentialsUpdated && !empty($validated['credentials'])) {
            $data['credentials'] = $validated['credentials'];
        } elseif ($credentialsUpdated === false) {
            // No credentials submitted — preserve existing (don't overwrite with null)
            unset($data['credentials']);
        }

        $account = $this->repository->update($id, $data);

        // Re-queue verification if credentials changed and broker is not simulator
        if ($credentialsUpdated && !$account->isSimulated()) {
            $this->repository->updateStatus($account->id, TradingAccountStatus::PENDING_VERIFICATION);
            $this->publishVerificationCommand($account);
            $account = $this->repository->findForUser($account->id);
        }

        return $account;
    }

    /**
     * Delete a trading account.
     *
     * @param  int  $id
     * @return bool
     * @throws \RuntimeException  If account is currently active.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function deleteAccount(int $id): bool
    {
        return $this->repository->delete($id);
    }

    /**
     * Set a trading account as the active/selected account for the user.
     * This is an atomic operation — only one account can be active at a time.
     *
     * @param  int  $id
     * @return TradingAccount
     */
    public function setActiveAccount(int $id): TradingAccount
    {
        $account = $this->repository->findForUser($id);

        if (!$account->status->isHealthy() && !$account->isSimulated()) {
            throw new \RuntimeException(
                "Cannot activate \"{$account->name}\" — account status is {$account->status->label()}. "
                . "Please wait for verification to complete or check your credentials."
            );
        }

        return $this->repository->setActive($id);
    }

    // -------------------------------------------------------------------------
    // Redis Communication
    // -------------------------------------------------------------------------

    /**
     * Publish a VERIFY_ACCOUNT command to the Python service via Redis Pub/Sub.
     *
     * The Python Playwright service subscribes to 'trading.commands'.
     * It will attempt to log in with the credentials and update the account status
     * in the shared MySQL database.
     *
     * SECURITY: Credentials are retrieved from the model (decrypted by cast)
     * and sent to Python via Redis. Redis must be secured (requirepass / TLS).
     * This is the ONLY point where decrypted credentials leave the PHP process.
     *
     * @param  TradingAccount  $account
     * @return void
     */
    private function publishVerificationCommand(TradingAccount $account): void
    {
        try {
            $payload = json_encode([
                'command'           => 'VERIFY_ACCOUNT',
                'account_id'        => $account->id,
                'user_id'           => $account->user_id,
                'broker_identifier' => $account->broker_identifier,
                'account_type'      => $account->account_type->value,
                'credentials'       => $account->credentials, // Decrypted array
                'issued_at'         => now()->toISOString(),
            ], JSON_THROW_ON_ERROR);

            $this->redis->connection()->publish(
                self::TRADING_COMMANDS_CHANNEL,
                $payload
            );

            Log::info('TradingAccountService: Verification command published.', [
                'account_id'        => $account->id,
                'broker_identifier' => $account->broker_identifier,
                // Never log credentials here
            ]);

        } catch (\Throwable $e) {
            Log::error('TradingAccountService: Failed to publish verification command.', [
                'account_id' => $account->id,
                'error'      => $e->getMessage(),
            ]);
            // Don't re-throw — account is created, verification is async
        }
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    /**
     * Build the clean data array for create/update operations.
     *
     * @param  array<string, mixed>  $validated
     * @param  bool                  $isUpdate
     * @return array<string, mixed>
     */
    private function buildAccountData(array $validated, bool $isUpdate = false): array
    {
        $data = [
            'broker_identifier' => $validated['broker_identifier'] ?? null,
            'name'              => $validated['name'],
            'account_type'      => $validated['account_type'],
            'currency'          => $validated['currency'] ?? 'USD',
            'notes'             => $validated['notes'] ?? null,
        ];

        // Strip null broker_identifier on update (not updatable)
        if ($isUpdate) {
            unset($data['broker_identifier']);
        }

        // Include credentials if provided and non-empty
        if (!empty($validated['credentials']) && is_array($validated['credentials'])) {
            // Filter out empty credential fields before encrypting
            $data['credentials'] = array_filter(
                $validated['credentials'],
                fn(mixed $v): bool => $v !== null && $v !== ''
            );
        }

        return $data;
    }

    /**
     * Determine whether the submitted credentials differ from the stored ones.
     * Used to decide if re-verification is needed.
     *
     * @param  TradingAccount        $existing
     * @param  array<string, mixed>  $validated
     * @return bool
     */
    private function credentialsChanged(TradingAccount $existing, array $validated): bool
    {
        if (empty($validated['credentials'])) {
            return false;
        }

        $submitted = array_filter(
            $validated['credentials'],
            fn(mixed $v): bool => $v !== null && $v !== ''
        );

        if (empty($submitted)) {
            return false;
        }

        $existing_credentials = $existing->credentials ?? [];

        foreach ($submitted as $key => $value) {
            if (($existing_credentials[$key] ?? null) !== $value) {
                return true;
            }
        }

        return false;
    }
}
