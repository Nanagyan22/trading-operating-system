<?php

// app/Http/Controllers/AnalyticsController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\TradingAccount;
use App\Models\TradingGoal;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $service,
    ) {}

    public function index(Request $request): View
    {
        // ── Existing validation (unchanged) ───────────────────────────────────
        $request->validate([
            'account_id' => ['nullable', 'integer'],
            'days'       => ['nullable', 'integer', 'min:7', 'max:365'],
        ]);

        $accountId = $request->filled('account_id')
            ? (int) $request->query('account_id')
            : null;

        if ($accountId !== null) {
            $accountExists = TradingAccount::where('id', $accountId)
                ->where('user_id', auth()->id())
                ->exists();

            if (! $accountExists) {
                abort(403, 'This trading account does not belong to your profile.');
            }
        }

        $days = (int) $request->query('days', 30);

        $tradingAccounts = TradingAccount::where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        // ── Existing payload (unchanged) ──────────────────────────────────────
        $payload = $this->service->getDashboardPayload($accountId, $days);

        $charts = [
            'pnl_over_time'     => json_encode($payload['pnl_over_time'],    JSON_THROW_ON_ERROR),
            'win_rate_by_asset' => json_encode($payload['win_rate_by_asset'], JSON_THROW_ON_ERROR),
            'profit_by_dow'     => json_encode($payload['profit_by_dow'],     JSON_THROW_ON_ERROR),
            'equity_curve'      => json_encode($payload['equity_curve'],      JSON_THROW_ON_ERROR),
        ];

        // ── Phase 19 addition: Goal Velocity widget data ───────────────────────
        $goalVelocity = $this->resolveGoalVelocity(
            userId:      Auth::id(),
            winRateData: $payload['summary'],
            days:        $days,
        );

        return view('analytics.index', [
            // ── Existing variables (unchanged — do NOT remove any) ──────────
            'summary'         => $payload['summary'],
            'charts'          => $charts,
            'mlWinRate'       => $payload['ml_win_rate'],
            'mlDailyPnl'      => $payload['ml_daily_pnl'],
            'tradingAccounts' => $tradingAccounts,
            'selectedAccount' => $accountId,
            'selectedDays'    => $days,
            // ── New variable ────────────────────────────────────────────────
            'goalVelocity'    => $goalVelocity,
        ]);
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Build the Goal Velocity widget payload.
     *
     * Returns null when no active goal exists.
     *
     * @param  int                    $userId
     * @param  array<string, mixed>   $winRateData   From AnalyticsService::getSummaryStats()
     * @param  int                    $days
     *
     * @return array{
     *   progress_pct:      float,
     *   current_balance:   float,
     *   target_amount:     float,
     *   starting_balance:  float,
     *   remaining:         float,
     *   avg_daily_pnl:     float,
     *   eta_days:          int|null,
     *   win_rate_period:   float,
     *   days:              int,
     *   eta_impact:        string,
     * }|null
     */
    private function resolveGoalVelocity(
        int   $userId,
        array $winRateData,
        int   $days,
    ): ?array {
        /** @var TradingGoal|null $goal */
        $goal = TradingGoal::where('user_id', $userId)   // DATA ISOLATION
            ->where('status', 'active')
            ->latest()
            ->first();

        if ($goal === null) {
            return null;
        }

        // Current balance: sum of all trading account balances
        $currentBalance = (float) DB::table('trading_accounts')
            ->where('user_id', $userId)                   // DATA ISOLATION
            ->sum('balance');

        $start  = (float) $goal->starting_balance;
        $target = (float) $goal->target_amount;
        $range  = $target - $start;

        $progressPct = $range > 0
            ? round(min(max((($currentBalance - $start) / $range) * 100, 0.0), 100.0), 2)
            : 100.0;

        $remaining = round(max($target - $currentBalance, 0.0), 2);

        // Average daily P&L from the selected period
        // GUARDRAILS: profit_loss column, won/lost/tie statuses only
        $avgDailyPnl = $this->periodAverageDailyPnl($userId, $days);

        $etaDays = null;
        if ($avgDailyPnl > 0 && $remaining > 0) {
            $etaDays = (int) ceil($remaining / $avgDailyPnl);
        }

        // How is win rate affecting ETA?
        $winRate     = (float) ($winRateData['win_rate'] ?? 0.0);
        $etaImpact   = match(true) {
            $winRate >= 60 => 'Accelerating — strong win rate is shortening ETA.',
            $winRate >= 50 => 'On track — win rate is sustaining progress.',
            $winRate >= 40 => 'Slowing — below 50% win rate is extending ETA.',
            default        => 'At risk — low win rate may prevent goal completion.',
        };

        return [
            'progress_pct'     => $progressPct,
            'current_balance'  => round($currentBalance, 2),
            'target_amount'    => $target,
            'starting_balance' => $start,
            'remaining'        => $remaining,
            'avg_daily_pnl'    => round($avgDailyPnl, 2),
            'eta_days'         => $etaDays,
            'win_rate_period'  => $winRate,
            'days'             => $days,
            'eta_impact'       => $etaImpact,
        ];
    }

    /**
     * Average daily P&L over the requested period.
     *
     * GUARDRAILS:
     *   - where('user_id', $userId) on every query
     *   - Column: profit_loss (not profit)
     *   - Statuses: won, lost, tie only
     */
    private function periodAverageDailyPnl(int $userId, int $days): float
    {
        $rows = DB::table('trades')
            ->select([
                DB::raw('DATE(closed_at) as trade_date'),
                DB::raw('SUM(profit_loss) as daily_pnl'),   // GUARDRAIL: profit_loss
            ])
            ->where('user_id', $userId)                     // DATA ISOLATION
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereNotNull('closed_at')
            ->where('closed_at', '>=', now()->subDays($days)->startOfDay())
            ->groupBy(DB::raw('DATE(closed_at)'))
            ->get();

        if ($rows->isEmpty()) {
            return 0.0;
        }

        return (float) ($rows->sum('daily_pnl') / $rows->count());
    }
}
