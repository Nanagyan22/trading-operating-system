<?php

// app/Services/AnalyticsService.php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AnalyticsRepository;

/**
 * AnalyticsService
 *
 * Transforms raw repository data into Chart.js-ready dataset structures.
 *
 * Every public method returns an array shaped exactly as Chart.js expects:
 *   ['labels' => [...], 'datasets' => [...]]
 *
 * Internal helpers also build KPI summary cards and Python ML snapshot data.
 */
final class AnalyticsService
{
    // Chart colour palette (CSS rgba strings)
    private const COLORS = [
        'emerald'   => 'rgba(16,  185, 129, ',   // emerald-500
        'red'       => 'rgba(239,  68,  68, ',    // red-500
        'indigo'    => 'rgba(99,  102, 241, ',    // indigo-500
        'blue'      => 'rgba(59,  130, 246, ',    // blue-500
        'yellow'    => 'rgba(234, 179,   8, ',    // yellow-500
        'purple'    => 'rgba(168,  85, 247, ',    // purple-500
        'orange'    => 'rgba(249, 115,  22, ',    // orange-500
        'teal'      => 'rgba(20,  184, 166, ',    // teal-500
        'pink'      => 'rgba(236,  72, 153, ',    // pink-500
        'cyan'      => 'rgba(6,   182, 212, ',    // cyan-500
        'lime'      => 'rgba(132, 204,  22, ',    // lime-500
        'rose'      => 'rgba(244,  63,  94, ',    // rose-500
    ];

    // Day ordering map (MySQL DAYOFWEEK: 1=Sunday … 7=Saturday)
    private const DAY_ORDER = [
        1 => 'Sunday',
        2 => 'Monday',
        3 => 'Tuesday',
        4 => 'Wednesday',
        5 => 'Thursday',
        6 => 'Friday',
        7 => 'Saturday',
    ];

    public function __construct(
        private readonly AnalyticsRepository $repository,
    ) {}

    // =========================================================================
    // KPI Summary Cards
    // =========================================================================

    /**
     * Aggregate KPI figures for the top stat cards.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStats(?int $tradingAccountId = null): array
    {
        $stats = $this->repository->summaryStats($tradingAccountId);

        $total  = (int)   ($stats->total_trades  ?? 0);
        $wins   = (int)   ($stats->total_wins    ?? 0);
        $losses = (int)   ($stats->total_losses  ?? 0);
        $ties   = (int)   ($stats->total_ties    ?? 0);

        return [
            'total_trades'      => $total,
            'total_wins'        => $wins,
            'total_losses'      => $losses,
            'total_ties'        => $ties,
            'win_rate'          => $total > 0 ? round($wins / $total * 100, 2) : 0.0,
            'total_pnl'         => round((float) ($stats->total_pnl         ?? 0), 2),
            'avg_pnl_per_trade' => round((float) ($stats->avg_pnl_per_trade ?? 0), 2),
            'best_trade'        => round((float) ($stats->best_trade        ?? 0), 2),
            'worst_trade'       => round((float) ($stats->worst_trade       ?? 0), 2),
            'avg_stake'         => round((float) ($stats->avg_stake         ?? 0), 2),
            'total_volume'      => round((float) ($stats->total_volume      ?? 0), 2),
        ];
    }

    // =========================================================================
    // Chart 1: P&L Over Time (Line Chart)
    // =========================================================================

    /**
     * Build a Chart.js line-chart dataset for daily P&L over the last N days.
     *
     * Returns:
     * [
     *   'labels'   => ['2025-01-01', '2025-01-02', ...],
     *   'datasets' => [
     *     ['label' => 'Daily P&L',       'data' => [12.5, -3.0, ...], ...],
     *     ['label' => 'Cumulative P&L',  'data' => [12.5,  9.5, ...], ...],
     *   ],
     * ]
     *
     * @return array<string, mixed>
     */
    public function getPnlOverTime(
        int  $days = 30,
        ?int $tradingAccountId = null
    ): array {
        $rows = $this->repository->dailyPnl($days, $tradingAccountId);

        // Fill in every date in the range so the chart has no gaps
        $dateRange   = $this->buildDateRange($days);
        $indexedRows = $rows->keyBy('trade_date');

        $labels       = [];
        $dailyPnl     = [];
        $cumulativePnl = [];
        $runningTotal = 0.0;

        foreach ($dateRange as $date) {
            $labels[] = $date;
            $row      = $indexedRows->get($date);
            $dayPnl   = $row ? (float) $row->total_pnl : 0.0;

            $runningTotal  += $dayPnl;
            $dailyPnl[]     = round($dayPnl, 2);
            $cumulativePnl[] = round($runningTotal, 2);
        }

        return [
            'labels'   => $labels,
            'datasets' => [
                [
                    'label'                => 'Daily P&L',
                    'data'                 => $dailyPnl,
                    'borderColor'          => self::COLORS['indigo'] . '1)',
                    'backgroundColor'      => self::COLORS['indigo'] . '0.15)',
                    'pointBackgroundColor' => self::COLORS['indigo'] . '1)',
                    'pointRadius'          => 3,
                    'pointHoverRadius'     => 6,
                    'tension'              => 0.4,
                    'fill'                 => true,
                    'yAxisID'              => 'y',
                ],
                [
                    'label'                => 'Cumulative P&L',
                    'data'                 => $cumulativePnl,
                    'borderColor'          => self::COLORS['emerald'] . '1)',
                    'backgroundColor'      => self::COLORS['emerald'] . '0.05)',
                    'pointBackgroundColor' => self::COLORS['emerald'] . '1)',
                    'pointRadius'          => 2,
                    'pointHoverRadius'     => 5,
                    'tension'              => 0.4,
                    'fill'                 => false,
                    'borderDash'           => [5, 3],
                    'yAxisID'              => 'y',
                ],
            ],
        ];
    }

