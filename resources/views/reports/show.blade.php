{{-- resources/views/reports/show.blade.php --}}

@extends('layouts.app')

@section('title', 'Report: ' . $report['start_date'] . ' – ' . $report['end_date'])

@section('content')

{{-- ================================================================
     Header + Breadcrumb
     ================================================================ --}}
<div class="mb-8">
    <nav class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-3">
        <a href="{{ route('reports.index') }}" class="hover:text-brand-400 transition-colors">Reports</a>
        <span>/</span>
        <span class="text-slate-300">
            {{ $report['start_date'] }} – {{ $report['end_date'] }}
        </span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span class="text-brand-400 drop-shadow-[0_0_10px_rgba(14,165,233,0.4)]">📊</span>
                Performance Report
            </h1>
            <p class="mt-2 text-sm font-medium text-slate-400">
                <span class="font-mono text-slate-300 font-bold">{{ $report['start_date'] }}</span>
                <span class="text-slate-600 mx-1">→</span>
                <span class="font-mono text-slate-300 font-bold">{{ $report['end_date'] }}</span>
                <span class="text-slate-600 mx-2">·</span>
                Generated {{ $report['generated_at'] }}
            </p>
        </div>

        {{-- Back to form --}}
        <a href="{{ route('reports.index') }}"
           class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-slate-400
                  hover:text-brand-400 transition-colors shrink-0 bg-gray-800/60 border border-gray-700/50 px-4 py-2.5 rounded-xl shadow-inner">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            New Report
        </a>
    </div>
</div>

{{-- ================================================================
     KPI Summary Cards (5 cards)
     ================================================================ --}}
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-5 mb-8">

    @php
        $netPnl      = $report['net_pnl'] ?? 0;
        $pnlPositive = $netPnl >= 0;

        // SMART FALLBACK: If controller didn't pass account balance, query the DB directly to prevent $0.00
        $accountBalance = $payload['account_balance'] ?? $report['account_balance'] ?? $report['current_balance'] ?? 0;

        if ($accountBalance == 0 && class_exists('\App\Models\TradingAccount')) {
            $reqAccountId = request('account_id') ?? $report['account_id'] ?? null;
            if ($reqAccountId) {
                $accountBalance = \App\Models\TradingAccount::where('id', $reqAccountId)->value('balance') ?? 0;
            } else {
                $accountBalance = \App\Models\TradingAccount::sum('balance') ?? 0;
            }
        }

        $kpis = [
            [
                'label' => 'Total Balance',
                'value' => '$' . number_format((float) $accountBalance, 2),
                'sub'   => 'Live connected broker total',
                'icon'  => '💰',
                'color' => 'brand',
            ],
            [
                'label' => 'Total Trades',
                'value' => number_format($report['total_trades'] ?? 0),
                'sub'   => ($report['total_wins'] ?? 0) . 'W · ' . ($report['total_losses'] ?? 0) . 'L · ' . ($report['total_ties'] ?? 0) . 'T',
                'icon'  => '🔢',
                'color' => 'brand',
            ],
            [
                'label' => 'Win Rate',
                'value' => ($report['win_rate'] ?? 0) . '%',
                'sub'   => ($report['total_trades'] ?? 0) > 0 ? ($report['total_wins'] ?? 0) . ' wins total' : 'No trades',
                'icon'  => '🎯',
                'color' => ($report['win_rate'] ?? 0) >= 55 ? 'profit' : (($report['win_rate'] ?? 0) >= 45 ? 'amber' : 'red'),
            ],
            [
                'label' => 'Total Volume',
                'value' => '$' . number_format($report['total_stake'] ?? 0, 2),
                'sub'   => 'Sum of all stakes',
                'icon'  => '💼',
                'color' => 'indigo',
            ],
            [
                'label' => 'Net P&L',
                'value' => ($pnlPositive ? '+$' : '-$') . number_format(abs($netPnl), 2),
                'sub'   => 'Best: +$' . number_format($report['best_trade'] ?? 0, 2),
                'icon'  => $pnlPositive ? '📈' : '📉',
                'color' => $pnlPositive ? 'profit' : 'red',
            ],
        ];

        $colorMap = [
            'brand'   => ['border' => 'border-brand-500/30',   'text' => 'text-brand-400',   'bg' => 'from-brand-500/10',   'icon_bg' => 'bg-brand-500/20',   'shadow' => 'shadow-brand-500/20'],
            'profit'  => ['border' => 'border-profit/30',      'text' => 'text-profit',      'bg' => 'from-profit/10',      'icon_bg' => 'bg-profit/20',      'shadow' => 'shadow-profit/20'],
            'red'     => ['border' => 'border-red-500/30',     'text' => 'text-red-400',     'bg' => 'from-red-500/10',     'icon_bg' => 'bg-red-500/20',     'shadow' => 'shadow-red-500/20'],
            'amber'   => ['border' => 'border-amber-500/30',   'text' => 'text-amber-400',   'bg' => 'from-amber-500/10',   'icon_bg' => 'bg-amber-500/20',   'shadow' => 'shadow-amber-500/20'],
            'indigo'  => ['border' => 'border-indigo-500/30',  'text' => 'text-indigo-400',  'bg' => 'from-indigo-500/10',  'icon_bg' => 'bg-indigo-500/20',  'shadow' => 'shadow-indigo-500/20'],
        ];
    @endphp

    @foreach ($kpis as $kpi)
        @php $c = $colorMap[$kpi['color']] ?? $colorMap['brand']; @endphp
        <div class="relative rounded-2xl overflow-hidden border {{ $c['border'] }} bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20">
            <div class="absolute inset-0 bg-gradient-to-br {{ $c['bg'] }} to-transparent pointer-events-none opacity-80"></div>
            <div class="relative px-6 py-6 flex flex-col h-full justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">{{ $kpi['label'] }}</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $c['icon_bg'] }} text-xl shadow-inner {{ $c['shadow'] }}">
                            {{ $kpi['icon'] }}
                        </span>
                    </div>
                    <p class="text-2xl font-bold font-mono tracking-tight {{ $c['text'] }}">
                        {{ $kpi['value'] }}
                    </p>
                </div>
                <div class="mt-5 pt-4 border-t border-gray-700/60">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">{{ $kpi['sub'] }}</p>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- ================================================================
     Action Bar — Export CSV + Print PDF
     ================================================================ --}}
