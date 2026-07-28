<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreManualSignalRequest;
use App\Services\SignalService;
use App\Models\ParsedSignal;
use App\Models\RawSignal;
use App\Models\TradingAccount;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SignalController extends Controller
{
    public function __construct(
        private readonly SignalService $service,
    ) {}

    /**
     * Display the signal feed with the Multi-Trade Dispatch Console.
     */
        public function index(Request $request): View
    {
        $filters = $request->only(['status', 'asset', 'direction', 'strategy_identifier']);

        // ── 1. Fetch Global Signals for the Feed Table ──
        $query = ParsedSignal::with('rawSignal')->latest('created_at');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['asset'])) {
            $query->where('asset', $filters['asset']);
        }
        if (!empty($filters['direction'])) {
            $query->where('direction', $filters['direction']);
        }
        if (!empty($filters['strategy_identifier'])) {
            $query->where('strategy_identifier', $filters['strategy_identifier']);
        }

        $signals = $query->paginate(20);

        // ── 2. Global Status Counts ──
        // (Counts BOTH Manual Dispatches and Automatic Telegram Signals)
        $statusCounts = [];
        foreach (\App\Enums\SignalStatus::cases() as $case) {
            $statusCounts[$case->value] = ParsedSignal::where('status', $case->value)->count();
        }

        // ── 3. Fetch 5 most recent Global Raw Signals ──
        $recentRaw = RawSignal::latest('created_at')->take(5)->get();

        // ── 4. Form Dropdown Data ──
        $strategies = collect(config('strategies.map', []))
            ->map(fn($class, $id) => [
                'identifier'   => $id,
                'display_name' => config(
                    "strategies.integrations.{$id}.display_name",
                    ucwords(str_replace('_', ' ', $id))
                ),
            ])
            ->values();

        $brokers = collect(config('brokers.integrations', []))
            ->map(fn($b, $id) => array_merge($b, ['identifier' => $id]))
            ->values();

        $assets = [
            'EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'USDCAD',
            'EURJPY', 'GBPJPY', 'EURGBP', 'BTCUSDT', 'ETHUSD',
            'XAUUSD', 'USDCHF', 'NZDUSD',
        ];

        $durations = [
            30  => '30 seconds',
            60  => '1 minute',
            120 => '2 minutes',
            180 => '3 minutes',
            300 => '5 minutes',
            600 => '10 minutes',
        ];

        return view('signals.index', [
            'signals'      => $signals,
            'statusCounts' => $statusCounts,
            'recentRaw'    => $recentRaw,
            'strategies'   => $strategies,
            'brokers'      => $brokers,
            'assets'       => $assets,
            'durations'    => $durations,
            'filters'      => $filters,
        ]);
    }
    /**
     * Store one or more manually entered signals (Multi-Trade Dispatch).
     */
    public function store(StoreManualSignalRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $trades   = $validated['trades'];
        $interval = (int) ($validated['interval_minutes'] ?? 0);

        // Shared settings applied to every trade in the queue
        $shared = collect($validated)
            ->except(['trades', 'interval_minutes'])
            ->toArray();

        $created    = 0;
        $anchorTime = now();

        try {
            foreach ($trades as $trade) {
                $scheduledAt = null;

                if (!empty($trade['scheduled_at'])) {
                    // Explicit time wins — and becomes the new anchor for interval spacing
                    $scheduledAt = Carbon::parse($trade['scheduled_at']);
                    $anchorTime  = $scheduledAt->copy();
                } elseif ($interval > 0 && $created > 0) {
                    // Auto-space this trade from the anchor
                    $anchorTime  = $anchorTime->copy()->addMinutes($interval);
                    $scheduledAt = $anchorTime->copy();
                }

                $payload = array_merge($shared, [
                    'asset'            => $trade['asset'],
                    'direction'        => $trade['direction'],
                    'duration_seconds' => (int) $trade['duration_seconds'],
                    'scheduled_at'     => $scheduledAt?->toDateTimeString(),
                ]);

                $this->service->createManualSignal($payload);
                $created++;
            }

            $msg = $created === 1
                ? 'Signal dispatched and queued for execution by the Smart Trading Engine.'
                : "{$created} signals dispatched. The Smart Trading Engine will execute them on schedule.";

            return redirect()->route('signals.index')->with('success', $msg);

        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Queue a pending signal for execution.
     */
    public function queue(Request $request, int $id): RedirectResponse
    {
        try {
            $signal = $this->service->queueSignal($id);

            return redirect()
                ->route('signals.index')
                ->with('success',
                    "Signal #{$signal->id} ({$signal->asset}) has been queued for execution."
                );

        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Mark a signal as ignored.
     */
    public function ignore(Request $request, int $id): RedirectResponse
    {
        try {
            $reason = $request->input('reason', 'User dismissed');
            $signal = $this->service->ignoreSignal($id, $reason);

            return redirect()
                ->route('signals.index')
                ->with('success', "Signal #{$signal->id} has been dismissed.");

        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
