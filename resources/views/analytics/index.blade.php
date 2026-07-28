{{-- resources/views/analytics/index.blade.php --}}

@extends('layouts.app')

@section('title', 'Analytics Engine')

@push('head')
    {{-- Chart.js v4 from CDN --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@endpush

@section('content')

{{-- ================================================================
     Page Header + Filters
     ================================================================ --}}
<div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
            <span class="text-brand-400">📈</span> Analytics Engine
        </h1>
        <p class="mt-1 text-sm text-gray-400 font-medium">
            Performance metrics aggregated from your closed trades.
            @if ($mlWinRate || $mlDailyPnl)
                <span class="text-brand-400 font-bold ml-1">
                    + Python ML snapshots available.
                </span>
            @endif
        </p>
    </div>

    {{-- Filter Form --}}
    <form method="GET" action="{{ route('analytics.index') }}"
          class="flex items-center gap-3 flex-wrap">

        {{-- Account filter --}}
        <select name="account_id"
                class="rounded-xl border border-gray-700/60 bg-gray-900/50
                       px-4 py-2 text-sm text-white font-medium focus:border-brand-500
                       focus:outline-none focus:ring-1 focus:ring-brand-500 shadow-inner">
            <option value="">All Accounts</option>
            @foreach ($tradingAccounts as $account)
                <option value="{{ $account->id }}"
                    @selected($selectedAccount == $account->id)>
                    {{ $account->name }}
                </option>
            @endforeach
        </select>

        {{-- Days filter --}}
        <select name="days"
                class="rounded-xl border border-gray-700/60 bg-gray-900/50
                       px-4 py-2 text-sm text-white font-medium focus:border-brand-500
                       focus:outline-none focus:ring-1 focus:ring-brand-500 shadow-inner">
            @foreach ([7, 14, 30, 60, 90, 180, 365] as $d)
                <option value="{{ $d }}" @selected($selectedDays == $d)>
                    Last {{ $d }} days
                </option>
            @endforeach
        </select>

        <button type="submit"
                class="inline-flex items-center justify-center rounded-xl bg-brand-600 px-5 py-2 text-sm
                       font-bold tracking-wide text-white hover:bg-brand-500 transition-all shadow-lg shadow-brand-500/20">
            Apply
        </button>
    </form>
</div>

{{-- ================================================================
     KPI Summary Cards (9 cards) + Goal Velocity widget (col-span-2)
     All sit inside the same responsive grid.
     ================================================================ --}}
<div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-4 gap-5 mb-8">

    @php
        // Calculate Account Balance
        $accBalance = $selectedAccount
            ? ($tradingAccounts->firstWhere('id', $selectedAccount)->balance ?? 0)
            : $tradingAccounts->sum('balance');

        $kpis = [
            [
                'label' => 'Account Balance',
                'value' => '$' . number_format($accBalance, 2),
                'sub'   => $selectedAccount ? 'Selected account' : 'All accounts',
                'color' => 'brand',
                'icon'  => '🏦',
            ],
            [
                'label' => 'Total Trades',
                'value' => number_format($summary['total_trades']),
                'sub'   => $summary['total_wins'] . 'W / '
                         . $summary['total_losses'] . 'L / '
                         . $summary['total_ties'] . 'T',
                'color' => 'brand',
                'icon'  => '🔢',
            ],
            [
                'label' => 'Win Rate',
                'value' => $summary['win_rate'] . '%',
                'sub'   => 'of ' . number_format($summary['total_trades']) . ' trades',
                'color' => $summary['win_rate'] >= 55 ? 'profit'
                         : ($summary['win_rate'] >= 45 ? 'amber' : 'red'),
                'icon'  => '🎯',
            ],
            [
                'label' => 'Total P&L',
                'value' => ($summary['total_pnl'] >= 0 ? '+$' : '-$')
                         . number_format(abs($summary['total_pnl']), 2),
                'sub'   => 'Avg $' . number_format($summary['avg_pnl_per_trade'], 2)
                         . ' / trade',
                'color' => $summary['total_pnl'] >= 0 ? 'profit' : 'red',
                'icon'  => '💰',
            ],
            [
                'label' => 'Total Volume',
                'value' => '$' . number_format($summary['total_volume'], 2),
                'sub'   => 'Avg stake $' . number_format($summary['avg_stake'], 2),
                'color' => 'indigo',
                'icon'  => '📊',
            ],
            [
                'label' => 'Best Trade',
                'value' => '+$' . number_format($summary['best_trade'], 2),
                'sub'   => 'Single trade high',
                'color' => 'profit',
                'icon'  => '🏆',
            ],
            [
                'label' => 'Worst Trade',
                'value' => '-$' . number_format(abs($summary['worst_trade']), 2),
                'sub'   => 'Single trade low',
                'color' => 'red',
                'icon'  => '📉',
            ],
            [
                'label' => 'Avg P&L / Trade',
                'value' => ($summary['avg_pnl_per_trade'] >= 0 ? '+$' : '-$')
                         . number_format(abs($summary['avg_pnl_per_trade']), 2),
                'sub'   => 'Expected value',
                'color' => $summary['avg_pnl_per_trade'] >= 0 ? 'profit' : 'red',
                'icon'  => '⚖️',
            ],
            [
                'label' => 'Period',
                'value' => $selectedDays . ' days',
                'sub'   => now()->subDays($selectedDays)->format('M d') . ' – Today',
                'color' => 'purple',
                'icon'  => '📅',
            ],
        ];

        $colorMap = [
            'brand'   => ['border' => 'border-brand-500/30',   'text' => 'text-brand-400',   'bg' => 'from-brand-500/10',   'ring' => 'ring-brand-500/20'],
            'profit'  => ['border' => 'border-profit/30',      'text' => 'text-profit',      'bg' => 'from-profit/10',      'ring' => 'ring-profit/20'],
            'red'     => ['border' => 'border-red-500/30',     'text' => 'text-red-400',     'bg' => 'from-red-500/10',     'ring' => 'ring-red-500/20'],
            'amber'   => ['border' => 'border-amber-500/30',   'text' => 'text-amber-400',   'bg' => 'from-amber-500/10',   'ring' => 'ring-amber-500/20'],
            'indigo'  => ['border' => 'border-indigo-500/30',  'text' => 'text-indigo-400',  'bg' => 'from-indigo-500/10',  'ring' => 'ring-indigo-500/20'],
            'purple'  => ['border' => 'border-fuchsia-500/30', 'text' => 'text-fuchsia-400', 'bg' => 'from-fuchsia-500/10', 'ring' => 'ring-fuchsia-500/20'],
        ];
    @endphp

    {{-- ── The 9 existing KPI stat cards ──────────────────────────── --}}
    @foreach ($kpis as $kpi)
        @php $c = $colorMap[$kpi['color']] ?? $colorMap['indigo']; @endphp
        <div class="relative rounded-2xl border {{ $c['border'] }}
                    bg-gray-800/40 backdrop-blur-md px-5 py-5 overflow-hidden
                    shadow-lg shadow-black/20 ring-1 ring-inset {{ $c['ring'] }}">
            <div class="absolute inset-0 bg-gradient-to-br {{ $c['bg'] }}
                        to-transparent pointer-events-none opacity-50"></div>
            <div class="relative">
                <p class="text-[11px] font-bold uppercase tracking-widest text-gray-400 flex items-center gap-1.5">
                    <span>{{ $kpi['icon'] }}</span>
                    {{ $kpi['label'] }}
                </p>
                <p class="mt-2 text-2xl font-bold {{ $c['text'] }} font-mono tracking-tight">
                    {{ $kpi['value'] }}
                </p>
                <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-gray-500">{{ $kpi['sub'] }}</p>
            </div>
        </div>
    @endforeach

    {{-- ================================================================
         GOAL VELOCITY WIDGET
         Spans 2 columns so it is wider than a single stat card.
         ================================================================ --}}
    @if ($goalVelocity !== null)
        @php
            $gvProgress  = $goalVelocity['progress_pct'];
            $gvEta       = $goalVelocity['eta_days'];
            $gvWinRate   = $goalVelocity['win_rate_period'];
            $gvAvgPnl    = $goalVelocity['avg_daily_pnl'];
            $gvImpact    = $goalVelocity['eta_impact'];
            $gvDays      = $goalVelocity['days'];
            $gvRemaining = $goalVelocity['remaining'];
            $gvTarget    = $goalVelocity['target_amount'];
            $gvCurrent   = $goalVelocity['current_balance'];

            // SVG semicircle arc — perimeter ≈ 204 px
            $gvArcTotal = 204;
            $gvArcFill  = ($gvProgress / 100) * $gvArcTotal;

            // Gauge and bar colour tiers
            $gvGaugeStroke = match(true) {
                $gvProgress >= 100 => 'rgba(16,185,129,1)',   // profit (#10b981)
                $gvProgress >= 66  => 'rgba(14,165,233,1)',   // brand-500 (#0ea5e9)
                $gvProgress >= 33  => 'rgba(99,102,241,1)',   // indigo-500
                default            => 'rgba(245,158,11,1)',   // amber-500
            };

            $gvBarColor = match(true) {
                $gvProgress >= 100 => 'bg-profit',
                $gvProgress >= 66  => 'bg-brand-500',
                $gvProgress >= 33  => 'bg-indigo-500',
                default            => 'bg-amber-500',
            };

            $gvBorderColor = match(true) {
                $gvProgress >= 100 => 'border-profit/40',
                $gvProgress >= 66  => 'border-brand-500/40',
                $gvProgress >= 33  => 'border-indigo-500/40',
                default            => 'border-amber-500/40',
            };

            // Win-rate impact text colour
            $gvImpactColor = match(true) {
                $gvWinRate >= 60 => 'text-profit',
                $gvWinRate >= 50 => 'text-brand-400',
                $gvWinRate >= 40 => 'text-amber-400',
                default          => 'text-red-400',
            };

            // ETA badge colour
            $gvEtaColor = match(true) {
                $gvEta === null => 'text-gray-500',
                $gvEta <= 7    => 'text-profit',
                $gvEta <= 30   => 'text-brand-400',
                default        => 'text-amber-400',
            };
        @endphp

        {{-- col-span-2 so widget spans two of the four columns --}}
        <div class="col-span-2 relative rounded-2xl border {{ $gvBorderColor }}
                    bg-gray-800/40 backdrop-blur-md overflow-hidden shadow-lg shadow-black/20
                    ring-1 ring-inset ring-white/5 flex flex-col">

            {{-- Subtle gradient --}}
            <div class="absolute inset-0 bg-gradient-to-br from-brand-500/5
                        to-transparent pointer-events-none"></div>

            <div class="relative px-5 py-5 flex flex-1 items-stretch gap-6">

                {{-- Left: SVG Radial Arc Gauge --}}
                <div class="flex flex-col items-center justify-center shrink-0">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-gray-400 mb-2">
                        Goal Progress
                    </p>
                    <svg width="130" height="82" viewBox="0 0 160 100"
                         aria-label="Goal progress gauge: {{ $gvProgress }}%">
                        {{-- Background arc --}}
                        <path d="M 15 90 A 65 65 0 0 1 145 90"
                              fill="none"
                              stroke="#374151"
                              stroke-width="14"
                              stroke-linecap="round"/>
                        {{-- Progress arc --}}
                        <path d="M 15 90 A 65 65 0 0 1 145 90"
                              fill="none"
                              stroke="{{ $gvGaugeStroke }}"
                              stroke-width="14"
                              stroke-linecap="round"
                              stroke-dasharray="{{ $gvArcFill }} {{ $gvArcTotal }}"
                              stroke-dashoffset="0"
                              style="filter: drop-shadow(0 0 6px {{ str_replace('1)', '0.3)', $gvGaugeStroke) }});"/>
                        {{-- Centre label --}}
                        <text x="80" y="83"
                              text-anchor="middle"
                              font-size="20"
                              font-weight="800"
                              fill="{{ $gvGaugeStroke }}"
                              font-family="monospace">
                            {{ $gvProgress }}%
                        </text>
                    </svg>
                    <p class="text-[10px] font-bold text-gray-500 font-mono tracking-widest text-center mt-1">
                        ${{ number_format($gvCurrent, 2) }}
                        <span class="text-gray-700 mx-0.5">/</span>
                        ${{ number_format($gvTarget, 2) }}
                    </p>
                </div>

                {{-- Vertical divider --}}
                <div class="w-px bg-gray-700/50 self-stretch shrink-0"></div>

                {{-- Right: Velocity metrics --}}
                <div class="flex-1 flex flex-col justify-between gap-3 min-w-0">

                    <p class="text-[11px] font-bold uppercase tracking-widest text-gray-400 flex items-center">
                        🔭 Goal Velocity
                        <span class="text-[9px] text-gray-500 font-bold bg-gray-900/50 px-2 py-0.5 rounded ml-2 border border-gray-700/50 shadow-inner">
                            {{ $gvDays }}-DAY WINDOW
                        </span>
                    </p>

                    {{-- Three stat mini-cards --}}
                    <div class="grid grid-cols-3 gap-3">

                        {{-- ETA --}}
                        <div class="rounded-xl bg-gray-900/50 border border-gray-700/50
                                    px-3 py-2.5 text-center shadow-inner">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">ETA</p>
                            <p class="text-base font-bold font-mono mt-1 {{ $gvEtaColor }}">
                                @if ($gvProgress >= 100)
                                    Done 🏆
                                @elseif ($gvEta !== null)
                                    {{ $gvEta }}d
                                @else
                                    N/A
                                @endif
                            </p>
                        </div>

                        {{-- Win rate for this period --}}
                        <div class="rounded-xl bg-gray-900/50 border border-gray-700/50
                                    px-3 py-2.5 text-center shadow-inner">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Win Rate</p>
                            <p class="text-base font-bold font-mono mt-1
                                      {{ $gvImpactColor }}">
                                {{ $gvWinRate }}%
                            </p>
                        </div>

                        {{-- Avg daily P&L --}}
                        <div class="rounded-xl bg-gray-900/50 border border-gray-700/50
                                    px-3 py-2.5 text-center shadow-inner">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Daily P&L</p>
                            <p class="text-base font-bold font-mono mt-1 tracking-tight
                                      {{ $gvAvgPnl >= 0 ? 'text-profit' : 'text-red-400' }}">
                                {{ $gvAvgPnl >= 0 ? '+$' : '-$' }}{{ number_format(abs($gvAvgPnl), 2) }}
                            </p>
                        </div>
                    </div>

                    {{-- Win rate impact description --}}
                    <div class="rounded-xl border border-gray-700/50
                                bg-gray-900/40 px-4 py-2.5 shadow-inner flex items-center justify-between">
                        <div class="text-xs {{ $gvImpactColor }} font-medium">
                            <span class="font-bold tracking-wide">Impact:</span>
                            {{ $gvImpact }}
                        </div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-gray-500">
                            Remaining:
                            <span class="font-mono text-gray-300 ml-1">
                                ${{ number_format($gvRemaining, 2) }}
                            </span>
                        </div>
                    </div>

                    {{-- Thin progress bar --}}
                    <div class="w-full bg-gray-900 rounded-full h-1.5 overflow-hidden shadow-inner border border-gray-700/50">
                        <div class="h-full rounded-full {{ $gvBarColor }}
                                    transition-all duration-1000 ease-out"
                             style="width: {{ min($gvProgress, 100) }}%">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer: manage link --}}
            <div class="relative border-t border-gray-700/50 px-5 py-2.5 bg-gray-900/40
                        flex items-center justify-between mt-auto">
                <p class="text-[10px] font-semibold tracking-wider text-gray-500 uppercase">
                    Updated from account balances · {{ $selectedDays }}-day P&L window
                </p>
                <a href="{{ route('isre.index') }}"
                   class="text-[10px] font-bold uppercase tracking-widest text-brand-400 hover:text-brand-300
                          transition-colors inline-flex items-center gap-1.5 bg-brand-500/10 px-2 py-1 rounded border border-brand-500/20">
                    Manage Goal
                    <svg class="h-3 w-3" fill="none" stroke="currentColor"
                         stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>
    @endif
    {{-- END GOAL VELOCITY WIDGET --}}

