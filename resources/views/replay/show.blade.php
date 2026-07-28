{{-- resources/views/replay/show.blade.php --}}

@extends('layouts.app')

@section('title', 'Replay Session #' . $session->id)

@section('content')

{{-- ================================================================
     Breadcrumb + Header
     ================================================================ --}}
<div class="mb-6">
    <nav class="flex items-center gap-2 text-xs text-gray-500 mb-3">
        <a href="{{ route('replay.index') }}"
           class="hover:text-indigo-400 transition-colors">
            Replay System
        </a>
        <span>/</span>
        <span class="text-gray-300">Session #{{ $session->id }}</span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">
                ⏪ Replay Session #{{ $session->id }}
            </h1>
            <p class="mt-1 text-sm text-gray-400">
                <span class="font-mono font-semibold text-white">{{ $session->asset }}</span>
                &nbsp;·&nbsp;
                {{ $session->start_date->format('Y-m-d') }}
                →
                {{ $session->end_date->format('Y-m-d') }}
                @if ($session->strategy)
                    &nbsp;·&nbsp;
                    Strategy: <span class="text-indigo-400">{{ $session->strategy->name }}</span>
                @endif
            </p>
        </div>

        {{-- Status badge --}}
        @php
            $badgeClass = match($session->status) {
                'completed' => 'border-emerald-500/40 bg-emerald-500/15 text-emerald-400',
                'running'   => 'border-blue-500/40 bg-blue-500/15 text-blue-400',
                'failed'    => 'border-red-500/40 bg-red-500/15 text-red-400',
                default     => 'border-yellow-500/40 bg-yellow-500/15 text-yellow-400',
            };
        @endphp
        <span class="inline-flex items-center gap-2 rounded-xl border
                     px-4 py-2 text-sm font-semibold {{ $badgeClass }}">
            @if ($session->status === 'running')
                <span class="relative flex h-2.5 w-2.5">
                    <span class="absolute inline-flex h-full w-full rounded-full
                                 bg-blue-400 opacity-75 animate-ping"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-blue-500"></span>
                </span>
            @endif
            {{ ucfirst($session->status) }}
        </span>
    </div>
</div>

{{-- ================================================================
     Pending / Running notice
     ================================================================ --}}
@if ($session->isPending() || $session->isRunning())
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-blue-500/30
                bg-blue-500/10 px-5 py-4">
        <svg class="h-5 w-5 text-blue-400 shrink-0 mt-0.5"
             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div>
            <p class="text-sm font-semibold text-blue-400">
                {{ $session->isPending() ? 'Backtest Queued' : 'Backtest Running' }}
            </p>
            <p class="text-sm text-gray-400 mt-0.5">
                The Python engine is
                {{ $session->isPending() ? 'about to process' : 'currently processing' }}
                this session. Refresh the page in a moment to see results.
            </p>
        </div>
    </div>
@endif

{{-- ================================================================
     KPI Cards
     ================================================================ --}}
