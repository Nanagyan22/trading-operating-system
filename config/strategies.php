<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Strategy Registry
    |--------------------------------------------------------------------------
    |
    | Map of strategy identifier => implementing class.
    | To add a new signal source: implement StrategyInterface, add one entry here.
    | Zero core code changes required.
    |
    */

    'map' => [
        'lorenzo_vip' => \App\Services\Strategies\LorenzoStrategy::class,
        'simulator'   => \App\Services\Strategies\SimulatorStrategy::class,
        'manual'      => \App\Services\Strategies\ManualStrategy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Strategy Metadata (UI & System Configuration)
    |--------------------------------------------------------------------------
    */

    'integrations' => [

        'lorenzo_vip' => [
            'display_name'           => 'Lorenzo VIP Signals',
            'description'            => 'Premium Telegram VIP signal channel managed by Lorenzo. Signals are parsed in real-time by the Python Telethon service and queued for execution. Historically delivers 70–80%+ accuracy on major forex pairs.',
            'author'                 => 'Lorenzo',
            'source_type'            => 'telegram',
            'is_active'              => true,
            'requires_configuration' => true,
            'supported_assets'       => ['EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'EURJPY', 'GBPJPY'],
            'supported_durations'    => [60, 120, 300],
            'badge'                  => 'Telegram VIP',
            'badge_class'            => 'bg-blue-500/20 text-blue-400 ring-blue-500/30',
            'icon'                   => 'telegram',
            'win_rate_estimate'      => '72–80%',
            'signal_frequency'       => '5–15 signals/day',
            'docs_url'               => null,
        ],

        'simulator' => [
            'display_name'           => 'Strategy Simulator',
            'description'            => 'Generates synthetic signals from historical price data for strategy backtesting and paper trading. Runs the full pipeline without real money. Configure win rate and signal parameters freely.',
            'author'                 => 'System',
            'source_type'            => 'simulator',
            'is_active'              => true,
            'requires_configuration' => false,
            'supported_assets'       => ['EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'BTCUSDT', 'ETHUSD'],
            'supported_durations'    => [60, 120, 180, 300, 600],
            'badge'                  => 'Simulator',
            'badge_class'            => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
            'icon'                   => 'simulator',
            'win_rate_estimate'      => 'Configurable',
            'signal_frequency'       => 'Configurable',
            'docs_url'               => null,
        ],

        'manual' => [
            'display_name'           => 'Manual Signal Entry',
            'description'            => 'Manually enter and dispatch trading signals through the dashboard. Useful for following signal providers that are not yet automated, or for testing specific scenarios.',
            'author'                 => 'User',
            'source_type'            => 'manual',
            'is_active'              => true,
            'requires_configuration' => false,
            'supported_assets'       => ['EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'BTCUSDT', 'ETHUSD', 'EURJPY'],
            'supported_durations'    => [60, 120, 180, 300],
            'badge'                  => 'Manual',
            'badge_class'            => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            'icon'                   => 'manual',
            'win_rate_estimate'      => 'User-defined',
            'signal_frequency'       => 'On-demand',
            'docs_url'               => null,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global Strategy Settings
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'signal_expiry_seconds'  => 300,
        'min_confidence_score'   => 0.50,
        'max_signals_per_fetch'  => 50,
    ],

];
