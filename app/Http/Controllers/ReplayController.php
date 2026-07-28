<?php

// app/Http/Controllers/ReplayController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreReplayRequest;
use App\Models\Strategy;
use App\Services\ReplayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReplayController extends Controller
{
    public function __construct(
        private readonly ReplayService $service,
    ) {}

    // =========================================================================
    // index — list past sessions + form to start new one
    // ROUTE NAME: replay.index
    // =========================================================================

    public function index(): View
    {
        $sessions = $this->service->getAllSessions();

        // Strategies for the form dropdown — scoped to the authenticated user
        $strategies = \App\Models\Strategy::where('user_id', auth()->id())
            ->orderBy('name')
            ->get(['id', 'name']);

        // Common assets for the dropdown
        $assets = $this->commonAssets();

        return view('replay.index', compact('sessions', 'strategies', 'assets'));
    }

    // =========================================================================
    // store — validate form and dispatch backtest
    // ROUTE NAME: replay.store
    // =========================================================================

    public function store(StoreReplayRequest $request): RedirectResponse
    {
        $session = $this->service->startBacktest($request->validated());

        return redirect()
            ->route('replay.show', $session->id)
            ->with('success', 'Backtest queued successfully. Python will process it shortly.');
    }

    // =========================================================================
    // show — display a specific session and its trades
    // ROUTE NAME: replay.show
    // =========================================================================

    public function show(int $id): View|RedirectResponse
    {
        $session = $this->service->getSessionById($id);

        if ($session === null) {
            return redirect()
                ->route('replay.index')
                ->with('error', 'Replay session not found or access denied.');
        }

        $stats = $this->service->computeTradeStats($session);

        return view('replay.show', compact('session', 'stats'));
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Common forex / crypto / index assets for the start-backtest form.
     *
     * @return array<int, string>
     */
    private function commonAssets(): array
    {
        return [
            'EUR/USD',
            'GBP/USD',
            'USD/JPY',
            'AUD/USD',
            'USD/CAD',
            'USD/CHF',
            'NZD/USD',
            'GBP/JPY',
            'EUR/GBP',
            'EUR/JPY',
            'BTC/USD',
            'ETH/USD',
            'XAU/USD',
            'US30',
            'NAS100',
            'SPX500',
        ];
    }
}