<div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-4 gap-4 mb-6">

    @php
        $profit     = $session->total_profit;
        $isPositive = $profit !== null && $profit >= 0;

        $kpiCards = [
            [
                'label'   => 'Initial Balance',
                'value'   => '$' . number_format((float) $session->initial_balance, 2),
                'sub'     => 'Starting capital',
                'color'   => 'indigo',
                'icon'    => '💼',
            ],
            [
                'label'   => 'Final Balance',
                'value'   => $session->final_balance !== null
                    ? '$' . number_format((float) $session->final_balance, 2)
                    : '—',
                'sub'     => $session->isFinished() ? 'After all trades' : 'Processing…',
                'color'   => $session->final_balance !== null
                    ? ($isPositive ? 'emerald' : 'red')
                    : 'gray',
                'icon'    => '🏦',
            ],
            [
                'label'   => 'Net Profit / Loss',
                'value'   => $profit !== null
                    ? ($isPositive ? '+$' : '-$') . number_format(abs($profit), 2)
                    : '—',
                'sub'     => $profit !== null
                    ? ($isPositive ? 'Profitable session' : 'Loss session')
                    : 'Awaiting completion',
                'color'   => $profit === null ? 'gray' : ($isPositive ? 'emerald' : 'red'),
                'icon'    => $isPositive ? '📈' : '📉',
            ],
            [
                'label'   => 'Win Rate',
                'value'   => $stats['total'] > 0
                    ? $stats['win_rate'] . '%'
                    : '—',
                'sub'     => $stats['total'] > 0
                    ? $stats['wins'] . 'W / ' . $stats['losses'] . 'L / ' . $stats['ties'] . 'T'
                    : 'No trades yet',
                'color'   => $stats['win_rate'] >= 55 ? 'emerald'
                    : ($stats['win_rate'] >= 45 ? 'yellow' : 'red'),
                'icon'    => '🎯',
            ],
            [
                'label'   => 'Total Trades',
                'value'   => number_format($stats['total']),
                'sub'     => 'Simulated trades',
                'color'   => 'blue',
                'icon'    => '🔢',
            ],
            [
                'label'   => 'Best Trade',
                'value'   => $stats['total'] > 0
                    ? '+$' . number_format($stats['best_trade'], 2)
                    : '—',
                'sub'     => 'Highest single P&L',
                'color'   => 'emerald',
                'icon'    => '🏆',
            ],
            [
                'label'   => 'Worst Trade',
                'value'   => $stats['total'] > 0
                    ? '-$' . number_format(abs($stats['worst_trade']), 2)
                    : '—',
                'sub'     => 'Lowest single P&L',
                'color'   => 'red',
                'icon'    => '⚠️',
            ],
            [
                'label'   => 'Date Range',
                'value'   => $session->start_date->diffInDays($session->end_date) . 'd',
                'sub'     => $session->start_date->format('M d Y') . ' – ' .
                             $session->end_date->format('M d Y'),
                'color'   => 'purple',
                'icon'    => '📅',
            ],
        ];

        $colorMap = [
            'indigo'  => ['border' => 'border-indigo-500/30',  'text' => 'text-indigo-400',  'bg' => 'from-indigo-500/5'],
            'emerald' => ['border' => 'border-emerald-500/30', 'text' => 'text-emerald-400', 'bg' => 'from-emerald-500/5'],
            'red'     => ['border' => 'border-red-500/30',     'text' => 'text-red-400',     'bg' => 'from-red-500/5'],
            'yellow'  => ['border' => 'border-yellow-500/30',  'text' => 'text-yellow-400',  'bg' => 'from-yellow-500/5'],
            'blue'    => ['border' => 'border-blue-500/30',    'text' => 'text-blue-400',     'bg' => 'from-blue-500/5'],
            'purple'  => ['border' => 'border-purple-500/30',  'text' => 'text-purple-400',  'bg' => 'from-purple-500/5'],
            'gray'    => ['border' => 'border-gray-600/40',    'text' => 'text-gray-400',    'bg' => 'from-gray-700/5'],
        ];
    @endphp

    @foreach ($kpiCards as $card)
        @php $c = $colorMap[$card['color']] ?? $colorMap['indigo']; @endphp
        <div class="relative rounded-xl border {{ $c['border'] }}
                    bg-gray-800/60 backdrop-blur-sm px-4 py-4 overflow-hidden
                    ring-1 ring-inset ring-white/5">
            <div class="absolute inset-0 bg-gradient-to-br {{ $c['bg'] }}
                        to-transparent pointer-events-none"></div>
            <div class="relative">
                <p class="text-xs font-medium text-gray-400 flex items-center gap-1">
                    <span>{{ $card['icon'] }}</span>
                    {{ $card['label'] }}
                </p>
                <p class="mt-1.5 text-xl font-bold {{ $c['text'] }} font-mono leading-tight">
                    {{ $card['value'] }}
                </p>
                <p class="mt-0.5 text-xs text-gray-500">{{ $card['sub'] }}</p>
            </div>
        </div>
    @endforeach
</div>

{{-- ================================================================
     Replay Trades Table
     ================================================================ --}}