    // =========================================================================
    // Chart 2: Win Rate by Asset (Doughnut Chart)
    // =========================================================================

    /**
     * Build a Chart.js doughnut dataset showing win rate per traded asset.
     *
     * Returns:
     * [
     *   'labels'   => ['EURUSD', 'GBPUSD', ...],
     *   'datasets' => [['data' => [72.5, 61.0, ...], 'backgroundColor' => [...]]],
     *   'meta'     => [['total' => 40, 'wins' => 29, ...], ...],
     * ]
     *
     * @return array<string, mixed>
     */
    public function getWinRateByAsset(?int $tradingAccountId = null): array
    {
        $rows   = $this->repository->winRateByAsset($tradingAccountId);
        $colors = array_values(self::COLORS);

        $labels          = [];
        $winRates        = [];
        $backgroundColors = [];
        $borderColors    = [];
        $meta            = [];

        foreach ($rows as $index => $row) {
            $colorBase = $colors[$index % count($colors)];

            $labels[]           = $row->symbol;
            $winRates[]         = (float) $row->win_rate;
            $backgroundColors[] = $colorBase . '0.75)';
            $borderColors[]     = $colorBase . '1)';
            $meta[]             = [
                'symbol'   => $row->symbol,
                'total'    => (int)   $row->total,
                'wins'     => (int)   $row->wins,
                'losses'   => (int)   $row->losses,
                'ties'     => (int)   $row->ties,
                'win_rate' => (float) $row->win_rate,
            ];
        }

        return [
            'labels'   => $labels,
            'datasets' => [
                [
                    'label'           => 'Win Rate %',
                    'data'            => $winRates,
                    'backgroundColor' => $backgroundColors,
                    'borderColor'     => $borderColors,
                    'borderWidth'     => 2,
                    'hoverOffset'     => 8,
                ],
            ],
            'meta' => $meta,
        ];
    }

    // =========================================================================
    // Chart 3: Profit by Day of Week (Bar Chart)
    // =========================================================================

    /**
     * Build a Chart.js bar-chart dataset showing total P&L by day of week.
     *
     * Returns:
     * [
     *   'labels'   => ['Monday', 'Tuesday', ...],
     *   'datasets' => [['label' => 'Total P&L', 'data' => [...], ...]],
     * ]
     *
     * @return array<string, mixed>
     */
    public function getProfitByDayOfWeek(?int $tradingAccountId = null): array
    {
        $rows       = $this->repository->profitByDayOfWeek($tradingAccountId);
        $indexedRows = $rows->keyBy('dow_number');

        // Build ordered Mon–Sun labels (skip Sunday index 1 for trading context,
        // but include all 7 days for completeness)
        $orderedDays = [2, 3, 4, 5, 6, 7, 1]; // Mon=2 … Sat=7, Sun=1
        $labels      = [];
        $pnlData     = [];
        $tradeData   = [];
        $bgColors    = [];

        foreach ($orderedDays as $dow) {
            $dayName = self::DAY_ORDER[$dow];
            $row     = $indexedRows->get($dow);
            $pnl     = $row ? (float) $row->total_pnl : 0.0;

            $labels[]    = $dayName;
            $pnlData[]   = round($pnl, 2);
            $tradeData[] = $row ? (int) $row->total_trades : 0;
            $bgColors[]  = $pnl >= 0
                ? self::COLORS['emerald'] . '0.7)'
                : self::COLORS['red']     . '0.7)';
        }

        return [
            'labels'   => $labels,
            'datasets' => [
                [
                    'label'           => 'Total P&L ($)',
                    'data'            => $pnlData,
                    'backgroundColor' => $bgColors,
                    'borderColor'     => array_map(
                        fn ($c) => str_replace('0.7)', '1)', $c),
                        $bgColors
                    ),
                    'borderWidth'     => 1,
                    'borderRadius'    => 6,
                    'yAxisID'         => 'y',
                ],
                [
                    'label'           => 'Trade Count',
                    'data'            => $tradeData,
                    'backgroundColor' => self::COLORS['indigo'] . '0.4)',
                    'borderColor'     => self::COLORS['indigo'] . '1)',
                    'borderWidth'     => 1,
                    'borderRadius'    => 6,
                    'yAxisID'         => 'y1',
                    'type'            => 'line',
                    'tension'         => 0.4,
                    'pointRadius'     => 4,
                    'fill'            => false,
                ],
            ],
        ];
    }