</div>
{{-- END KPI grid --}}

{{-- ================================================================
     Python ML Snapshots Banner (shown only when data exists)
     ================================================================ --}}
@if ($mlWinRate || $mlDailyPnl)
    <div class="mb-8 rounded-2xl border border-brand-500/30
                bg-gray-800/40 backdrop-blur-md px-6 py-5 shadow-lg shadow-black/20">
        <p class="text-[11px] font-bold uppercase tracking-widest
                  text-brand-400 mb-4 flex items-center gap-2">
            <span class="text-brand-400">🤖</span> Python ML Snapshots
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
            @if ($mlWinRate)
                <div class="bg-gray-900/50 border border-gray-700/50 rounded-xl p-4 shadow-inner">
                    <p class="text-xs font-bold uppercase tracking-widest text-gray-400 flex items-center justify-between">
                        Win Rate Analysis
                        <span class="text-[10px] text-gray-500 font-semibold bg-gray-800 px-2 py-0.5 rounded border border-gray-700">
                            {{ $mlWinRate['age'] }}
                        </span>
                    </p>
                    <pre class="mt-3 text-[11px] text-brand-300 font-mono leading-relaxed
                                bg-gray-900/80 rounded-lg px-4 py-3 border border-gray-700/50 shadow-inner
                                overflow-x-auto max-h-32 custom-scrollbar">{{ json_encode($mlWinRate['metric_data'], JSON_PRETTY_PRINT) }}</pre>
                </div>
            @endif
            @if ($mlDailyPnl)
                <div class="bg-gray-900/50 border border-gray-700/50 rounded-xl p-4 shadow-inner">
                    <p class="text-xs font-bold uppercase tracking-widest text-gray-400 flex items-center justify-between">
                        Daily P&L Model
                        <span class="text-[10px] text-gray-500 font-semibold bg-gray-800 px-2 py-0.5 rounded border border-gray-700">
                            {{ $mlDailyPnl['age'] }}
                        </span>
                    </p>
                    <pre class="mt-3 text-[11px] text-brand-300 font-mono leading-relaxed
                                bg-gray-900/80 rounded-lg px-4 py-3 border border-gray-700/50 shadow-inner
                                overflow-x-auto max-h-32 custom-scrollbar">{{ json_encode($mlDailyPnl['metric_data'], JSON_PRETTY_PRINT) }}</pre>
                </div>
            @endif
        </div>
    </div>
