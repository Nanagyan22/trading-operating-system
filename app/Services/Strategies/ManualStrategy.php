<?php

declare(strict_types=1);

namespace App\Services\Strategies;

use App\Contracts\StrategyInterface;
use App\DTOs\SignalDTO;
use App\Enums\SignalStrength;
use Illuminate\Support\Collection;

/**
 * ManualStrategy — User-submitted signals via the dashboard.
 *
 * Phase 5: Stub. Phase 6 wires this to a DB pending_signals table
 * where users submit signals via the Command Center UI.
 */
final class ManualStrategy implements StrategyInterface
{
    public function getId(): string              { return 'manual'; }
    public function getName(): string            { return 'Manual Signal Entry'; }
    public function getAuthor(): string          { return 'User'; }
    public function isActive(): bool             { return true; }
    public function requiresConfiguration(): bool{ return false; }
    public function getSupportedAssets(): array  { return ['EURUSD','GBPUSD','USDJPY','AUDUSD','BTCUSDT','ETHUSD','EURJPY']; }
    public function getSupportedDurations(): array{ return [60, 120, 180, 300]; }

    public function getDescription(): string
    {
        return 'Manually enter and dispatch trading signals through the dashboard.';
    }

    public function fetchSignals(int $userId, array $options = []): Collection
    {
        // Phase 6: SELECT * FROM pending_signals WHERE user_id = ? AND status = 'pending'
        return collect();
    }

    public function parseSignal(mixed $rawData, int $userId, array $context = []): ?SignalDTO
    {
        // Phase 6: Build DTO from dashboard form submission
        return null;
    }

    public function validateSignal(SignalDTO $signal): ?SignalStrength
    {
        if (!in_array($signal->asset, $this->getSupportedAssets(), strict: true)) { return null; }
        if (!in_array($signal->durationSeconds, $this->getSupportedDurations(), strict: true)) { return null; }
        return SignalStrength::MEDIUM;
    }

    public function getConfiguration(): array
    {
        return ['schema' => [], 'values' => []];
    }

    public function getMetadata(): array
    {
        return [
            'id' => $this->getId(), 'name' => $this->getName(),
            'description' => $this->getDescription(), 'author' => $this->getAuthor(),
            'source_type' => 'manual', 'badge' => 'Manual',
            'badge_class' => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            'is_active' => true, 'requires_configuration' => false,
            'supported_assets' => $this->getSupportedAssets(),
            'supported_durations' => $this->getSupportedDurations(),
            'win_rate_estimate' => 'User-defined', 'signal_frequency' => 'On-demand',
        ];
    }
}
