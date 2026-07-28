<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\SignalSource;
use App\Enums\SignalStrength;
use App\Enums\TradeDirection;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * SignalDTO — Immutable Data Transfer Object representing a parsed trading signal.
 *
 * CRITICAL ARCHITECTURE NOTE:
 * This DTO is the payload that Laravel publishes to the Redis Pub/Sub channel
 * 'trading.commands'. The Python Playwright service subscribes to this channel
 * and uses the data here to physically execute the trade on the broker's website.
 *
 * The DTO must be fully serializable to JSON. All properties are readonly.
 * Never add methods that perform I/O — this is a pure data container.
 *
 * Flow: StrategyInterface::fetchSignals() → SignalDTO → Redis → Python → Playwright → Broker
 *
 * @package App\DTOs
 */
final readonly class SignalDTO
{
    /**
     * @param  string          $signalId         Unique identifier for this signal (UUID).
     * @param  string          $strategyId       Identifier of the strategy that produced this signal.
     * @param  string          $strategyName     Human-readable strategy name for logging.
     * @param  string          $asset            Tradeable asset symbol (e.g., 'EURUSD', 'BTCUSDT').
     * @param  TradeDirection  $direction        BUY or SELL — strongly typed, no raw strings.
     * @param  int             $durationSeconds  Trade expiry duration in seconds.
     * @param  SignalSource    $source           Where this signal originated from.
     * @param  SignalStrength  $strength         Confidence level determined by validateSignal().
     * @param  float           $confidenceScore  Numeric confidence (0.0–1.0) for AI Engine.
     * @param  string|null     $rawMessage       The original unparsed message (for audit/replay).
     * @param  int|null        $telegramMessageId Telegram message ID if source is TELEGRAM.
     * @param  string|null     $telegramChannel  Telegram channel username/ID if source is TELEGRAM.
     * @param  float|null      $suggestedStake   Optional stake suggestion from the strategy.
     * @param  float|null      $entryPrice       Suggested entry price (if strategy provides it).
     * @param  array<string, mixed> $metadata    Strategy-specific extra data (flexible).
     * @param  CarbonImmutable $issuedAt         When the signal was first detected/parsed.
     * @param  CarbonImmutable $expiresAt        After this time, the signal should be discarded.
     * @param  bool            $isSimulated      True if produced by the Simulator strategy.
     * @param  int             $userId           The user this signal belongs to (data isolation).
     * @param  string|null     $brokerId         Target broker identifier (e.g., 'pocket_option').
     */
    public function __construct(
        public readonly string          $signalId,
        public readonly string          $strategyId,
        public readonly string          $strategyName,
        public readonly string          $asset,
        public readonly TradeDirection  $direction,
        public readonly int             $durationSeconds,
        public readonly SignalSource    $source,
        public readonly SignalStrength  $strength,
        public readonly float           $confidenceScore,
        public readonly string|null     $rawMessage,
        public readonly int|null        $telegramMessageId,
        public readonly string|null     $telegramChannel,
        public readonly float|null      $suggestedStake,
        public readonly float|null      $entryPrice,
        public readonly array           $metadata,
        public readonly CarbonImmutable $issuedAt,
        public readonly CarbonImmutable $expiresAt,
        public readonly bool            $isSimulated,
        public readonly int             $userId,
        public readonly string|null     $brokerId,
    ) {
        $this->validate();
    }

    // -------------------------------------------------------------------------
    // Static Factory Methods
    // -------------------------------------------------------------------------

    /**
     * Primary factory: build a SignalDTO from a parsed strategy result.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromStrategyParse(array $data): self
    {
        return new self(
            signalId:          $data['signal_id']      ?? self::generateId(),
            strategyId:        $data['strategy_id'],
            strategyName:      $data['strategy_name'],
            asset:             strtoupper(trim($data['asset'])),
            direction:         $data['direction'] instanceof TradeDirection
                                   ? $data['direction']
                                   : TradeDirection::from(strtolower($data['direction'])),
            durationSeconds:   (int) $data['duration_seconds'],
            source:            $data['source'] instanceof SignalSource
                                   ? $data['source']
                                   : SignalSource::from($data['source']),
            strength:          $data['strength'] instanceof SignalStrength
                                   ? $data['strength']
                                   : SignalStrength::from($data['strength']),
            confidenceScore:   (float) ($data['confidence_score']
                                   ?? ($data['strength'] instanceof SignalStrength
                                          ? $data['strength']->confidenceScore()
                                          : SignalStrength::from($data['strength'])->confidenceScore())),
            rawMessage:        $data['raw_message']        ?? null,
            telegramMessageId: $data['telegram_message_id'] ?? null,
            telegramChannel:   $data['telegram_channel']   ?? null,
            suggestedStake:    isset($data['suggested_stake']) ? (float) $data['suggested_stake'] : null,
            entryPrice:        isset($data['entry_price'])     ? (float) $data['entry_price']     : null,
            metadata:          $data['metadata']              ?? [],
            issuedAt:          isset($data['issued_at'])
                                   ? CarbonImmutable::parse($data['issued_at'])
                                   : CarbonImmutable::now(),
            expiresAt:         isset($data['expires_at'])
                                   ? CarbonImmutable::parse($data['expires_at'])
                                   : CarbonImmutable::now()->addSeconds(
                                         (int) ($data['duration_seconds'] ?? 300)
                                     ),
            isSimulated:       (bool) ($data['is_simulated'] ?? false),
            userId:            (int)  $data['user_id'],
            brokerId:          $data['broker_id'] ?? null,
        );
    }

    /**
     * Rebuild a SignalDTO from a JSON string (e.g., received from Redis or stored in DB).
     *
     * @throws \JsonException
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        return self::fromStrategyParse($data);
    }

    /**
     * Rebuild a SignalDTO from an array (e.g., retrieved from Redis hash or DB row).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return self::fromStrategyParse($data);
    }

    // -------------------------------------------------------------------------
    // Computed / Query Methods
    // -------------------------------------------------------------------------

    /**
     * Whether this signal is still within its valid execution window.
     */
    public function isValid(): bool
    {
        return CarbonImmutable::now()->isBefore($this->expiresAt);
    }

    /**
     * Whether this signal has expired and should be discarded.
     */
    public function isExpired(): bool
    {
        return !$this->isValid();
    }

    /**
     * Seconds remaining until this signal expires.
     */
    public function secondsUntilExpiry(): int
    {
        return max(0, (int) CarbonImmutable::now()->diffInSeconds($this->expiresAt, absolute: false));
    }

    /**
     * Whether this is a Telegram-sourced signal.
     */
    public function isFromTelegram(): bool
    {
        return $this->source === SignalSource::TELEGRAM;
    }

    /**
     * Whether this signal is high-confidence (for risk management).
     */
    public function isHighConfidence(): bool
    {
        return $this->confidenceScore >= 0.80;
    }

    // -------------------------------------------------------------------------
    // Serialization — CRITICAL for Redis Pub/Sub
    // -------------------------------------------------------------------------

    /**
     * Serialize to array for Redis publication, DB persistence, and logging.
     *
     * The Python Playwright service deserializes this exact structure.
     * Do NOT change key names without updating the Python consumer.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'signal_id'          => $this->signalId,
            'strategy_id'        => $this->strategyId,
            'strategy_name'      => $this->strategyName,
            'asset'              => $this->asset,
            'direction'          => $this->direction->value,
            'duration_seconds'   => $this->durationSeconds,
            'source'             => $this->source->value,
            'strength'           => $this->strength->value,
            'confidence_score'   => $this->confidenceScore,
            'raw_message'        => $this->rawMessage,
            'telegram_message_id'=> $this->telegramMessageId,
            'telegram_channel'   => $this->telegramChannel,
            'suggested_stake'    => $this->suggestedStake,
            'entry_price'        => $this->entryPrice,
            'metadata'           => $this->metadata,
            'issued_at'          => $this->issuedAt->toISOString(),
            'expires_at'         => $this->expiresAt->toISOString(),
            'is_simulated'       => $this->isSimulated,
            'user_id'            => $this->userId,
            'broker_id'          => $this->brokerId,
            'is_expired'         => $this->isExpired(),
            'is_high_confidence' => $this->isHighConfidence(),
        ];
    }

    /**
     * Serialize to JSON — this is what gets published to Redis 'trading.commands'.
     *
     * @throws \JsonException
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Produce a compact Redis command payload.
     * Strips audit fields not needed by the Python executor.
     *
     * @return array<string, mixed>
     */
    public function toRedisPayload(): array
    {
        return [
            'command'          => 'EXECUTE_TRADE',
            'signal_id'        => $this->signalId,
            'user_id'          => $this->userId,
            'broker_id'        => $this->brokerId ?? 'default',
            'asset'            => $this->asset,
            'direction'        => $this->direction->value,
            'duration_seconds' => $this->durationSeconds,
            'suggested_stake'  => $this->suggestedStake,
            'confidence_score' => $this->confidenceScore,
            'strategy_id'      => $this->strategyId,
            'issued_at'        => $this->issuedAt->toISOString(),
            'expires_at'       => $this->expiresAt->toISOString(),
            'is_simulated'     => $this->isSimulated,
            'metadata'         => $this->metadata,
        ];
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    /**
     * Internal validation — called in the constructor.
     * Keeps invalid DTOs from ever being constructed.
     */
    private function validate(): void
    {
        if (empty($this->asset)) {
            throw new InvalidArgumentException('SignalDTO: asset cannot be empty.');
        }

        if ($this->durationSeconds <= 0) {
            throw new InvalidArgumentException(
                "SignalDTO: durationSeconds must be positive, got [{$this->durationSeconds}]."
            );
        }

        if ($this->confidenceScore < 0.0 || $this->confidenceScore > 1.0) {
            throw new InvalidArgumentException(
                "SignalDTO: confidenceScore must be between 0.0 and 1.0, got [{$this->confidenceScore}]."
            );
        }

        if ($this->userId <= 0) {
            throw new InvalidArgumentException(
                "SignalDTO: userId must be a positive integer, got [{$this->userId}]."
            );
        }

        if ($this->expiresAt->isBefore($this->issuedAt)) {
            throw new InvalidArgumentException(
                'SignalDTO: expiresAt cannot be before issuedAt.'
            );
        }
    }

    /**
     * Generate a UUID v4 for signal identification.
     */
    private static function generateId(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
