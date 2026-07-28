<?php

declare(strict_types=1);

namespace App\Services\Brokers\Implementations;

use App\Contracts\BrokerInterface;
use App\DTOs\TradeResult;
use App\Enums\BrokerStatus;
use App\Enums\TradeDirection;
use App\Enums\TradeStatus;
use Carbon\CarbonImmutable;

/**
 * SimulatorBroker — Paper trading implementation.
 *
 * Runs the full pipeline without real money.
 * Uses configurable win-rate simulation for realistic testing.
 * Always available — requires no credentials.
 */
final class SimulatorBroker implements BrokerInterface
{
    private bool   $connected   = false;
    private float  $balance     = 10_000.00;
    private float  $equity      = 10_000.00;
    private BrokerStatus $status = BrokerStatus::DISCONNECTED;

    /** @var array<int, TradeResult> */
    private array $openTrades   = [];

    public function connect(array $credentials): bool
    {
        // Simulator never needs real credentials
        $this->connected = true;
        $this->status    = BrokerStatus::CONNECTED;

        // Allow custom starting balance via credentials array
        if (isset($credentials['starting_balance'])) {
            $this->balance = (float) $credentials['starting_balance'];
            $this->equity  = $this->balance;
        }

        return true;
    }

    public function disconnect(): bool
    {
        $this->connected   = false;
        $this->status      = BrokerStatus::DISCONNECTED;
        $this->openTrades  = [];
        return true;
    }

    public function isConnected(): bool
    {
        return $this->connected;
    }

    public function executeTrade(
        string         $asset,
        TradeDirection $direction,
        float          $amount,
        int            $duration,
        array          $options = []
    ): TradeResult {
        $winRate       = config('brokers.simulator.win_rate', 0.55);
        $payoutPct     = config('brokers.simulator.payout_percentage', 85.0);
        $potentialProfit = $amount * ($payoutPct / 100);
        $tradeId       = 'sim_' . uniqid(more_entropy: true);

        // Deduct stake immediately
        $this->balance -= $amount;
        $this->equity  -= $amount;

        $result = TradeResult::fromSuccessfulSubmission([
            'trade_id'          => $tradeId,
            'broker_identifier' => $this->getIdentifier(),
            'asset'             => $asset,
            'direction'         => $direction,
            'stake_amount'      => $amount,
            'payout_percentage' => $payoutPct,
            'potential_profit'  => $potentialProfit,
            'entry_price'       => $this->simulatePrice($asset),
            'duration_seconds'  => $duration,
            'opened_at'         => CarbonImmutable::now()->toISOString(),
            'is_simulated'      => true,
        ]);

        $this->openTrades[] = $result;

        return $result;
    }

    public function getBalance(): float
    {
        return round($this->balance, 2);
    }

    public function getEquity(): float
    {
        return round($this->equity, 2);
    }

    public function getTradeResult(string $tradeId): TradeResult
    {
        foreach ($this->openTrades as $trade) {
            if ($trade->tradeId === $tradeId) {
                return $this->settleSimulatedTrade($trade);
            }
        }

        throw new \App\Exceptions\TradeNotFoundException(
            "Simulated trade [{$tradeId}] not found."
        );
    }

    public function getOpenTrades(): array
    {
        return $this->openTrades;
    }

    public function getAvailableAssets(): array
    {
        return [
            'EURUSD' => ['name' => 'Euro / US Dollar',     'payout' => 85, 'min_amount' => 1.0],
            'GBPUSD' => ['name' => 'British Pound / USD',  'payout' => 82, 'min_amount' => 1.0],
            'USDJPY' => ['name' => 'US Dollar / Yen',      'payout' => 83, 'min_amount' => 1.0],
            'AUDUSD' => ['name' => 'Australian Dollar/USD','payout' => 80, 'min_amount' => 1.0],
            'BTCUSDT'=> ['name' => 'Bitcoin / USDT',       'payout' => 88, 'min_amount' => 1.0],
            'ETHUSD' => ['name' => 'Ethereum / USD',       'payout' => 87, 'min_amount' => 1.0],
        ];
    }

    public function getAssetPayout(string $asset, int $duration): float
    {
        return (float) ($this->getAvailableAssets()[$asset]['payout'] ?? 85.0);
    }

    public function getStatus(): BrokerStatus
    {
        return $this->status;
    }

    public function getIdentifier(): string
    {
        return 'simulator';
    }

    public function getDisplayName(): string
    {
        return 'Trading Simulator';
    }

    public function getCapabilities(): array
    {
        return [
            'martingale'      => true,
            'demo_account'    => true,
            'websocket'       => false,
            'historical_data' => true,
            'auto_reconnect'  => false,
        ];
    }

    public function ping(): int
    {
        // Simulator always responds instantly
        return 1;
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    private function settleSimulatedTrade(TradeResult $trade): TradeResult
    {
        $winRate = config('brokers.simulator.win_rate', 0.55);
        $isWin   = (mt_rand(1, 100) / 100) <= $winRate;

        $actualProfit = $isWin
            ? $trade->potentialProfit
            : -$trade->stakeAmount;

        // Update balance
        $this->balance += ($isWin ? $trade->stakeAmount + $trade->potentialProfit : 0);
        $this->equity   = $this->balance;

        return TradeResult::fromClosedTrade([
            'trade_id'          => $trade->tradeId,
            'broker_identifier' => $this->getIdentifier(),
            'asset'             => $trade->asset,
            'direction'         => $trade->direction,
            'stake_amount'      => $trade->stakeAmount,
            'payout_percentage' => $trade->payoutPercentage,
            'potential_profit'  => $trade->potentialProfit,
            'actual_profit'     => $actualProfit,
            'status'            => $isWin ? TradeStatus::WIN : TradeStatus::LOSS,
            'entry_price'       => $trade->entryPrice,
            'exit_price'        => $this->simulatePrice($trade->asset),
            'duration_seconds'  => $trade->durationSeconds,
            'opened_at'         => $trade->openedAt->toISOString(),
            'closed_at'         => CarbonImmutable::now()->toISOString(),
            'is_simulated'      => true,
        ]);
    }

    private function simulatePrice(string $asset): float
    {
        $basePrices = [
            'EURUSD' => 1.0850, 'GBPUSD' => 1.2650, 'USDJPY' => 149.50,
            'AUDUSD' => 0.6520, 'BTCUSDT'=> 43500.0, 'ETHUSD' => 2250.0,
        ];

        $base  = $basePrices[$asset] ?? 1.0;
        $noise = $base * (mt_rand(-100, 100) / 100_000);

        return round($base + $noise, 5);
    }
}
