<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Strategies\SignalDispatchService;
use App\Services\Strategies\StrategyManager;
use Illuminate\Support\ServiceProvider;

/**
 * StrategyServiceProvider — Registers the StrategyManager and SignalDispatchService.
 */
final class StrategyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // StrategyManager — singleton, reads map from config/strategies.php
        $this->app->singleton(StrategyManager::class, function ($app): StrategyManager {
            return new StrategyManager(
                container:   $app,
                strategyMap: config('strategies.map', []),
            );
        });

        // SignalDispatchService — singleton, pure Redis publisher
        $this->app->singleton(SignalDispatchService::class, function ($app): SignalDispatchService {
            return new SignalDispatchService(
                redis: $app->make(\Illuminate\Contracts\Redis\Factory::class),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/strategies.php' => config_path('strategies.php'),
        ], 'strategy-config');
    }
}