<div class="mb-8 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-700/60
            bg-gray-800/40 backdrop-blur-md px-6 py-5 shadow-lg shadow-black/20">

    <p class="text-sm font-bold text-white mr-3 tracking-wide flex items-center gap-2">
        <span class="text-brand-400">📤</span> Export this report:
    </p>

    {{-- CSV Export --}}
    <a href="{{ route('reports.csv', [
            'start_date' => $report['start_date'],
            'end_date'   => $report['end_date'],
        ]) }}"
       class="inline-flex items-center gap-2 rounded-xl
              border border-profit/40 bg-profit/10
              px-5 py-2.5 text-[10px] font-bold uppercase tracking-widest text-profit
              hover:bg-profit/20 transition-all shadow-inner">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
        </svg>
        Export CSV
    </a>

    {{-- Print / Save PDF --}}
    <a href="{{ route('reports.print', [
            'start_date' => $report['start_date'],
            'end_date'   => $report['end_date'],
        ]) }}"
       target="_blank"
       class="inline-flex items-center gap-2 rounded-xl
              border border-brand-500/40 bg-brand-500/10
              px-5 py-2.5 text-[10px] font-bold uppercase tracking-widest text-brand-400
              hover:bg-brand-500/20 transition-all shadow-inner">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
        </svg>
        Print / Save PDF
    </a>

    <p class="ml-auto text-[10px] font-bold uppercase tracking-widest text-slate-500 bg-gray-900/50 px-3 py-1.5 rounded-lg border border-gray-700/50 shadow-inner">
        {{ $report['total_trades'] ?? 0 }} trade{{ ($report['total_trades'] ?? 0) !== 1 ? 's' : '' }} in range
    </p>
</div>

{{-- ================================================================
     Trade Data Table
     ================================================================ --}}
