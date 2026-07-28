<?php

// app/Http/Controllers/DashboardController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\TradingGoal;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    /**
     * Render the main user dashboard.
     * ROUTE NAME: dashboard.index
     */
    public function index(): View
    {
        // ── Existing payload (unchanged) ─────────────────────────────────────
        $payload = $this->dashboardService->getDashboardPayload();

        // ── Phase 19 addition: Active Financial Goal ──────────────────────────
        $activeGoal = $this->resolveActiveGoal();

        return view('dashboard.index', compact('payload', 'activeGoal'));
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Fetch the user's active goal and enrich it with live balance data.
     *
     * Returns a plain array (never the raw model) so the view has zero
     * ambiguity about which keys exist.
     *
     * Returns null when the user has no active goal.
     *
     * @return array{
     *   id:               int,
     *   target_amount:    float,
     *   starting_balance: float,
     *   target_date:      string|null,
     *   current_balance:  float,
     *   progress_pct:     float,
     *   remaining:        float,
     *   avg_daily_pnl:    float,
     *   eta_days:         int|null,
     *   created_at:       string,
     * }|null
     */
    private function resolveActiveGoal(): ?array
    {
        $userId = Auth::id();

        /** @var TradingGoal|null $goal */
        $goal = TradingGoal::where('user_id', $userId)   // DATA ISOLATION
            ->where('status', 'active')
            ->latest()
            ->first();

        if ($goal === null) {
            return null;
        }

        // Sum of all trading account balances for this user
        $currentBalance = (float) DB::table('trading_accounts')
            ->where('user_id', $userId)                   // DATA ISOLATION
            ->sum('balance');

        $start  = (float) $goal->starting_balance;
        $target = (float) $goal->target_amount;
        $range  = $target - $start;

        // Progress percentage — clamped 0–100
        $progressPct = $range > 0
            ? round(min(max((($currentBalance - $start) / $range) * 100, 0.0), 100.0), 2)
            : 100.0;

        $remaining = round(max($target - $currentBalance, 0.0), 2);

        // Average daily P&L over last 30 days
        // GUARDRAILS: profit_loss column, won/lost/tie statuses only
        $avgDailyPnl = $this->averageDailyPnl($userId);

        // ETA in days
        $etaDays = null;
        if ($avgDailyPnl > 0 && $remaining > 0) {
            $etaDays = (int) ceil($remaining / $avgDailyPnl);
        }

        return [
            'id'               => $goal->id,
            'target_amount'    => $target,
            'starting_balance' => $start,
            'target_date'      => $goal->target_date?->format('Y-m-d'),
            'current_balance'  => round($currentBalance, 2),
            'progress_pct'     => $progressPct,
            'remaining'        => $remaining,
            'avg_daily_pnl'    => round($avgDailyPnl, 2),
            'eta_days'         => $etaDays,
            'created_at'       => $goal->created_at->format('Y-m-d'),
        ];
    }

    /**
     * Average daily realised P&L over the last 30 days.
     *
     * GUARDRAILS:
     *   - where('user_id', $userId) — data isolation
     *   - Column: profit_loss (not profit)
     *   - Statuses: won, lost, tie only
     */
    private function averageDailyPnl(int $userId): float
    {
        $rows = DB::table('trades')
            ->select([
                DB::raw('DATE(closed_at) as trade_date'),
                DB::raw('SUM(profit_loss) as daily_pnl'),   // GUARDRAIL: profit_loss
            ])
            ->where('user_id', $userId)                     // DATA ISOLATION
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereNotNull('closed_at')
            ->where('closed_at', '>=', now()->subDays(30)->startOfDay())
            ->groupBy(DB::raw('DATE(closed_at)'))
            ->get();

        if ($rows->isEmpty()) {
            return 0.0;
        }

        return (float) ($rows->sum('daily_pnl') / $rows->count());
    }
}
