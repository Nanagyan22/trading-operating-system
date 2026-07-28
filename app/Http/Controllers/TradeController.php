<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\TradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * TradeController — Thin HTTP layer for the Trade Queue & Executions module.
 *
 * - Never queries the DB directly.
 * - Never calls Redis directly.
 * - Delegates everything to TradeService.
 *
 * Security: All routes protected by ['auth', 'verified'] middleware.
 * Data isolation enforced by TradeRepository (called via TradeService).
 */
final class TradeController extends Controller
{
    public function __construct(
        private readonly TradeService $service,
    ) {}

    /**
     * Display the trade queue, active trades, and history.
     *
     * The view contains three tabs driven by AlpineJS:
     * 1. Pending Queue
     * 2. Active Trades (executing)
     * 3. Trade History (won/lost/tie/cancelled/failed)
     */
    public function index(Request $request): View
    {
        $pendingQueue = $this->service->getPendingQueue();
        $activeTrades = $this->service->getActiveTrades();
        $todaySummary = $this->service->getTodaySummary();
        $allTimeStats = $this->service->getAllTimeStats();
        $statusCounts = $this->service->getStatusCounts();

        $filters = $request->only([
            'status', 'asset', 'direction', 'trading_account_id',
        ]);

        $history = $this->service->getHistory($filters, perPage: 20);

        $assets = [
            'EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'USDCAD',
            'EURJPY', 'GBPJPY', 'EURGBP', 'BTCUSDT', 'ETHUSD',
            'XAUUSD', 'USDCHF', 'NZDUSD',
        ];

        return view('trades.index', [
            'pendingQueue' => $pendingQueue,
            'activeTrades' => $activeTrades,
            'todaySummary' => $todaySummary,
            'allTimeStats' => $allTimeStats,
            'statusCounts' => $statusCounts,
            'history'      => $history,
            'filters'      => $filters,
            'assets'       => $assets,
            'defaultTab'   => $request->input('tab', 'active'),
        ]);
    }

    /**
     * Sub-second polling endpoint for the Live Trades Dashboard.
     * Returns highly optimized JSON for Alpine.js to morph the DOM.
     *
     * Uses toSafeArray() to strip sensitive model bindings before JSON serialization.
     */
    public function apiActive(Request $request): JsonResponse
    {
        $pendingQueue = $this->service->getPendingQueue()->map->toSafeArray();
        $activeTrades = $this->service->getActiveTrades()->map->toSafeArray();
        $todaySummary = $this->service->getTodaySummary();

        return response()->json([
            'pending' => $pendingQueue,
            'active'  => $activeTrades,
            'summary' => $todaySummary,
        ]);
    }

    /**
     * Cancel a pending trade.
     */
    public function cancel(Request $request, int $id): RedirectResponse
    {
        try {
            $trade = $this->service->cancelPendingTrade($id);

            return redirect()
                ->route('trades.index', ['tab' => 'active'])
                ->with('success',
                    "Trade #{$trade->id} ({$trade->asset} {$trade->direction->label()}) "
                    . "has been cancelled."
                );

        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