@endif

{{-- ================================================================
     Chart Grid — Row 1: PnL Line + Doughnut
     ================================================================ --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">

    {{-- Chart 1: Daily PnL Over Time (Line) — 2/3 width --}}
    <div class="xl:col-span-2 rounded-2xl border border-gray-700/60
                bg-gray-800/40 backdrop-blur-md p-6 shadow-lg shadow-black/20">
        <div class="flex items-center justify-between mb-5 border-b border-gray-700/50 pb-4">
            <div>
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <span class="text-brand-400">📉</span> P&L Over Time
                </h2>
                <p class="text-xs font-medium text-gray-400 mt-1">
                    Daily & cumulative profit/loss tracking
                </p>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-gray-500 bg-gray-900/50 px-3 py-1 rounded-lg border border-gray-700/50 shadow-inner">
                Last {{ $selectedDays }} days
            </span>
        </div>
        <div class="relative" style="height: 300px;">
            <canvas id="chartPnlOverTime"></canvas>
        </div>
    </div>

    {{-- Chart 2: Win Rate by Asset (Doughnut) — 1/3 width --}}
    <div class="rounded-2xl border border-gray-700/60
                bg-gray-800/40 backdrop-blur-md p-6 shadow-lg shadow-black/20">
        <div class="mb-5 border-b border-gray-700/50 pb-4">
            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                <span class="text-brand-400">🎯</span> Win Rate by Asset
            </h2>
            <p class="text-xs font-medium text-gray-400 mt-1">
                Win percentage per traded instrument
            </p>
        </div>
        <div class="relative" style="height: 220px;">
            <canvas id="chartWinRateByAsset"></canvas>
        </div>
        {{-- Custom legend --}}
        <div id="winRateLegend"
             class="mt-5 space-y-1.5 max-h-32 overflow-y-auto custom-scrollbar text-xs">
        </div>
    </div>
</div>

{{-- ================================================================
     Chart Grid — Row 2: Day of Week Bar + Equity Curve
     ================================================================ --}}
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">

    {{-- Chart 3: Profit by Day of Week (Bar + Line combo) --}}
    <div class="rounded-2xl border border-gray-700/60
                bg-gray-800/40 backdrop-blur-md p-6 shadow-lg shadow-black/20">
        <div class="flex items-center justify-between mb-5 border-b border-gray-700/50 pb-4">
            <div>
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <span class="text-brand-400">📅</span> Profit by Day of Week
                </h2>
                <p class="text-xs font-medium text-gray-400 mt-1">
                    Which days generate the most profit?
                </p>
            </div>
        </div>
        <div class="relative" style="height: 280px;">
            <canvas id="chartProfitByDow"></canvas>
        </div>
    </div>

    {{-- Chart 4: Equity Curve (Area Line) --}}
    <div class="rounded-2xl border border-gray-700/60
                bg-gray-800/40 backdrop-blur-md p-6 shadow-lg shadow-black/20">
        <div class="flex items-center justify-between mb-5 border-b border-gray-700/50 pb-4">
            <div>
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <span class="text-brand-400">📈</span> Equity Curve
                </h2>
                <p class="text-xs font-medium text-gray-400 mt-1">
                    Cumulative P&L vs active stake amounts
                </p>
            </div>
        </div>
        <div class="relative" style="height: 280px;">
            <canvas id="chartEquityCurve"></canvas>
        </div>
    </div>
</div>

{{-- ================================================================
     No-data state — shown when there are zero trades
     ================================================================ --}}
@if ($summary['total_trades'] === 0)
    <div class="mt-6 rounded-2xl border border-dashed border-gray-600/50
                bg-gray-800/20 backdrop-blur-md px-6 py-20 text-center shadow-lg shadow-black/10">
        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-900/50 border border-gray-700/50 shadow-inner mx-auto mb-4">
            <svg class="h-8 w-8 text-gray-500"
                 fill="none" stroke="currentColor"
                 stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0
                         002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0
                         012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2
                         2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2
                         0 01-2-2z"/>
            </svg>
        </div>
        <p class="text-gray-300 font-bold tracking-wide">
            No closed trades found for this period.
        </p>
        <p class="text-gray-500 text-sm mt-2 font-medium">
            Charts will populate automatically once trades are executed and closed.
        </p>
    </div>
@endif

<style>
    /* Custom Scrollbar for ML & Legend */
    .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #374151; border-radius: 20px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background-color: #4b5563; }
</style>

{{-- ================================================================
     Chart.js Initialisation Scripts
     ================================================================ --}}
<script>
(function () {
    'use strict';

    // ── Shared Chart.js defaults ──────────────────────────────────────
    Chart.defaults.color       = '#9ca3af';  // gray-400
    Chart.defaults.borderColor = '#374151';  // gray-700
    Chart.defaults.font.family = "'Inter', 'ui-sans-serif', system-ui, sans-serif";
    Chart.defaults.font.size   = 11;

    const gridColor   = 'rgba(55, 65, 81, 0.5)'; // gray-700 with opacity
    const tooltipBase = {
        backgroundColor : 'rgba(17, 24, 39, 0.95)', // gray-900
        borderColor     : 'rgba(55, 65, 81, 1)',    // gray-700
        borderWidth     : 1,
        titleColor      : '#f9fafb',
        bodyColor       : '#d1d5db',
        padding         : 12,
        cornerRadius    : 8,
        displayColors   : true,
        titleFont       : { size: 13, weight: 'bold' },
        bodyFont        : { size: 12 }
    };

    // ── Raw data injected from Laravel ────────────────────────────────
    const pnlData    = {!! $charts['pnl_over_time']    !!};
    const winData    = {!! $charts['win_rate_by_asset'] !!};
    const dowData    = {!! $charts['profit_by_dow']     !!};
    const equityData = {!! $charts['equity_curve']      !!};

    // ─────────────────────────────────────────────────────────────────
    // Chart 1 — P&L Over Time (Line)
    // ─────────────────────────────────────────────────────────────────
    const ctxPnl = document.getElementById('chartPnlOverTime');
    if (ctxPnl && pnlData.labels.length > 0) {
        new Chart(ctxPnl, {
            type: 'line',
            data: pnlData,
            options: {
                responsive         : true,
                maintainAspectRatio: false,
                interaction        : { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        labels: {
                            boxWidth  : 12,
                            boxHeight : 2,
                            padding   : 16,
                            font: { weight: 'bold' }
                        },
                    },
                    tooltip: {
                        ...tooltipBase,
                        callbacks: {
                            label(ctx) {
                                const val    = ctx.parsed.y;
                                const prefix = val >= 0 ? '+$' : '-$';
                                return ` ${ctx.dataset.label}: ${prefix}${Math.abs(val).toFixed(2)}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid : { color: gridColor },
                        ticks: { maxTicksLimit: 10, maxRotation: 0, font: { weight: '500' } },
                    },
                    y: {
                        position: 'left',
                        grid    : { color: gridColor },
                        ticks   : {
                            font: { weight: 'bold', family: 'monospace' },
                            callback: v => (v >= 0 ? '+$' : '-$') + Math.abs(v).toFixed(0),
                        },
                    },
                },
            },
        });
    } else if (ctxPnl) {
        renderNoDataOverlay(ctxPnl, 'No P&L data for this period');
    }

    // ─────────────────────────────────────────────────────────────────
    // Chart 2 — Win Rate by Asset (Doughnut)
    // ─────────────────────────────────────────────────────────────────
    const ctxWin = document.getElementById('chartWinRateByAsset');
    if (ctxWin && winData.labels.length > 0) {
        new Chart(ctxWin, {
            type: 'doughnut',
            data: winData,
            options: {
                responsive         : true,
                maintainAspectRatio: false,
                cutout             : '70%',
                plugins: {
                    legend : { display: false },
                    tooltip: {
                        ...tooltipBase,
                        callbacks: {
                            label(ctx) {
                                const meta = winData.meta[ctx.dataIndex];
                                return [
                                    ` Win Rate: ${ctx.parsed.toFixed(1)}%`,
                                    ` Trades: ${meta.total} (${meta.wins}W / ${meta.losses}L)`,
                                ];
                            },
                        },
                    },
                },
            },
        });

        // Build custom HTML legend beneath the canvas
        const legend = document.getElementById('winRateLegend');
        winData.meta.forEach((m, i) => {
            const color = winData.datasets[0].backgroundColor[i];
            const row   = document.createElement('div');
            row.className = 'flex items-center justify-between gap-3 bg-gray-900/40 rounded-lg px-3 py-2 border border-gray-700/50 shadow-inner';
            row.innerHTML = `
                <div class="flex items-center gap-2 truncate">
                    <span class="w-3 h-3 rounded-full shrink-0 shadow-inner border border-white/10"
                          style="background:${color}"></span>
                    <span class="text-gray-300 font-bold tracking-wide truncate text-[11px] uppercase">${m.symbol}</span>
                </div>
                <span class="font-mono font-bold ${m.win_rate >= 50 ? 'text-profit' : 'text-red-400'} shrink-0 text-[11px]">
                    ${m.win_rate.toFixed(1)}%
                </span>
            `;
            legend.appendChild(row);
        });
    } else if (ctxWin) {
        renderNoDataOverlay(ctxWin, 'No asset data yet');
    }

    // ─────────────────────────────────────────────────────────────────
    // Chart 3 — Profit by Day of Week (Bar + Line combo)
    // ─────────────────────────────────────────────────────────────────
    const ctxDow = document.getElementById('chartProfitByDow');
    if (ctxDow && dowData.labels.length > 0) {
        new Chart(ctxDow, {
            type: 'bar',
            data: dowData,
            options: {
                responsive         : true,
                maintainAspectRatio: false,
                interaction        : { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        labels: { boxWidth: 12, boxHeight: 2, padding: 16, font: { weight: 'bold' } },
                    },
                    tooltip: {
                        ...tooltipBase,
                        callbacks: {
                            label(ctx) {
                                if (ctx.dataset.yAxisID === 'y') {
                                    const v = ctx.parsed.y;
                                    return ` P&L: ${v >= 0 ? '+$' : '-$'}${Math.abs(v).toFixed(2)}`;
                                }
                                return ` Trades: ${ctx.parsed.y}`;
                            },
                        },
                    },
                },
                scales: {
                    x: { grid: { color: gridColor }, ticks: { font: { weight: 'bold', uppercase: true } } },
                    y: {
                        position: 'left',
                        grid    : { color: gridColor },
                        ticks   : {
                            font: { weight: 'bold', family: 'monospace' },
                            callback: v => (v >= 0 ? '+$' : '-$') + Math.abs(v).toFixed(0),
                        },
                    },
                    y1: {
                        position : 'right',
                        grid     : { drawOnChartArea: false },
                        ticks    : { font: { weight: 'bold' }, callback: v => v + 't' },
                    },
                },
            },
        });
    } else if (ctxDow) {
        renderNoDataOverlay(ctxDow, 'No day-of-week data yet');
    }

    // ─────────────────────────────────────────────────────────────────
    // Chart 4 — Equity Curve (Area Line)
    // ─────────────────────────────────────────────────────────────────
    const ctxEq = document.getElementById('chartEquityCurve');
    if (ctxEq && equityData.labels.length > 0) {
        new Chart(ctxEq, {
            type: 'line',
            data: equityData,
            options: {
                responsive         : true,
                maintainAspectRatio: false,
                interaction        : { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        labels: { boxWidth: 12, boxHeight: 2, padding: 16, font: { weight: 'bold' } },
                    },
                    tooltip: {
                        ...tooltipBase,
                        callbacks: {
                            label(ctx) {
                                const v = ctx.parsed.y;
                                if (ctx.dataset.yAxisID === 'y') {
                                    return ` Equity: ${v >= 0 ? '+$' : '-$'}${Math.abs(v).toFixed(2)}`;
                                }
                                return ` Stake: $${Math.abs(v).toFixed(2)}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid : { color: gridColor },
                        ticks: { maxTicksLimit: 10, maxRotation: 0, font: { weight: '500' } },
                    },
                    y: {
                        position: 'left',
                        grid    : { color: gridColor },
                        ticks   : {
                            font: { weight: 'bold', family: 'monospace' },
                            callback: v => (v >= 0 ? '+$' : '-$') + Math.abs(v).toFixed(0),
                        },
                    },
                    y1: {
                        position: 'right',
                        grid    : { drawOnChartArea: false },
                        ticks   : { font: { weight: 'bold', family: 'monospace' }, callback: v => '$' + v.toFixed(0) },
                    },
                },
            },
        });
    } else if (ctxEq) {
        renderNoDataOverlay(ctxEq, 'Not enough trades for equity curve');
    }

    // ─────────────────────────────────────────────────────────────────
    // Helper — draw a "no data" placeholder on an empty canvas
    // ─────────────────────────────────────────────────────────────────
    function renderNoDataOverlay(canvas, message) {
        const ctx = canvas.getContext('2d');
        const w   = canvas.parentElement.offsetWidth  || 400;
        const h   = canvas.parentElement.offsetHeight || 260;
        canvas.width  = w;
        canvas.height = h;

        // Dark glassmorphism fill for empty canvas
        ctx.fillStyle    = 'rgba(31, 41, 55, 0.4)';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle    = '#9ca3af'; // gray-400
        ctx.font         = 'bold 12px Inter, ui-sans-serif, system-ui, sans-serif';
        ctx.textAlign    = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(message, w / 2, h / 2);
    }

})();
</script>

@endsection
