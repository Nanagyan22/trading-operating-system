<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\TradeResult;
use App\Enums\TradeDirection;
use App\Enums\BrokerStatus;

/**
 * BrokerInterface — Core Contract for all broker integrations.
 *
 * Every broker (live or simulated) MUST implement this interface.
 * The system never calls a broker directly — only through this contract.
 * Adding a new broker requires zero changes to core business logic.
 *
 * @package App\Contracts
 */
interface BrokerInterface
{
    /**
     * Establish a connection to the broker using the provided credentials.
     *
     * Credentials are passed at runtime (decrypted by the credential service).
     * This method must validate the connection is live before returning true.
     *
     * @param  array<string, string>  $credentials  Decrypted broker credentials (e.g., ['api_key' => '...', 'api_secret' => '...'])
     * @return bool                                  True if connection succeeded, false otherwise.
     * @throws \App\Exceptions\BrokerConnectionException  On hard connection failures.
     */
    public function connect(array $credentials): bool;

    /**
     * Gracefully terminate the connection to the broker.
     *
     * Must clean up any open sessions, WebSocket connections, or HTTP clients.
     *
     * @return bool True if disconnected cleanly.
     */
    public function disconnect(): bool;

    /**
     * Verify the broker connection is currently active and authenticated.
     *
     * @return bool True if the connection is alive and authenticated.
     */
    public function isConnected(): bool;

    /**
     * Execute a trade on the broker platform.
     *
     * @param  string         $asset      The asset symbol (e.g., 'EURUSD', 'BTCUSDT').
     * @param  TradeDirection $direction  BUY or SELL — use the Enum to prevent raw string errors.
     * @param  float          $amount     The stake/investment amount in account currency.
     * @param  int            $duration   Duration in seconds for the trade expiry.
     * @param  array<string, mixed> $options  Optional broker-specific parameters (e.g., ['martingale' => true]).
     * @return TradeResult                Standardized result DTO — ALL brokers return this same shape.
     * @throws \App\Exceptions\TradeExecutionException  On execution failure.
     * @throws \App\Exceptions\BrokerConnectionException  If not connected.
     */
    public function executeTrade(
        string $asset,
        TradeDirection $direction,
        float $amount,
        int $duration,
        array $options = []
    ): TradeResult;

    /**
     * Retrieve the current account balance from the broker.
     *
     * @return float  Current balance in the account's base currency.
     * @throws \App\Exceptions\BrokerConnectionException  If not connected.
     */
    public function getBalance(): float;

    /**
     * Retrieve the current equity (balance + open P&L).
     *
     * @return float  Current equity value.
     */
    public function getEquity(): float;

    /**
     * Fetch the result/status of a previously executed trade by its broker-side ID.
     *
     * @param  string $tradeId  The broker's trade identifier returned in TradeResult.
     * @return TradeResult      Updated TradeResult with current status and profit/loss.
     * @throws \App\Exceptions\TradeNotFoundException  If the trade ID is unknown.
     */
    public function getTradeResult(string $tradeId): TradeResult;

    /**
     * Retrieve a list of all currently open/active trades from the broker.
     *
     * @return array<int, TradeResult>  Array of TradeResult DTOs for each open position.
     */
    public function getOpenTrades(): array;

    /**
     * Retrieve the list of tradeable assets available on this broker.
     *
     * @return array<string, array<string, mixed>>  Associative array keyed by asset symbol.
     *         Example: ['EURUSD' => ['name' => 'Euro/Dollar', 'payout' => 85, 'min_amount' => 1.0]]
     */
    public function getAvailableAssets(): array;

    /**
     * Retrieve the payout percentage for a specific asset and duration.
     *
     * @param  string $asset     The asset symbol.
     * @param  int    $duration  Duration in seconds.
     * @return float             Payout percentage (e.g., 85.0 means 85%).
     */
    public function getAssetPayout(string $asset, int $duration): float;

    /**
     * Get the current broker connection and account status.
     *
     * @return BrokerStatus  Enum representing the broker's current state.
     */
    public function getStatus(): BrokerStatus;

    /**
     * Return the unique machine-readable identifier for this broker.
     * Used by BrokerManager to resolve the correct implementation.
     *
     * @return string  e.g., 'pocket_option', 'quotex', 'simulator'
     */
    public function getIdentifier(): string;

    /**
     * Return the human-readable display name for this broker.
     *
     * @return string  e.g., 'Pocket Option', 'Quotex', 'Simulator'
     */
    public function getDisplayName(): string;

    /**
     * Return the broker's supported features as a capability map.
     * Used by the UI and strategy engine to conditionally enable features.
     *
     * @return array<string, bool>
     *         Example: ['martingale' => true, 'demo_account' => true, 'websocket' => false]
     */
    public function getCapabilities(): array;

    /**
     * Ping the broker API to measure latency.
     * Used by the health check system.
     *
     * @return int  Round-trip latency in milliseconds, or -1 if unreachable.
     */
    public function ping(): int;
}
