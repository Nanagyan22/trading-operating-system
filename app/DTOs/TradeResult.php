<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TradeDirection;
use App\Enums\TradeStatus;
use Carbon\CarbonImmutable;

/**
 * TradeResult — Standardized Data Transfer Object for all broker trade responses.
 *
 * CRITICAL: Every broker implementation MUST return this DTO from executeTrade()
 * and getTradeResult(). This ensures the rest of the system (Strategy Engine,
 * Replay System, Dashboard) is completely broker-agnostic.
 *
 * This class is intentionally immutable. Use the static factory methods
 * or the constructor. Modifications return new instances.
 *
 * @package App\DTOs
 */
final readonly class TradeResult
{
    /**
     * @param  string         $tradeId          Broker-side unique trade identifier.
     * @param  string         $brokerIdentifier  Which broker executed this trade (e.g., 'pocket_option').
     * @param  string         $asset             Asset symbol (e.g., 'EURUSD').
     * @param  TradeDirection $direction         Buy or Sell.
     * @param  float          $stakeAmount       Amount invested in this trade.
     * @param  float          $payoutPercentage  Broker's payout % at time of execution (e.g., 85.0).
     * @param  float          $potentialProfit   Calculated potential profit if trade wins.
     * @param  float|null     $actualProfit      Realized profit/loss after trade closes (null if open).
     * @param  TradeStatus    $status            Current lifecycle status.
     * @param  float|null     $entryPrice        Asset price at trade entry.
     * @param  float|null     $exitPrice         Asset price at trade close (null if open).
     * @param  int            $durationSeconds   Trade duration in seconds.
     * @param  CarbonImmutable $openedAt         Timestamp when trade was opened.
     * @param  CarbonImmutable|null $closedAt    Timestamp when trade closed (null if still open).
     * @param  string|null    $errorMessage      Human-readable error if status is ERROR.
     * @param  string|null    $errorCode         Machine-readable error code for programmatic handling.
     * @param  array<string, mixed> $metadata    Broker-specific additional data (flexible).
     * @param  bool           $isSimulated       True if this trade was executed by the Simulator broker.
     */
    public function __construct(
        public readonly string          $tradeId,
        public readonly string          $brokerIdentifier,
        public readonly string          $asset,
        public readonly TradeDirection  $direction,
        public readonly float           $stakeAmount,
        public readonly float           $payoutPercentage,
        public readonly float           $potentialProfit,
        public readonly float|null      $actualProfit,
        public readonly TradeStatus     $status,
        public readonly float|null      $entryPrice,
        public readonly float|null      $exitPrice,
        public readonly int             $durationSeconds,
        public readonly CarbonImmutable $openedAt,
        public readonly CarbonImmutable|null $closedAt,
        public readonly string|null     $errorMessage,
        public readonly string|null     $errorCode,
        public readonly array           $metadata,
        public readonly bool            $isSimulated,
    ) {}

    // -------------------------------------------------------------------------
    // Static Factory Methods
    // -------------------------------------------------------------------------

    /**
     * Build a TradeResult representing a successfully submitted (but not yet closed) trade.
     *
     * @param  array<string, mixed> $data
     */
    public static function fromSuccessfulSubmission(array $data): self
    {
        return new self(
            tradeId:           $data['trade_id'],
            brokerIdentifier:  $data['broker_identifier'],
            asset:             $data['asset'],
            direction:         $data['direction'] instanceof TradeDirection
                                   ? $data['direction']
                                   : TradeDirection::from($data['direction']),
            stakeAmount:       (float) $data['stake_amount'],
            payoutPercentage:  (float) ($data['payout_percentage'] ?? 0.0),
            potentialProfit:   (float) ($data['potential_profit'] ?? 0.0),
            actualProfit:      null,
            status:            TradeStatus::OPEN,
            entryPrice:        isset($data['entry_price']) ? (float) $data['entry_price'] : null,
            exitPrice:         null,
            durationSeconds:   (int) $data['duration_seconds'],
            openedAt:          isset($data['opened_at'])
                                   ? CarbonImmutable::parse($data['opened_at'])
                                   : CarbonImmutable::now(),
            closedAt:          null,
            errorMessage:      null,
            errorCode:         null,
            metadata:          $data['metadata'] ?? [],
            isSimulated:       (bool) ($data['is_simulated'] ?? false),
        );
    }

    /**
     * Build a TradeResult representing a closed/settled trade with known P&L.
     *
     * @param  array<string, mixed> $data
     */
    public static function fromClosedTrade(array $data): self
    {
        $profit = (float) ($data['actual_profit'] ?? 0.0);
        $status = match(true) {
            $profit > 0  => TradeStatus::WIN,
            $profit < 0  => TradeStatus::LOSS,
            default      => TradeStatus::DRAW,
        };

        if (isset($data['status'])) {
            $status = $data['status'] instanceof TradeStatus
                ? $data['status']
                : TradeStatus::from($data['status']);
        }

        return new self(
            tradeId:           $data['trade_id'],
            brokerIdentifier:  $data['broker_identifier'],
            asset:             $data['asset'],
            direction:         $data['direction'] instanceof TradeDirection
                                   ? $data['direction']
                                   : TradeDirection::from($data['direction']),
            stakeAmount:       (float) $data['stake_amount'],
            payoutPercentage:  (float) ($data['payout_percentage'] ?? 0.0),
            potentialProfit:   (float) ($data['potential_profit'] ?? 0.0),
            actualProfit:      $profit,
            status:            $status,
            entryPrice:        isset($data['entry_price']) ? (float) $data['entry_price'] : null,
            exitPrice:         isset($data['exit_price']) ? (float) $data['exit_price'] : null,
            durationSeconds:   (int) $data['duration_seconds'],
            openedAt:          isset($data['opened_at'])
                                   ? CarbonImmutable::parse($data['opened_at'])
                                   : CarbonImmutable::now(),
            closedAt:          isset($data['closed_at'])
                                   ? CarbonImmutable::parse($data['closed_at'])
                                   : CarbonImmutable::now(),
            errorMessage:      null,
            errorCode:         null,
            metadata:          $data['metadata'] ?? [],
            isSimulated:       (bool) ($data['is_simulated'] ?? false),
        );
    }

    /**
     * Build a TradeResult representing a failed trade execution.
     */
    public static function fromError(
        string $brokerIdentifier,
        string $errorMessage,
        string $errorCode = 'UNKNOWN_ERROR',
        array  $metadata  = []
    ): self {
        return new self(
            tradeId:           'error_' . uniqid(more_entropy: true),
            brokerIdentifier:  $brokerIdentifier,
            asset:             '',
            direction:         TradeDirection::BUY,
            stakeAmount:       0.0,
            payoutPercentage:  0.0,
            potentialProfit:   0.0,
            actualProfit:      null,
            status:            TradeStatus::ERROR,
            entryPrice:        null,
            exitPrice:         null,
            durationSeconds:   0,
            openedAt:          CarbonImmutable::now(),
            closedAt:          CarbonImmutable::now(),
            errorMessage:      $errorMessage,
            errorCode:         $errorCode,
            metadata:          $metadata,
            isSimulated:       false,
        );
    }

    // -------------------------------------------------------------------------
    // Computed Property Methods
    // -------------------------------------------------------------------------

    /**
     * Net P&L considering the original stake.
     * WIN: returns profit minus stake (net gain).
     * LOSS: returns negative stake amount.
     */
    public function netProfitLoss(): float
    {
        if ($this->actualProfit === null) {
            return 0.0;
        }

        return $this->actualProfit;
    }

    /**
     * Return the return-on-investment percentage for this trade.
     */
    public function roiPercentage(): float
    {
        if ($this->stakeAmount === 0.0 || $this->actualProfit === null) {
            return 0.0;
        }

        return round(($this->actualProfit / $this->stakeAmount) * 100, 2);
    }

    /**
     * Whether this trade resulted in a financial gain.
     */
    public function isWin(): bool
    {
        return $this->status === TradeStatus::WIN;
    }

    /**
     * Whether this trade resulted in a financial loss.
     */
    public function isLoss(): bool
    {
        return $this->status === TradeStatus::LOSS;
    }

    /**
     * Whether this trade is still live/open.
     */
    public function isOpen(): bool
    {
        return in_array($this->status, [TradeStatus::OPEN, TradeStatus::PENDING], strict: true);
    }

    /**
     * Whether this trade encountered an error.
     */
    public function hasError(): bool
    {
        return $this->status === TradeStatus::ERROR;
    }

    /**
     * Serialize to array — useful for JSON responses, logging, and DB persistence.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'trade_id'           => $this->tradeId,
            'broker_identifier'  => $this->brokerIdentifier,
            'asset'              => $this->asset,
            'direction'          => $this->direction->value,
            'stake_amount'       => $this->stakeAmount,
            'payout_percentage'  => $this->payoutPercentage,
            'potential_profit'   => $this->potentialProfit,
            'actual_profit'      => $this->actualProfit,
            'net_profit_loss'    => $this->netProfitLoss(),
            'roi_percentage'     => $this->roiPercentage(),
            'status'             => $this->status->value,
            'entry_price'        => $this->entryPrice,
            'exit_price'         => $this->exitPrice,
            'duration_seconds'   => $this->durationSeconds,
            'opened_at'          => $this->openedAt->toISOString(),
            'closed_at'          => $this->closedAt?->toISOString(),
            'error_message'      => $this->errorMessage,
            'error_code'         => $this->errorCode,
            'metadata'           => $this->metadata,
            'is_simulated'       => $this->isSimulated,
            'is_win'             => $this->isWin(),
            'is_loss'            => $this->isLoss(),
            'is_open'            => $this->isOpen(),
        ];
    }

    /**
     * Serialize to JSON string.
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR);
    }
}
