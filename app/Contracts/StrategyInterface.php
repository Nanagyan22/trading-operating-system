<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\SignalDTO;
use App\Enums\SignalStrength;
use Illuminate\Support\Collection;

/**
 * StrategyInterface — Core Contract for all signal-producing strategies.
 *
 * ARCHITECTURE:
 * A "Strategy" in this system is a signal SOURCE adapter — not a trading algorithm.
 * It knows HOW to connect to a signal source (Telegram, API, manual input, simulator)
 * and how to parse raw data into a standardized SignalDTO.
 *
 * The system never calls a strategy implementation directly from business logic.
 * It always calls through this interface via the StrategyManager.
 *
 * FLOW:
 * StrategyInterface::fetchSignals()
 *   → Collection<SignalDTO>
 *     → SignalDispatchService (Phase 5b)
 *       → Redis 'trading.commands' (Pub/Sub)
 *         → Python Playwright
 *           → Broker Website
 *
 * Adding a new signal source requires zero changes to core business logic.
 * Simply implement this interface and register in config/strategies.php.
 *
 * @package App\Contracts
 */
interface StrategyInterface
{
    /**
     * Return the unique machine-readable identifier for this strategy.
     * Used by StrategyManager to resolve implementations.
     * Must be a lowercase snake_case string.
     *
     * @return string  e.g., 'lorenzo_vip', 'manual_signal', 'simulator'
     */
    public function getId(): string;

    /**
     * Return the human-readable display name for this strategy.
     *
     * @return string  e.g., 'Lorenzo VIP Telegram Signals'
     */
    public function getName(): string;

    /**
     * Return a detailed description of how this strategy sources signals.
     * Displayed in the UI strategy cards.
     *
     * @return string
     */
    public function getDescription(): string;

    /**
     * Return the strategy's author or signal provider name.
     *
     * @return string  e.g., 'Lorenzo', 'Manual', 'System'
     */
    public function getAuthor(): string;

    /**
     * Fetch all currently available/pending signals from this strategy's source.
     *
     * For Telegram strategies: reads from Redis signal_feed:{user_id} (written by Python Telethon).
     * For Simulator strategies: generates synthetic signals from historical data.
     * For Manual strategies: reads from a pending signals queue in the DB.
     *
     * IMPORTANT: This method MUST enforce data isolation.
     * Only return signals belonging to the given $userId.
     *
     * @param  int                   $userId   The authenticated user's ID (data isolation).
     * @param  array<string, mixed>  $options  Optional fetch parameters (e.g., ['limit' => 10]).
     * @return Collection<int, SignalDTO>       Collection of pending signals ready for dispatch.
     */
    public function fetchSignals(int $userId, array $options = []): Collection;

    /**
     * Parse a raw message or data payload into a SignalDTO.
     *
     * This is the core parsing logic for each strategy.
     * For Telegram: parses text like "EURUSD CALL 5m" into a structured SignalDTO.
     * For API: maps JSON fields to SignalDTO properties.
     *
     * Returns null if the raw data cannot be parsed into a valid signal.
     *
     * @param  mixed                $rawData   The unparsed signal data (string, array, etc.)
     * @param  int                  $userId    The authenticated user's ID.
     * @param  array<string, mixed> $context   Additional context (e.g., telegram channel, message ID).
     * @return SignalDTO|null                  Parsed DTO, or null if unparseable.
     */
    public function parseSignal(mixed $rawData, int $userId, array $context = []): ?SignalDTO;

    /**
     * Validate a parsed SignalDTO against this strategy's quality rules.
     *
     * This goes beyond the DTO's own constructor validation.
     * Checks strategy-specific rules: is the asset supported? Is the duration valid?
     * Is the signal within the trading session window?
     *
     * Returns the SignalStrength enum based on validation quality.
     * Returns null if the signal is completely invalid and should be rejected.
     *
     * @param  SignalDTO  $signal  The signal to validate.
     * @return SignalStrength|null  Strength rating if valid, null if invalid.
     */
    public function validateSignal(SignalDTO $signal): ?SignalStrength;

    /**
     * Return the strategy's configuration schema and current values.
     *
     * Used by the UI to render configuration forms and by the StrategyManager
     * to validate user-provided configuration options.
     *
     * @return array<string, mixed>  Nested config array with 'schema' and 'values' keys.
     *
     * Example return:
     * [
     *   'schema' => [
     *     'telegram_channel' => ['type' => 'string', 'required' => true, 'label' => 'Channel ID'],
     *     'min_confidence'   => ['type' => 'float',  'required' => false, 'default' => 0.7],
     *   ],
     *   'values' => [
     *     'telegram_channel' => '@lorenzo_vip',
     *     'min_confidence'   => 0.75,
     *   ],
     * ]
     */
    public function getConfiguration(): array;

    /**
     * Return the list of asset symbols this strategy can produce signals for.
     * Used for UI display and pre-flight validation.
     *
     * @return array<int, string>  e.g., ['EURUSD', 'GBPUSD', 'BTCUSDT']
     */
    public function getSupportedAssets(): array;

    /**
     * Return the valid trade durations (in seconds) this strategy supports.
     *
     * @return array<int, int>  e.g., [60, 120, 300] for 1m, 2m, 5m
     */
    public function getSupportedDurations(): array;

    /**
     * Return UI-facing metadata for display on the strategy cards.
     * Must include all data the view needs without additional queries.
     *
     * @return array<string, mixed>
     */
    public function getMetadata(): array;

    /**
     * Whether this strategy is currently active and able to produce signals.
     * A strategy may be inactive if its source (e.g., Telegram bot) is not running.
     *
     * @return bool
     */
    public function isActive(): bool;

    /**
     * Whether this strategy requires user-specific configuration to operate.
     * e.g., Telegram strategy needs a channel ID; Simulator does not.
     *
     * @return bool
     */
    public function requiresConfiguration(): bool;
}
