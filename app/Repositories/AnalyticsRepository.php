<?php

// app/Repositories/AnalyticsRepository.php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\AnalyticsSnapshot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * AnalyticsRepository
 *
 * CRITICAL: Every query that retrieves user data is scoped to
 *           Auth::id(). No exceptions.
 */
final class AnalyticsRepository
{
    // =========================================================================
    // AnalyticsSnapshot reads (written by Python)
    // =========================================================================

    /**
     * Fetch the latest snapshot for a given metric type.
     * Optionally scoped to a specific trading account.
     */
    public function latestSnapshot(
        string $metricType,
        ?int   $tradingAccountId = null
    ): ?AnalyticsSnapshot {
        return AnalyticsSnapshot::where('user_id', Auth::id())
            ->where('metric_type', $metricType)
            ->when(
                $tradingAccountId !== null,
                fn ($q) => $q->where('trading_account_id', $tradingAccountId)
            )
            ->orderByDesc('calculated_at')
            ->first();
    }

    /**
     * Fetch all snapshots of a given metric type, newest first.
     * Used to display ML-computed series.
     *
     * @return Collection<int, AnalyticsSnapshot>
     */
    public function snapshotHistory(
        string $metricType,
        ?int   $tradingAccountId = null,
        int    $limit = 90
    ): Collection {
        return AnalyticsSnapshot::where('user_id', Auth::id())
            ->where('metric_type', $metricType)
            ->when(
                $tradingAccountId !== null,
                fn ($q) => $q->where('trading_account_id', $tradingAccountId)
            )
            ->orderByDesc('calculated_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Fetch all distinct metric types available for the current user.
     *
     * @return BaseCollection<int, string>
     */
    public function availableMetricTypes(): BaseCollection
    {
        return AnalyticsSnapshot::where('user_id', Auth::id())
            ->distinct()
            ->pluck('metric_type');
    }

    // =========================================================================
    // Live trade aggregations (directly from the trades table)
    // =========================================================================

    /**
     * Daily P&L for the last N days, grouped by date.
     * Uses: profit_loss, closed_at, status (won|lost|tie)
     *
     * @return BaseCollection<int, \stdClass>
     */
    public function dailyPnl(int $days = 30, ?int $tradingAccountId = null): BaseCollection
    {
        return DB::table('trades')
            ->select([
                DB::raw('DATE(closed_at) as trade_date'),
                DB::raw('COALESCE(SUM(profit_loss), 0) as total_pnl'),
                DB::raw('COUNT(*) as total_trades'),
                DB::raw("SUM(CASE WHEN status = 'won'  THEN 1 ELSE 0 END) as wins"),
                DB::raw("SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as losses"),
                DB::raw("SUM(CASE WHEN status = 'tie'  THEN 1 ELSE 0 END) as ties"),
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereNotNull('closed_at')
            ->where('closed_at', '>=', now()->subDays($days)->startOfDay())
            ->when(
                $tradingAccountId !== null,
                fn ($q) => $q->where('trading_account_id', $tradingAccountId)
            )
            ->groupBy(DB::raw('DATE(closed_at)'))
            ->orderBy('trade_date')
            ->get();
    }

    /**
     * Win/loss/tie counts grouped by asset symbol.
     * Used for the doughnut win-rate chart.
     *
     * @return BaseCollection<int, \stdClass>
     */
    public function winRateByAsset(?int $tradingAccountId = null): BaseCollection
    {
        return DB::table('trades')
            ->select(['asset as symbol',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'won'  THEN 1 ELSE 0 END) as wins"),
                DB::raw("SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as losses"),
                DB::raw("SUM(CASE WHEN status = 'tie'  THEN 1 ELSE 0 END) as ties"),
                DB::raw('ROUND(SUM(CASE WHEN status = \'won\' THEN 1 ELSE 0 END) / COUNT(*) * 100, 2) as win_rate'),
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereNotNull("asset")
            ->when(
                $tradingAccountId !== null,
                fn ($q) => $q->where('trading_account_id', $tradingAccountId)
            )
            ->groupBy("asset")
            ->having('total', '>=', 1)
            ->orderByDesc('total')
            ->limit(12) // Cap at 12 assets for legible chart
            ->get();
    }

    /**
     * Profit aggregated by day of week (0=Sunday … 6=Saturday).
     * Used for the "best day to trade" bar chart.
     *
     * @return BaseCollection<int, \stdClass>
     */
    public function profitByDayOfWeek(?int $tradingAccountId = null): BaseCollection
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $dayNumber = "CAST(strftime('%w', closed_at) AS INTEGER) + 1";

            $dayName = "CASE strftime('%w', closed_at)
                WHEN '0' THEN 'Sunday'
                WHEN '1' THEN 'Monday'
                WHEN '2' THEN 'Tuesday'
                WHEN '3' THEN 'Wednesday'
                WHEN '4' THEN 'Thursday'
                WHEN '5' THEN 'Friday'
                WHEN '6' THEN 'Saturday'
            END";
        } else {
            $dayNumber = 'DAYOFWEEK(closed_at)';
            $dayName = 'DAYNAME(closed_at)';
        }

        return DB::table('trades')
            ->select([
                DB::raw($dayNumber . ' as dow_number'),
                DB::raw($dayName . ' as day_name'),
                DB::raw('COALESCE(SUM(profit_loss), 0) as total_pnl'),
                DB::raw('COUNT(*) as total_trades'),
                DB::raw("SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as wins"),
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereNotNull('closed_at')
            ->when(
                $tradingAccountId !== null,
                fn ($q) => $q->where('trading_account_id', $tradingAccountId)
            )
            ->groupBy(DB::raw($dayNumber), DB::raw($dayName))
            ->orderBy('dow_number')
            ->get();
    }

    /**
     * Cumulative equity curve: running balance over all closed trades.
     * Uses stake_amount as the baseline and profit_loss as the gain/loss.
     *
     * @return BaseCollection<int, \stdClass>
     */
    public function equityCurve(?int $tradingAccountId = null, int $limit = 200): BaseCollection
    {
        return DB::table('trades')
            ->select([
                'id',
                'asset as symbol',
                'profit_loss',
                'stake_amount',
                'closed_at',
                DB::raw('SUM(profit_loss) OVER (ORDER BY closed_at ASC) as cumulative_pnl'),
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereNotNull('closed_at')
            ->when(
                $tradingAccountId !== null,
                fn ($q) => $q->where('trading_account_id', $tradingAccountId)
            )
            ->orderBy('closed_at')
            ->limit($limit)
            ->get();
    }

    /**
     * High-level summary statistics for the KPI cards.
     */
    public function summaryStats(?int $tradingAccountId = null): \stdClass
    {
        return DB::table('trades')
            ->select([
                DB::raw('COUNT(*) as total_trades'),
                DB::raw("SUM(CASE WHEN status = 'won'  THEN 1 ELSE 0 END) as total_wins"),
                DB::raw("SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as total_losses"),
                DB::raw("SUM(CASE WHEN status = 'tie'  THEN 1 ELSE 0 END) as total_ties"),
                DB::raw('COALESCE(SUM(profit_loss), 0) as total_pnl'),
                DB::raw('COALESCE(AVG(profit_loss), 0) as avg_pnl_per_trade'),
                DB::raw('COALESCE(MAX(profit_loss), 0) as best_trade'),
                DB::raw('COALESCE(MIN(profit_loss), 0) as worst_trade'),
                DB::raw('COALESCE(AVG(stake_amount), 0) as avg_stake'),
                DB::raw('COALESCE(SUM(stake_amount), 0) as total_volume'),
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->when(
                $tradingAccountId !== null,
                fn ($q) => $q->where('trading_account_id', $tradingAccountId)
            )
            ->first() ?? (object) [];
    }

    /**
     * Stake amount distribution for histogram / analysis.
     *
     * @return BaseCollection<int, \stdClass>
     */
    public function stakeDistribution(?int $tradingAccountId = null): BaseCollection
    {
        return DB::table('trades')
            ->select([
                DB::raw('stake_amount'),
                DB::raw('COUNT(*) as count'),
                DB::raw('COALESCE(SUM(profit_loss), 0) as pnl'),
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereNotNull('stake_amount')
            ->when(
                $tradingAccountId !== null,
                fn ($q) => $q->where('trading_account_id', $tradingAccountId)
            )
            ->groupBy('stake_amount')
            ->orderBy('stake_amount')
            ->get();
    }
}
