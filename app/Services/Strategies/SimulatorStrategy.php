<?php

declare(strict_types=1);

namespace App\Services\Strategies;

use App\Contracts\StrategyInterface;
use App\DTOs\SignalDTO;
use App\Enums\SignalSource;
use App\Enums\SignalStrength;
use App\Enums\TradeDirection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * SimulatorStrategy — Generates synthetic signals for paper trading and backtesting.
 *
 * Produces signals from randomized historical-like data.
 * No external connections required. Always available.
 * Used by the Replay System (Phase 8).
 */
final class SimulatorStrategy implements StrategyInterface
{
    private const ASSETS    = ['EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'BTCUSDT', 'ETHUSD'];
    private const DURATIONS = [60, 120, 180, 300, 600];

    public function getId(): string          { return 'simulator'; }
    public function getName(): string        { return 'Strategy Simulator'; }
    public function getAuthor(): string      { return 'System'; }
    public function isActive(): bool         { return true; }
    public function requiresConfiguration(): bool { return false; }
    public function getSupportedAssets(): array    { return self::ASSETS; }
    public function getSupportedDurations(): array { return self::DURATIONS; }

    public function getDescription(): string
    {
        return 'Generates synthetic signals from configurable parameters for strategy backtesting and paper trading.';
    }

    public function fetchSignals(int $userId, array $options = []): Collection
    {
        $count  = min((int) ($options['count'] ?? 3), 10);
        $signals = collect();

        for ($i = 0; $i < $count; $i++) {
            $signal = $this->generateSyntheticSignal($userId);
            if ($signal !== null) {
                $signals->push($signal);
            }
        }

        return $signals;
    }

    public function parseSignal(mixed $rawData, int $userId, array $context = []): ?SignalDTO
    {
        // Simulator generates signals programmatically — no raw parsing needed
        return $this->generateSyntheticSignal($userId);
    }

    public function validateSignal(SignalDTO $signal): ?SignalStrength
    {
        if (!in_array($signal->asset, self::ASSETS, strict: true))         { return null; }
        if (!in_array($signal->durationSeconds, self::DURATIONS, strict: true)) { return null; }
        if ($signal->isExpired())                                           { return null; }

        return SignalStrength::MEDIUM;
    }

    public function getConfiguration(): array
    {
        return [
            'schema' => [
                'win_rate'   => ['type' => 'float', 'required' => false, 'label' => 'Win Rate',  'default' => 0.55, 'min' => 0.0, 'max' => 1.0],
                'signal_count' => ['type' => 'integer', 'required' => false, 'label' => 'Signals per Fetch', 'default' => 3],
            ],
            'values' => [
                'win_rate'     => config('strategies.simulator.win_rate', 0.55),
                'signal_count' => config('strategies.simulator.signal_count', 3),
            ],
        ];
    }

    public function getMetadata(): array
    {
        return [
            'id'                     => $this->getId(),
            'name'                   => $this->getName(),
            'description'            => $this->getDescription(),
            'author'                 => $this->getAuthor(),
            'source_type'            => 'simulator',
            'badge'                  => 'Simulator',
            'badge_class'            => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
            'is_active'              => $this->isActive(),
            'requires_configuration' => $this->requiresConfiguration(),
            'supported_assets'       => $this->getSupportedAssets(),
            'supported_durations'    => $this->getSupportedDurations(),
            'win_rate_estimate'      => 'Configurable',
            'signal_frequency'       => 'Configurable',
        ];
    }

    private function generateSyntheticSignal(int $userId): ?SignalDTO
    {
        try {
            $asset    = self::ASSETS[array_rand(self::ASSETS)];
            $duration = self::DURATIONS[array_rand(self::DURATIONS)];
            $direction= mt_rand(0, 1) === 1 ? TradeDirection::BUY : TradeDirection::SELL;

            return SignalDTO::fromStrategyParse([
                'strategy_id'    => $this->getId(),
                'strategy_name'  => $this->getName(),
                'asset'          => $asset,
                'direction'      => $direction,
                'duration_seconds' => $duration,
                'source'         => SignalSource::SIMULATOR,
                'strength'       => SignalStrength::MEDIUM->value,
                'confidence_score' => SignalStrength::MEDIUM->confidenceScore(),
                'user_id'        => $userId,
                'is_simulated'   => true,
                'metadata'       => ['generated_by' => 'SimulatorStrategy'],
            ]);
        } catch (\Throwable) {
            return null;
        }
    }
}
