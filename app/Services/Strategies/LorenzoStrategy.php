<?php

declare(strict_types=1);

namespace App\Services\Strategies;

use App\Contracts\StrategyInterface;
use App\DTOs\SignalDTO;
use App\Enums\SignalSource;
use App\Enums\SignalStrength;
use App\Enums\TradeDirection;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * LorenzoStrategy — Primary Telegram VIP Signal Source.
 *
 * ARCHITECTURE:
 * This strategy does NOT connect to Telegram directly.
 * The Python Telethon service (running 24/7 on the VPS) monitors the Telegram
 * VIP channel and writes parsed messages to Redis using the key:
 *
 *     signal_feed:{user_id}   (Redis List — LPUSH / BRPOP)
 *
 * This strategy's fetchSignals() reads from that Redis list, parses each
 * raw message into a SignalDTO, validates it, and returns the collection
 * to the dispatcher — which then publishes to 'trading.commands'.
 *
 * Raw Telegram message format (Lorenzo's format):
 *   "EURUSD CALL 5M"
 *   "GBP/USD PUT 1M"
 *   "USDJPY - BUY - 2 minutes"
 *
 * @package App\Services\Strategies
 */
final class LorenzoStrategy implements StrategyInterface
{
    /**
     * Redis key template for reading pending signals from Python Telethon.
     * Python writes: LPUSH signal_feed:{user_id} <json_payload>
     * PHP reads:     RPOP signal_feed:{user_id}
     */
    private const SIGNAL_FEED_KEY = 'signal_feed:%d';

    /**
     * Maximum number of signals to pop from Redis per fetch cycle.
     */
    private const MAX_SIGNALS_PER_FETCH = 20;

    /**
     * Supported asset symbols with their normalized forms.
     *
     * @var array<string, string>
     */
    private const ASSET_MAP = [
        'EURUSD'  => 'EURUSD', 'EUR/USD' => 'EURUSD',
        'GBPUSD'  => 'GBPUSD', 'GBP/USD' => 'GBPUSD',
        'USDJPY'  => 'USDJPY', 'USD/JPY' => 'USDJPY',
        'AUDUSD'  => 'AUDUSD', 'AUD/USD' => 'AUDUSD',
        'EURJPY'  => 'EURJPY', 'EUR/JPY' => 'EURJPY',
        'GBPJPY'  => 'GBPJPY', 'GBP/JPY' => 'GBPJPY',
    ];

    /**
     * Supported duration keywords mapped to seconds.
     *
     * @var array<string, int>
     */
    private const DURATION_MAP = [
        '1m' => 60, '1 minute'  => 60,  '1 min'  => 60,
        '2m' => 120,'2 minutes' => 120, '2 min'  => 120,
        '5m' => 300,'5 minutes' => 300, '5 min'  => 300,
    ];

    public function __construct(
        private readonly RedisFactory $redis,
    ) {}

    // -------------------------------------------------------------------------
    // StrategyInterface Implementation
    // -------------------------------------------------------------------------

    public function getId(): string
    {
        return 'lorenzo_vip';
    }

    public function getName(): string
    {
        return 'Lorenzo VIP Signals';
    }

    public function getDescription(): string
    {
        return 'Premium Telegram VIP signal channel managed by Lorenzo. '
             . 'Signals are parsed in real-time by the Python Telethon service '
             . 'and queued via Redis for automated execution.';
    }

    public function getAuthor(): string
    {
        return 'Lorenzo';
    }

    /**
     * Fetch pending signals from Redis for the given user.
     *
     * Reads from the Redis List key: signal_feed:{user_id}
     * Written by the Python Telethon bot running on the VPS.
     *
     * Each item in the list is a JSON string:
     * {
     *   "raw_message": "EURUSD CALL 5M",
     *   "telegram_message_id": 12345,
     *   "telegram_channel": "@lorenzovip",
     *   "received_at": "2024-01-15T10:30:00Z"
     * }
     *
     * @param  int                   $userId
     * @param  array<string, mixed>  $options
     * @return Collection<int, SignalDTO>
     */
    public function fetchSignals(int $userId, array $options = []): Collection
    {
        $key    = sprintf(self::SIGNAL_FEED_KEY, $userId);
        $limit  = (int) ($options['limit'] ?? self::MAX_SIGNALS_PER_FETCH);
        $signals = collect();

        for ($i = 0; $i < $limit; $i++) {
            // RPOP: non-blocking pop from the right of the list
            // Python uses LPUSH so oldest signals are at the right end
            $raw = $this->redis->connection()->rpop($key);

            if ($raw === null) {
                // List is empty — no more signals
                break;
            }

            try {
                $payload = json_decode($raw, associative: true, flags: JSON_THROW_ON_ERROR);
                $context = [
                    'telegram_message_id' => $payload['telegram_message_id'] ?? null,
                    'telegram_channel'    => $payload['telegram_channel']    ?? null,
                    'received_at'         => $payload['received_at']         ?? null,
                ];

                $signal = $this->parseSignal($payload['raw_message'] ?? $raw, $userId, $context);

                if ($signal === null) {
                    logger()->info('LorenzoStrategy: Could not parse signal, skipping.', [
                        'raw'     => $raw,
                        'user_id' => $userId,
                    ]);
                    continue;
                }

                $strength = $this->validateSignal($signal);

                if ($strength === null) {
                    logger()->info('LorenzoStrategy: Signal failed validation, discarding.', [
                        'signal_id' => $signal->signalId,
                        'user_id'   => $userId,
                    ]);
                    continue;
                }

                $signals->push($signal);

            } catch (\Throwable $e) {
                logger()->error('LorenzoStrategy: Error processing signal from Redis.', [
                    'error'   => $e->getMessage(),
                    'raw'     => $raw,
                    'user_id' => $userId,
                ]);
            }
        }

        return $signals;
    }

    /**
     * Parse Lorenzo's Telegram message format into a SignalDTO.
     *
     * Supported formats:
     * - "EURUSD CALL 5M"
     * - "GBP/USD PUT 1M"
     * - "USDJPY - BUY - 2 minutes"
     * - "EUR/JPY SELL 5 min"
     *
     * @param  mixed                 $rawData  Raw message string from Telegram.
     * @param  int                   $userId
     * @param  array<string, mixed>  $context  Telegram metadata.
     * @return SignalDTO|null
     */
    public function parseSignal(mixed $rawData, int $userId, array $context = []): ?SignalDTO
    {
        if (!is_string($rawData) || empty(trim($rawData))) {
            return null;
        }

        $message = strtoupper(trim($rawData));

        // ── Parse Asset ───────────────────────────────────────────────────────
        $asset = $this->extractAsset($message);
        if ($asset === null) {
            return null;
        }

        // ── Parse Direction ───────────────────────────────────────────────────
        $direction = $this->extractDirection($message);
        if ($direction === null) {
            return null;
        }

        // ── Parse Duration ────────────────────────────────────────────────────
        $duration = $this->extractDuration(strtolower($rawData));
        if ($duration === null) {
            return null;
        }

        // ── Build DTO ─────────────────────────────────────────────────────────
        try {
            return SignalDTO::fromStrategyParse([
                'strategy_id'          => $this->getId(),
                'strategy_name'        => $this->getName(),
                'asset'                => $asset,
                'direction'            => $direction,
                'duration_seconds'     => $duration,
                'source'               => SignalSource::TELEGRAM,
                'strength'             => SignalStrength::STRONG->value,
                'confidence_score'     => SignalStrength::STRONG->confidenceScore(),
                'raw_message'          => $rawData,
                'telegram_message_id'  => $context['telegram_message_id'] ?? null,
                'telegram_channel'     => $context['telegram_channel']    ?? null,
                'user_id'              => $userId,
                'broker_id'            => null, // User's default broker — resolved at dispatch time
                'is_simulated'         => false,
                'metadata'             => [
                    'parser'      => 'LorenzoStrategy::parseSignal',
                    'received_at' => $context['received_at'] ?? now()->toISOString(),
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            logger()->warning('LorenzoStrategy: DTO construction failed.', [
                'error'   => $e->getMessage(),
                'raw'     => $rawData,
                'user_id' => $userId,
            ]);

            return null;
        }
    }

    /**
     * Validate a parsed signal against Lorenzo strategy rules.
     *
     * Rules:
     * - Asset must be in supported list.
     * - Duration must be 60, 120, or 300 seconds.
     * - Signal must not be expired.
     * - Signal must not be from the future (clock skew protection).
     *
     * @param  SignalDTO  $signal
     * @return SignalStrength|null  Null = reject signal entirely.
     */
    public function validateSignal(SignalDTO $signal): ?SignalStrength
    {
        // Rule 1: Asset must be supported
        if (!in_array($signal->asset, $this->getSupportedAssets(), strict: true)) {
            return null;
        }

        // Rule 2: Duration must be valid
        if (!in_array($signal->durationSeconds, $this->getSupportedDurations(), strict: true)) {
            return null;
        }

        // Rule 3: Signal must not already be expired
        if ($signal->isExpired()) {
            return null;
        }

        // Rule 4: Clock skew protection — issued_at must not be > 60s in the future
        if ($signal->issuedAt->isAfter(now()->addSeconds(60))) {
            return null;
        }

        // Rule 5: Determine strength based on duration preference
        // Lorenzo's best signals are 5-minute — highest confidence
        return match ($signal->durationSeconds) {
            300  => SignalStrength::STRONG,
            120  => SignalStrength::MEDIUM,
            60   => SignalStrength::MEDIUM,
            default => SignalStrength::WEAK,
        };
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, mixed>
     */
    public function getConfiguration(): array
    {
        return [
            'schema' => [
                'telegram_channel' => [
                    'type'        => 'string',
                    'required'    => true,
                    'label'       => 'Telegram Channel ID or Username',
                    'placeholder' => '@lorenzovip or -1001234567890',
                    'help'        => 'The Telegram channel where Lorenzo posts signals.',
                ],
                'min_confidence' => [
                    'type'    => 'float',
                    'required'=> false,
                    'label'   => 'Minimum Confidence Score',
                    'default' => 0.65,
                    'min'     => 0.0,
                    'max'     => 1.0,
                    'help'    => 'Signals below this confidence score will be discarded.',
                ],
                'allowed_assets' => [
                    'type'    => 'multiselect',
                    'required'=> false,
                    'label'   => 'Allowed Assets',
                    'options' => $this->getSupportedAssets(),
                    'default' => $this->getSupportedAssets(),
                ],
            ],
            'values' => [
                'telegram_channel' => config('strategies.lorenzo.channel', null),
                'min_confidence'   => config('strategies.lorenzo.min_confidence', 0.65),
                'allowed_assets'   => config('strategies.lorenzo.allowed_assets', $this->getSupportedAssets()),
            ],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function getSupportedAssets(): array
    {
        return ['EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'EURJPY', 'GBPJPY'];
    }

    /**
     * {@inheritDoc}
     */
    public function getSupportedDurations(): array
    {
        return [60, 120, 300];
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return [
            'id'                     => $this->getId(),
            'name'                   => $this->getName(),
            'description'            => $this->getDescription(),
            'author'                 => $this->getAuthor(),
            'source_type'            => 'telegram',
            'badge'                  => 'Telegram VIP',
            'badge_class'            => 'bg-blue-500/20 text-blue-400 ring-blue-500/30',
            'is_active'              => $this->isActive(),
            'requires_configuration' => $this->requiresConfiguration(),
            'supported_assets'       => $this->getSupportedAssets(),
            'supported_durations'    => $this->getSupportedDurations(),
            'win_rate_estimate'      => '72–80%',
            'signal_frequency'       => '5–15 signals/day',
        ];
    }

    /**
     * {@inheritDoc}
     * Lorenzo strategy is active as long as the Python Telethon service is running.
     * Phase 6 will add a real health check via Redis bot_status:{user_id}.
     */
    public function isActive(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     * Requires a Telegram channel ID to be configured by the user.
     */
    public function requiresConfiguration(): bool
    {
        return true;
    }

    // -------------------------------------------------------------------------
    // Private Parsing Helpers
    // -------------------------------------------------------------------------

    /**
     * Extract and normalize an asset symbol from a Telegram message.
     */
    private function extractAsset(string $message): ?string
    {
        foreach (self::ASSET_MAP as $pattern => $normalized) {
            if (str_contains($message, $pattern)) {
                return $normalized;
            }
        }

        return null;
    }

    /**
     * Extract the trade direction from a Telegram message.
     * Supports CALL/PUT (binary options) and BUY/SELL.
     */
    private function extractDirection(string $message): ?TradeDirection
    {
        if (str_contains($message, 'CALL') || str_contains($message, 'BUY')) {
            return TradeDirection::BUY;
        }

        if (str_contains($message, 'PUT') || str_contains($message, 'SELL')) {
            return TradeDirection::SELL;
        }

        return null;
    }

    /**
     * Extract the trade duration in seconds from a Telegram message.
     * Message is lowercased before being passed in.
     */
    private function extractDuration(string $message): ?int
    {
        foreach (self::DURATION_MAP as $pattern => $seconds) {
            if (str_contains($message, $pattern)) {
                return $seconds;
            }
        }

        // Fallback: look for a bare number followed by 'm'
        if (preg_match('/(\d+)\s*m(?:in)?(?:ute)?/i', $message, $matches)) {
            $minutes = (int) $matches[1];
            $seconds = $minutes * 60;

            if (in_array($seconds, $this->getSupportedDurations(), strict: true)) {
                return $seconds;
            }
        }

        return null;
    }
}
