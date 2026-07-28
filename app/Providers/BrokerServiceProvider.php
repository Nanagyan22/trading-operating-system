<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Brokers\BrokerManager;
use Illuminate\Support\ServiceProvider;

/**
 * BrokerServiceProvider — Registers the BrokerManager as a singleton.
 *
 * Reads broker map from config/brokers.php.
 * Bind BrokerManager once per request lifecycle.
 */
final class BrokerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BrokerManager::class, function ($app): BrokerManager {
            return new BrokerManager(
                container: $app,
                brokerMap: config('brokers.map', []),
            );
        });
    }

    public function boot(): void
    {
        // Publish config file if needed
        $this->publishes([
            __DIR__ . '/../../config/brokers.php' => config_path('brokers.php'),
        ], 'broker-config');
    }
}