<div class="rounded-xl border border-gray-700/60
            bg-gray-800/50 backdrop-blur-sm
            ring-1 ring-inset ring-white/5 overflow-hidden">

    <div class="border-b border-gray-700/60 px-6 py-4 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-white flex items-center gap-2">
            📋 Simulated Trades
            <span class="rounded-full bg-gray-700 text-gray-400 text-xs
                         px-2 py-0.5 font-mono">
                {{ $stats['total'] }}
            </span>
        </h2>

        @if ($stats['total'] > 0)
            <div class="flex items-center gap-4 text-xs">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="text-gray-400">
                        {{ $stats['wins'] }} Won
                    </span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    <span class="text-gray-400">
                        {{ $stats['losses'] }} Lost
                    </span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-gray-500"></span>
                    <span class="text-gray-400">
                        {{ $stats['ties'] }} Tie
                    </span>
                </span>
            </div>
        @endif
    </div>

    @if ($session->replayTrades->isEmpty())
        <div class="flex flex-col items-center justify-center py-16 text-center">
            <svg class="h-10 w-10 text-gray-700 mb-3"
                 fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2
                         0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0
                         01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-gray-400 font-medium">
                @if ($session->isFinished())
                    No trades were generated for this session.
                @else
                    Trades will appear here once Python completes the simulation.
                @endif
            </p>
            @if (! $session->isFinished())
                <p class="text-gray-600 text-sm mt-1">
                    Refresh the page to check for updates.
                </p>
            @endif
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700/40 bg-gray-700/20 text-xs">
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">#</th>
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">Asset</th>
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">Direction</th>
                        <th class="px-5 py-3 text-right text-gray-400 font-medium">
                            Stake Amount
                        </th>
                        <th class="px-5 py-3 text-right text-gray-400 font-medium">
                            Profit / Loss
                        </th>
                        <th class="px-5 py-3 text-center text-gray-400 font-medium">Status</th>
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">Entry</th>
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">Exit</th>
                        <th class="px-5 py-3 text-right text-gray-400 font-medium">
                            Duration
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @foreach ($session->replayTrades as $trade)
                        <tr class="hover:bg-gray-700/20 transition-colors"
                            @class([
                                'bg-emerald-500/5' => $trade->isWon(),
                                'bg-red-500/5'     => $trade->isLost(),
                            ])>

                            {{-- Row number --}}
                            <td class="px-5 py-3 text-gray-600 font-mono text-xs">
                                {{ $loop->iteration }}
                            </td>

                            {{-- Asset — GUARDRAIL: column is `asset` --}}
                            <td class="px-5 py-3 font-mono font-semibold text-white">
                                {{ $trade->asset }}
                            </td>

                            {{-- Direction --}}
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded px-2 py-0.5
                                             text-xs font-bold"
                                      @class([
                                          'bg-emerald-500/20 text-emerald-400'
                                              => strtolower($trade->direction) === 'buy',
                                          'bg-red-500/20 text-red-400'
                                              => strtolower($trade->direction) === 'sell',
                                      ])>
                                    {{ strtoupper($trade->direction) }}
                                </span>
                            </td>

                            {{-- Stake amount — GUARDRAIL: column is `stake_amount` --}}
                            <td class="px-5 py-3 text-right font-mono text-gray-300">
                                ${{ number_format((float) $trade->stake_amount, 2) }}
                            </td>

                            {{-- Profit/Loss — GUARDRAIL: column is `profit_loss` --}}
                            <td class="px-5 py-3 text-right font-mono font-semibold">
                                @php $pl = (float) $trade->profit_loss; @endphp
                                <span @class([
                                    'text-emerald-400' => $pl > 0,
                                    'text-red-400'     => $pl < 0,
                                    'text-gray-400'    => $pl === 0.0,
                                ])>
                                    {{ $pl >= 0 ? '+' : '' }}${{ number_format(abs($pl), 2) }}
                                </span>
                            </td>

                            {{-- Status badge —
                                 GUARDRAIL: only won, lost, tie are valid for replay trades --}}
                            <td class="px-5 py-3 text-center">
                                <span class="inline-flex items-center rounded-full
                                             px-2.5 py-0.5 text-xs font-semibold"
                                      @class([
                                          'bg-emerald-500/20 text-emerald-400 ring-1 ring-emerald-500/30'
                                              => $trade->status === 'won',
                                          'bg-red-500/20 text-red-400 ring-1 ring-red-500/30'
                                              => $trade->status === 'lost',
                                          'bg-gray-500/20 text-gray-400 ring-1 ring-gray-500/30'
                                              => $trade->status === 'tie',
                                      ])>
                                    {{ ucfirst($trade->status) }}
                                </span>
                            </td>

                            {{-- Entry time --}}
                            <td class="px-5 py-3 text-gray-400 font-mono text-xs whitespace-nowrap">
                                {{ $trade->entry_time->format('Y-m-d H:i') }}
                            </td>

                            {{-- Exit time --}}
                            <td class="px-5 py-3 text-gray-400 font-mono text-xs whitespace-nowrap">
                                {{ $trade->exit_time?->format('Y-m-d H:i') ?? '—' }}
                            </td>

                            {{-- Duration --}}
                            <td class="px-5 py-3 text-right font-mono text-xs text-gray-500">
                                @php $dur = $trade->durationMinutes(); @endphp
                                {{ $dur !== null ? $dur . 'm' : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>

                {{-- Summary footer --}}
                <tfoot class="border-t border-gray-600 bg-gray-700/30">
                    <tr>
                        <td colspan="4"
                            class="px-5 py-3 text-xs text-gray-400 font-medium">
                            {{ $stats['total'] }} trades
                            &nbsp;·&nbsp;
                            Win rate: {{ $stats['win_rate'] }}%
                        </td>
                        <td class="px-5 py-3 text-right font-mono font-bold text-sm"
                            @class([
                                'text-emerald-400' => $stats['total_profit_loss'] >= 0,
                                'text-red-400'     => $stats['total_profit_loss'] < 0,
                            ])>
                            {{ $stats['total_profit_loss'] >= 0 ? '+$' : '-$' }}
                            {{ number_format(abs($stats['total_profit_loss']), 2) }}
                        </td>
                        <td colspan="4" class="px-5 py-3 text-xs text-gray-500 text-right">
                            Best: <span class="text-emerald-400 font-mono">
                                +${{ number_format($stats['best_trade'], 2) }}
                            </span>
                            &nbsp;·&nbsp;
                            Worst: <span class="text-red-400 font-mono">
                                -${{ number_format(abs($stats['worst_trade']), 2) }}
                            </span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

{{-- Back link --}}
<div class="mt-6">
    <a href="{{ route('replay.index') }}"
       class="inline-flex items-center gap-2 text-sm text-gray-400
              hover:text-white transition-colors">
        <svg class="h-4 w-4" fill="none" stroke="currentColor"
             stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Replay Sessions
    </a>
</div>

@endsection