<div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">

    <div class="flex items-center justify-between border-b border-gray-700/50 px-6 py-5 bg-gray-900/40">
        <h2 class="text-base font-bold text-white flex items-center gap-2 tracking-wide">
            <span class="text-brand-400">📋</span> Trade Detail
        </h2>
        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500 bg-gray-900/50 px-3 py-1.5 rounded-lg border border-gray-700/50 shadow-inner font-mono">
            {{ $report['total_trades'] ?? 0 }} records
        </span>
    </div>

    @if (empty($report['trades']) || (is_object($report['trades']) && $report['trades']->isEmpty()))
        <div class="flex flex-col items-center justify-center py-24 text-center">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-900/50 border border-gray-700/50 shadow-inner mb-4">
                <svg class="h-8 w-8 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <p class="text-slate-300 font-bold tracking-wide">
                No completed trades in this date range.
            </p>
            <p class="text-slate-500 text-sm mt-2 font-medium">
                Try expanding the date range or checking a different period.
            </p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50 text-sm">
                <thead>
                    <tr class="bg-gray-900/60">
                        <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Date</th>
                        <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Asset</th>
                        <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-widest text-slate-400">Direction</th>
                        <th class="px-6 py-4 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">Stake</th>
                        <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-widest text-slate-400">Payout</th>
                        <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-widest text-slate-400">MTG Step</th>
                        <th class="px-6 py-4 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">P&L</th>
                        <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-widest text-slate-400">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @foreach ($report['trades'] as $trade)
                        @php
                            // Base Properties
                            $pl          = isset($trade->profit_loss) ? (float) $trade->profit_loss : 0.0;
                            $stakeAmount = $trade->stake_amount ?? 0;
                            $asset       = $trade->asset ?? '—';
                            $closedAt    = $trade->closed_at ?? null;

                            // Status processing
                            $statusRaw   = $trade->status ?? 'unknown';
                            $statusStr   = $statusRaw instanceof \App\Enums\TradeStatus ? $statusRaw->value : strtolower($statusRaw);
                            $isWon       = $statusStr === 'won';
                            $isLost      = $statusStr === 'lost';
                            $isTie       = $statusStr === 'tie';

                            // Direction processing
                            $dirRaw      = $trade->direction ?? '';
                            $dirValue    = $dirRaw instanceof \App\Enums\TradeDirection ? $dirRaw->value : strtolower($dirRaw);
                            $isBuy       = in_array($dirValue, ['buy', 'call']);
                            $isSell      = in_array($dirValue, ['sell', 'put']);

                            // Smart Fallbacks (Checks multiple potential database column names)
                            $payoutRate  = $trade->payout_percentage ?? $trade->payout_rate ?? $trade->payout ?? null;
                            $mtgStep     = $trade->current_step ?? $trade->martingale_step ?? $trade->step ?? 0;
                        @endphp

                        <tr class="hover:bg-gray-700/30 transition-colors duration-200">

                            {{-- Date --}}
                            <td class="px-6 py-4 text-slate-400 font-mono text-xs font-semibold whitespace-nowrap">
                                {{ $closedAt ? \Carbon\Carbon::parse($closedAt)->format('Y-m-d H:i') : '—' }}
                            </td>

                            {{-- Asset --}}
                            <td class="px-6 py-4 font-mono font-bold text-white tracking-tight">
                                {{ $asset }}
                            </td>

                            {{-- Direction (Green for Buy, Red for Sell) --}}
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-black uppercase tracking-widest shadow-inner ring-1 ring-inset {{ $isBuy ? 'bg-profit/10 text-profit ring-profit/20' : ($isSell ? 'bg-red-500/10 text-red-400 ring-red-500/20' : 'bg-gray-600/10 text-slate-400 ring-gray-600/20') }}">
                                    @if($isBuy)
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" /></svg>
                                    @elseif($isSell)
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" /></svg>
                                    @endif
                                    {{ strtoupper($dirValue ?: '—') }}
                                </span>
                            </td>

                            {{-- Stake --}}
                            <td class="px-6 py-4 text-right font-mono font-bold text-white">
                                ${{ number_format((float) $stakeAmount, 2) }}
                            </td>

                            {{-- Payout Rate --}}
                            <td class="px-6 py-4 text-center text-xs font-bold text-brand-400 font-mono">
                                {{ $payoutRate ? $payoutRate . '%' : '—' }}
                            </td>

                            {{-- Martingale Step --}}
                            <td class="px-6 py-4 text-center text-xs font-semibold">
                                @if($mtgStep > 0)
                                    <span class="inline-flex items-center rounded-md bg-amber-400/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-amber-400 ring-1 ring-inset ring-amber-400/20 shadow-inner">
                                        Step {{ $mtgStep }}
                                    </span>
                                @else
                                    <span class="text-slate-500 font-bold uppercase tracking-widest text-[10px]">Normal</span>
                                @endif
                            </td>

                            {{-- P&L --}}
                            <td class="px-6 py-4 text-right">
                                @if(isset($trade->profit_loss))
                                    <span class="text-sm font-bold font-mono tracking-tight {{ $pl > 0 ? 'text-profit' : ($pl < 0 ? 'text-red-400' : 'text-slate-400') }}">
                                        {{ $pl > 0 ? '+' : '' }}${{ number_format($pl, 2) }}
                                    </span>
                                @else
                                    <span class="text-xs font-bold text-slate-600">—</span>
                                @endif
                            </td>

                            {{-- Status Badge --}}
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest shadow-inner ring-1 ring-inset {{ $isWon ? 'bg-profit/10 text-profit ring-profit/20' : ($isLost ? 'bg-red-500/10 text-red-400 ring-red-500/20' : 'bg-gray-500/10 text-slate-400 ring-gray-500/20') }}">
                                    {{ ucfirst($statusStr) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>

                {{-- Summary footer row --}}
                <tfoot class="border-t-2 border-gray-600/50 bg-gray-900/60">
                    <tr>
                        <td colspan="3" class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                            Totals — {{ $report['total_trades'] ?? 0 }} trades
                            <span class="text-gray-600 mx-1">·</span>
                            {{ $report['win_rate'] ?? 0 }}% win rate
                        </td>
                        <td class="px-6 py-4 text-right font-mono font-bold text-white text-sm tracking-tight">
                            ${{ number_format($report['total_stake'] ?? 0, 2) }}
                        </td>
                        <td colspan="2" class="px-6 py-4"></td>
                        <td class="px-6 py-4 text-right font-mono font-bold text-sm tracking-tight {{ ($report['net_pnl'] ?? 0) >= 0 ? 'text-profit' : 'text-red-400' }}">
                            {{ ($report['net_pnl'] ?? 0) >= 0 ? '+$' : '-$' }}{{ number_format(abs($report['net_pnl'] ?? 0), 2) }}
                        </td>
                        <td class="px-6 py-4"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

@endsection
