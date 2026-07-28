<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreStrategyRequest;
use App\Http\Requests\UpdateStrategyRequest;
use App\Models\Strategy;
use App\Models\TradingAccount;
use App\Models\TelegramSession;
use App\Models\TelegramChannel;
use App\Services\Strategies\StrategyManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class StrategyController extends Controller
{
    public function __construct(
        private readonly StrategyManager $strategyManager,
    ) {}

    public function index(Request $request): View
    {
        $strategies = $this->strategyManager->getAvailableStrategies();

        $liveStrategies = $strategies->filter(fn(array $s): bool => $s['source_type'] !== 'simulator');
        $simulatorStrategies = $strategies->filter(fn(array $s): bool => $s['source_type'] === 'simulator');

        return view('strategies.index', [
            'strategies'          => $strategies,
            'liveStrategies'      => $liveStrategies,
            'simulatorStrategies' => $simulatorStrategies,
            'totalCount'          => $strategies->count(),
            'activeCount'         => $strategies->where('is_active', true)->count(),
        ]);
    }

    public function show(Request $request, string $identifier): View
    {
        abort_unless(
            $this->strategyManager->has($identifier),
            404,
            "Strategy [{$identifier}] not found."
        );

        $strategies = $this->strategyManager->getAvailableStrategies();
        $strategy = $strategies->firstWhere('identifier', $identifier);

        $tradingAccounts = TradingAccount::where('user_id', auth()->id())
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        $userStrategy = Strategy::where('user_id', auth()->id())
            ->where('name', $identifier)
            ->first();

        $telegramChannel = TelegramChannel::where('user_id', auth()->id())
            ->where('strategy_identifier', $identifier)
            ->first();

        $recentSignals = collect();
        if ($telegramChannel) {
            try {
                $recentSignals = \Illuminate\Support\Facades\DB::table('raw_signals')
                    ->leftJoin('parsed_signals', 'raw_signals.id', '=', 'parsed_signals.raw_signal_id')
                    ->where('raw_signals.channel_id', $telegramChannel->id)
                    ->orderByDesc('raw_signals.received_at')
                    ->limit(5)
                    ->select(
                        'raw_signals.raw_text',
                        'raw_signals.received_at as created_at',
                        'raw_signals.was_parsed as is_valid',
                        'parsed_signals.asset',
                        'parsed_signals.direction'
                    )
                    ->get();
            } catch (\Exception $e) {}
        }

        $dynamicStats = null;
        if ($identifier === 'lorenzo_vip' && $telegramChannel) {
            try {
                $weeklyReport = \Illuminate\Support\Facades\DB::table('raw_signals')
                    ->where('channel_id', $telegramChannel->id)
                    ->where('raw_text', 'LIKE', '%WEEKLY REPORT%')
                    ->orderByDesc('received_at')
                    ->first();

                if ($weeklyReport) {
                    preg_match('/Weekly Accuracy:\s*([0-9.]+%)/i', $weeklyReport->raw_text, $accMatch);
                    preg_match('/Total Wins:\s*([0-9]+)/i', $weeklyReport->raw_text, $winsMatch);

                    $dynamicStats = [
                        'accuracy' => $accMatch[1] ?? null,
                        'wins'     => $winsMatch[1] ?? null,
                        'date'     => \Carbon\Carbon::parse($weeklyReport->received_at)->diffForHumans(),
                    ];
                }
            } catch (\Exception $e) {}
        }

        return view('strategies.show', [
            'strategy'        => $strategy,
            'identifier'      => $identifier,
            'tradingAccounts' => $tradingAccounts,
            'userStrategy'    => $userStrategy,
            'telegramChannel' => $telegramChannel,
            'recentSignals'   => $recentSignals,
            'dynamicStats'    => $dynamicStats,
        ]);
    }

    public function saveConfiguration(Request $request, string $identifier): RedirectResponse
    {
        $validated = $request->validate([
            'trading_account_id'              => 'required|exists:trading_accounts,id',
            'channel_id'                      => 'nullable|string|max:255',
            'parameters'                      => 'required|array',

            // CHANGED THIS LINE ONLY: min:1 to min:0.1
            'parameters.base_stake'           => 'required|numeric|min:0.1',

            'parameters.martingale_enabled'   => 'required|in:0,1,true,false',
            'parameters.martingale_multiplier'=> 'nullable|numeric|min:1.1',
            'parameters.martingale_steps'     => 'nullable|integer|min:1',
            'parameters.martingale_interval'  => 'nullable|integer|min:0',
        ]);

        $parameters = $validated['parameters'];
        $parameters['martingale_enabled'] = filter_var($parameters['martingale_enabled'], FILTER_VALIDATE_BOOLEAN);

        $strategies = $this->strategyManager->getAvailableStrategies();
        $strategyMeta = $strategies->firstWhere('identifier', $identifier);
        $sourceType = $strategyMeta['source_type'] ?? 'manual';

        if ($sourceType === 'telegram') {
            $systemSession = TelegramSession::firstOrCreate(
                ['user_id' => auth()->id(), 'telegram_username' => 'Global_AI_Scraper'],
                [
                    'phone_number'        => 'SYSTEM_NODE',
                    'status'              => \App\Enums\TelegramSessionStatus::CONNECTED->value ?? 'connected',
                    'telegram_first_name' => 'System Node',
                ]
            );

            $userStrategy = Strategy::updateOrCreate(
                ['user_id' => auth()->id(), 'name' => $identifier],
                [
                    'trading_account_id'  => $request->trading_account_id,
                    'telegram_session_id' => $systemSession->id,
                    'is_active'           => true,
                    'parameters'          => $parameters,
                ]
            );

            if ($identifier === 'lorenzo_vip') {
                $channelId = '-1003965484518';
            } else {
                $channelId = trim($request->channel_id ?? '');
                $channelId = preg_replace('/^https?:\/\/(t\.me|telegram\.me)\//i', '@', $channelId);
            }

            abort_if(empty($channelId), 400, 'Channel ID is required for Telegram strategies.');

            TelegramChannel::updateOrCreate(
                ['user_id' => auth()->id(), 'strategy_identifier' => $identifier],
                [
                    'channel_id'          => $channelId,
                    'channel_title'       => $identifier . ' Signal Source',
                    'telegram_session_id' => $systemSession->id,
                    'is_active'           => true,
                    'strategy_id'         => $userStrategy->id,
                ]
            );
        } else {
            Strategy::updateOrCreate(
                ['user_id' => auth()->id(), 'name' => $identifier],
                [
                    'trading_account_id'  => $request->trading_account_id,
                    'telegram_session_id' => null,
                    'is_active'           => true,
                    'parameters'          => $parameters,
                ]
            );
        }

        return back()->with('success', 'Strategy and Risk rules configured successfully!');
    }

    public function create(\Illuminate\Http\Request $request): \Illuminate\View\View
    {
        $user = $request->user();

        // Eager load channels so $session->channels->count() doesn't cause N+1 query problems
        $telegramSessions = \App\Models\TelegramSession::with('channels')
            ->where('user_id', $user->id)
            ->get();

        $tradingAccounts = \App\Models\TradingAccount::where('user_id', $user->id)->get();

        return view('strategies.create', [
            'telegramSessions' => $telegramSessions,
            'tradingAccounts'  => $tradingAccounts,
        ]);
    }

    public function edit(\Illuminate\Http\Request $request, int $id): \Illuminate\View\View
    {
        $user = $request->user();

        // Fetch the specific strategy belonging to the user
        $strategy = \App\Models\Strategy::where('user_id', $user->id)->findOrFail($id);

        // Eager load channels to prevent N+1 queries
        $telegramSessions = \App\Models\TelegramSession::with('channels')
            ->where('user_id', $user->id)
            ->get();

        $tradingAccounts = \App\Models\TradingAccount::where('user_id', $user->id)->get();

        return view('strategies.edit', [
            'strategy'         => $strategy,
            'telegramSessions' => $telegramSessions,
            'tradingAccounts'  => $tradingAccounts,
        ]);
    }
}