    // =========================================================================
    // Chart 4: Equity Curve (Area Line Chart)
    // =========================================================================

    /**
     * Build a Chart.js line-chart dataset for the cumulative equity curve.
     *
     * @return array<string, mixed>
     */
    public function getEquityCurve(
        ?int $tradingAccountId = null,
        int  $limit = 200
    ): array {
        $rows = $this->repository->equityCurve($tradingAccountId, $limit);

        $labels        = [];
        $cumulativePnl = [];
        $stakeLine     = [];

        foreach ($rows as $index => $row) {
            $labels[]        = $row->closed_at
                ? \Carbon\Carbon::parse($row->closed_at)->format('M d H:i')
                : "Trade #{$index}";
            $cumulativePnl[] = round((float) ($row->cumulative_pnl ?? 0), 2);
            $stakeLine[]     = round((float) ($row->stake_amount   ?? 0), 2);
        }

        return [
            'labels'   => $labels,
            'datasets' => [
                [
                    'label'                => 'Equity Curve',
                    'data'                 => $cumulativePnl,
                    'borderColor'          => self::COLORS['emerald'] . '1)',
                    'backgroundColor'      => self::COLORS['emerald'] . '0.12)',
                    'pointRadius'          => 0,
                    'pointHoverRadius'     => 4,
                    'tension'              => 0.3,
                    'fill'                 => true,
                    'yAxisID'              => 'y',
                ],
                [
                    'label'                => 'Stake Amount',
                    'data'                 => $stakeLine,
                    'borderColor'          => self::COLORS['yellow'] . '0.7)',
                    'backgroundColor'      => 'transparent',
                    'pointRadius'          => 0,
                    'tension'              => 0.2,
                    'fill'                 => false,
                    'borderDash'           => [4, 4],
                    'yAxisID'              => 'y1',
                ],
            ],
        ];
    }

    // =========================================================================
    // Python ML Snapshot data (read-only from analytics_snapshots)
    // =========================================================================

    /**
     * Fetch the latest Python-computed ML snapshot for a given metric.
     * Returns null when Python hasn't run yet.
     *
     * @return array<string, mixed>|null
     */
    public function getMlSnapshot(
        string $metricType,
        ?int   $tradingAccountId = null
    ): ?array {
        $snapshot = $this->repository->latestSnapshot($metricType, $tradingAccountId);

        if ($snapshot === null) {
            return null;
        }

        return [
            'metric_type'    => $snapshot->metric_type,
            'metric_data'    => $snapshot->metric_data,
            'calculated_at'  => $snapshot->calculated_at->toISOString(),
            'age'            => $snapshot->age(),
        ];
    }

    // =========================================================================
    // Full dashboard payload (single call from controller)
    // =========================================================================

    /**
     * Build the complete analytics payload for the dashboard view.
     *
     * @return array<string, mixed>
     */
    public function getDashboardPayload(
        ?int $tradingAccountId = null,
        int  $pnlDays = 30
    ): array {
        return [
            'summary'          => $this->getSummaryStats($tradingAccountId),
            'pnl_over_time'    => $this->getPnlOverTime($pnlDays, $tradingAccountId),
            'win_rate_by_asset' => $this->getWinRateByAsset($tradingAccountId),
            'profit_by_dow'    => $this->getProfitByDayOfWeek($tradingAccountId),
            'equity_curve'     => $this->getEquityCurve($tradingAccountId),
            'ml_win_rate'      => $this->getMlSnapshot('win_rate_by_asset',  $tradingAccountId),
            'ml_daily_pnl'     => $this->getMlSnapshot('daily_pnl',          $tradingAccountId),
            'pnl_days'         => $pnlDays,
            'account_id'       => $tradingAccountId,
            'generated_at'     => now()->toISOString(),
        ];
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Build an ordered array of date strings (Y-m-d) for the last N days.
     *
     * @return array<int, string>
     */
    private function buildDateRange(int $days): array
    {
        $dates = [];
        $start = now()->subDays($days - 1)->startOfDay();

        for ($i = 0; $i < $days; $i++) {
            $dates[] = $start->copy()->addDays($i)->format('Y-m-d');
        }

        return $dates;
    }
}
