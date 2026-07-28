<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Broker Registry
    |--------------------------------------------------------------------------
    |
    | This is the single source of truth for all registered broker integrations.
    | Adding a new broker = add one entry here. Zero core code changes.
    |
    | 'map' keys are used as identifiers throughout the system.
    | Values are the fully-qualified class name implementing BrokerInterface.
    |
    */

    'default' => env('DEFAULT_BROKER', 'simulator'),

    'map' => [
        'pocket_option' => \App\Services\Brokers\Implementations\PocketOptionBroker::class,
        'quotex'        => \App\Services\Brokers\Implementations\QuotexBroker::class,
        'simulator'     => \App\Services\Brokers\Implementations\SimulatorBroker::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Integration Metadata (UI & System Configuration)
    |--------------------------------------------------------------------------
    |
    | Static metadata for each broker — displayed in the UI and used by
    | the BrokerManager without needing to instantiate the broker class.
    |
    */

    'integrations' => [

        'pocket_option' => [
            'display_name'         => 'Pocket Option',
            'description'          => 'Automated binary options trading via the official Pocket Option API. Supports real-money and demo account modes with full Martingale strategy support.',
            'type'                 => 'api',
            'is_simulated'         => false,
            'is_live'              => true,
            'requires_credentials' => true,
            'logo_path'            => 'images/brokers/pocket-option.svg',
            'docs_url'             => 'https://pocketoption.com',
            'status_label'         => 'Available',
            'badge'                => 'API',
            'min_deposit'          => 50.00,
            'supported_assets'     => ['EURUSD', 'GBPUSD', 'USDJPY', 'BTCUSDT', 'ETHUSD'],
            'capabilities' => [
                'martingale'      => true,
                'demo_account'    => true,
                'websocket'       => true,
                'historical_data' => true,
                'auto_reconnect'  => true,
            ],
        ],

        'quotex' => [
            'display_name'         => 'Quotex',
            'description'          => 'Playwright-powered automated trading on Quotex. Uses headless browser automation to interact with the platform. Supports demo and live account modes.',
            'type'                 => 'automated',
            'is_simulated'         => false,
            'is_live'              => true,
            'requires_credentials' => true,
            'logo_path'            => 'images/brokers/quotex.svg',
            'docs_url'             => 'https://quotex.io',
            'status_label'         => 'Available',
            'badge'                => 'Automated',
            'min_deposit'          => 10.00,
            'supported_assets'     => ['EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'BTCUSDT'],
            'capabilities' => [
                'martingale'      => true,
                'demo_account'    => true,
                'websocket'       => false,
                'historical_data' => false,
                'auto_reconnect'  => true,
            ],
        ],

        'simulator' => [
            'display_name'         => 'Trading Simulator',
            'description'          => 'A full-featured paper trading simulator. Runs the complete signal → strategy → execution pipeline using historical data. No real money — perfect for strategy validation and backtesting.',
            'type'                 => 'simulator',
            'is_simulated'         => true,
            'is_live'              => false,
            'requires_credentials' => false,
            'logo_path'            => 'images/brokers/simulator.svg',
            'docs_url'             => null,
            'status_label'         => 'Always Available',
            'badge'                => 'Simulator',
            'min_deposit'          => null,
            'supported_assets'     => ['EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'BTCUSDT', 'ETHUSD'],
            'capabilities' => [
                'martingale'      => true,
                'demo_account'    => true,
                'websocket'       => false,
                'historical_data' => true,
                'auto_reconnect'  => false,
            ],
        ],

    ],

];
