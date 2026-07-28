<?php

// app/Services/ReportService.php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ReportService
 *
 * Retrieves and aggregates trading performance data for a given
 * date range, formatted for HTML preview, CSV export, and PDF print.
 *
 * GUARDRAILS enforced:
 *   - Every query: ->where('user_id', auth()->id())
 *   - Columns: asset, profit_loss, stake_amount, closed_at
 *   - Statuses: won, lost, tie (completed trades only)
 */
final class ReportService
{
    // Only settled trades are included in reports
    private const COMPLETED_STATUSES = ['won', 'lost', 'tie'];

    /**
     * Build the complete report payload for the given date range.
     *
     * @param  string  $startDate  Y-m-d
     * @param  string  $endDate    Y-m-d
     *
     * @return array{
     *   start_date:    string,
     *   end_date:      string,
     *   trades:        Collection,
     *   total_trades:  int,
     *   total_wins:    int,
     *   total_losses:  int,
     *   total_ties:    int,
     *   win_rate:      float,
     *   total_stake:   float,
     *   net_pnl:       float,
     *   best_trade:    float,
     *   worst_trade:   float,
     *   generated_at:  string,
     * }
     */
    public function getReportData(string $startDate, string $endDate): array
    {
        $trades = $this->fetchTrades($startDate, $endDate);

        $totalTrades = $trades->count();
        $totalWins   = $trades->where('status', 'won')->count();
        $totalLosses = $trades->where('status', 'lost')->count();
        $totalTies   = $trades->where('status', 'tie')->count();

        // Derive monetary aggregates
        // GUARDRAIL: profit_loss (not profit), stake_amount (not stake)
        $pnlValues   = $trades->pluck('profit_loss')->map(fn ($v) => (float) $v);
        $stakeValues = $trades->pluck('stake_amount')->map(fn ($v) => (float) $v);

        $netPnl     = round($pnlValues->sum(), 2);
        $totalStake = round($stakeValues->sum(), 2);
        $winRate    = $totalTrades > 0
            ? round(($totalWins / $totalTrades) * 100, 2)
            : 0.0;

        $bestTrade  = $totalTrades > 0 ? round($pnlValues->max(), 2) : 0.0;
        $worstTrade = $totalTrades > 0 ? round($pnlValues->min(), 2) : 0.0;

        return [
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'trades'       => $trades,
            'total_trades' => $totalTrades,
            'total_wins'   => $totalWins,
            'total_losses' => $totalLosses,
            'total_ties'   => $totalTies,
            'win_rate'     => $winRate,
            'total_stake'  => $totalStake,
            'net_pnl'      => $netPnl,
            'best_trade'   => $bestTrade,
            'worst_trade'  => $worstTrade,
            'generated_at' => now()->format('Y-m-d H:i:s') . ' UTC',
        ];
    }

    /**
     * Fetch all completed trades in the date range for the authenticated user.
     * Ordered by closed_at DESC — newest first.
     *
     * GUARDRAIL: user_id isolation on every query.
     *
     * @return Collection<int, \stdClass>
     */
    private function fetchTrades(string $startDate, string $endDate): Collection
    {
        return DB::table('trades')
            ->select([
                'id',
                'asset',           // GUARDRAIL: not symbol
                'direction',
                'stake_amount',    // GUARDRAIL: not stake
                'profit_loss',     // GUARDRAIL: not profit
                'status',
                'closed_at',
            ])
            ->where('user_id', Auth::id())                     // DATA ISOLATION
            ->whereIn('status', self::COMPLETED_STATUSES)      // Only won/lost/tie
            ->whereDate('closed_at', '>=', $startDate)
            ->whereDate('closed_at', '<=', $endDate)
            ->orderByDesc('closed_at')
            ->get();
    }
}
