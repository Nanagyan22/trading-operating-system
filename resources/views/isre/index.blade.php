{{-- resources/views/isre/index.blade.php --}}

@extends('layouts.app')

@section('title', 'AI Stake Advisor & Goals')

@section('content')

{{-- ================================================================
     Page Header
     ================================================================ --}}
<div class="mb-8 flex flex-col gap-2">
    <h1 class="text-2xl font-bold tracking-tight flex items-center gap-3">
        <span class="text-3xl drop-shadow-[0_0_10px_rgba(14,165,233,0.4)]">🤖</span>
        <span class="bg-gradient-to-r from-brand-400 to-brand-500 bg-clip-text text-transparent">
            Intelligent Stake Advisor
        </span>
    </h1>
    <p class="text-sm font-medium text-gray-400 max-w-2xl leading-relaxed">
        Python analyses 8 risk and performance factors every cycle and recommends
        the optimal base stake. Set a financial goal and track your progress.
    </p>
</div>

{{-- ================================================================
     Flash Messages
     ================================================================ --}}
@if (session('success'))
    <div x-data="{ show: true }"
         x-show="show"
         x-init="setTimeout(() => show = false, 6000)"
         x-transition:leave="transition ease-in duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="mb-6 flex items-start gap-3 rounded-2xl border border-profit/30
                bg-profit/10 backdrop-blur-md px-5 py-4 text-profit text-sm shadow-lg shadow-profit/5">
        <svg class="mt-0.5 w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
        </svg>
        <span class="font-bold tracking-wide">{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-500/30 bg-red-500/10 backdrop-blur-md
                px-5 py-4 text-red-400 text-sm shadow-lg shadow-red-500/5">
        <svg class="mt-0.5 w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span class="font-bold tracking-wide">{{ session('error') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-500/30 bg-red-500/10 backdrop-blur-md
                px-5 py-4 text-red-400 text-sm shadow-lg shadow-red-500/5">
        <svg class="mt-0.5 w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div>
            <p class="font-bold tracking-wide mb-1.5">Please fix the following:</p>
            <ul class="list-disc list-inside space-y-1 ml-1 text-xs font-medium">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

{{-- ================================================================
     TOP ROW — Financial Goal (Left) + Stake Advisor (Right)
     ================================================================ --}}
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">

    {{-- ============================================================
         LEFT: Financial Goal Tracker
         ============================================================ --}}
    <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden relative">
        <div class="absolute top-0 left-0 w-full h-px bg-gradient-to-r from-brand-500/50 to-transparent"></div>

        <div class="border-b border-gray-700/50 px-6 py-5 flex items-center gap-4 bg-gray-900/40">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500/10 border border-brand-500/20 text-brand-400 text-xl shadow-inner">
                🎯
            </div>
            <div>
                <h2 class="text-base font-bold text-white tracking-wide">Financial Goal</h2>
                <p class="text-xs font-medium text-gray-400 mt-0.5">Track progress from starting balance to target.</p>
            </div>
        </div>

        <div class="px-6 py-6 relative">
            @if ($goalData !== null)
                @php
                    $goal       = $goalData['goal'];
                    $progress   = $goalData['progress_pct'];
                    $current    = $goalData['current_balance'];
                    $target     = (float) $goal->target_amount;
                    $start      = (float) $goal->starting_balance;
                    $remaining  = $goalData['remaining'];
                    $etaDays    = $goalData['eta_days'];
                    $avgPnl     = $goalData['avg_daily_pnl'];

                    $barColor = $progress >= 100 ? 'bg-profit shadow-[0_0_10px_rgba(16,185,129,0.5)]'
                              : ($progress >= 66   ? 'bg-brand-400 shadow-[0_0_10px_rgba(56,189,248,0.5)]'
                              : ($progress >= 33   ? 'bg-brand-500 shadow-[0_0_10px_rgba(14,165,233,0.5)]'
                              :                      'bg-brand-600'));
                @endphp

                @if ($progress >= 100)
                    <div class="mb-5 flex items-center gap-4 rounded-xl border border-profit/40 bg-profit/10 px-5 py-4 shadow-[0_0_15px_rgba(16,185,129,0.15)] backdrop-blur-sm">
                        <span class="text-3xl drop-shadow-md">🏆</span>
                        <p class="text-sm font-bold text-profit tracking-wide">Goal Reached! Outstanding Performance!</p>
                    </div>
                @endif

                <div class="mb-6">
                    <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-3">
                        <span class="font-mono bg-gray-900/60 px-2.5 py-1.5 rounded-lg border border-gray-700/50 shadow-inner">Start: ${{ number_format($start, 2) }}</span>
                        <span class="font-mono text-white bg-gray-800 px-2.5 py-1.5 rounded-lg border border-gray-600/50 shadow-md">Now: ${{ number_format($current, 2) }}</span>
                        <span class="font-mono text-brand-400 bg-brand-500/10 px-2.5 py-1.5 rounded-lg border border-brand-500/20 shadow-inner">Target: ${{ number_format($target, 2) }}</span>
                    </div>

                    <div class="relative w-full bg-gray-900/80 rounded-full h-4 border border-gray-700/50 overflow-hidden shadow-inner">
                        <div class="h-full rounded-full transition-all duration-1000 ease-out {{ $barColor }}" style="width: {{ min($progress, 100) }}%"></div>
                        @if ($progress > 15)
                            <span class="absolute inset-0 flex items-center justify-center text-[10px] font-bold text-white drop-shadow-md">{{ $progress }}%</span>
                        @endif
                    </div>
                    @if ($progress <= 15)
                        <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-right text-brand-400">{{ $progress }}% complete</p>
                    @endif
                </div>

                <div class="grid grid-cols-3 gap-4 mb-6">
                    <div class="rounded-xl bg-gray-900/50 border border-gray-700/50 px-4 py-4 text-center shadow-inner">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">Remaining</p>
                        <p class="text-sm font-bold text-white font-mono">${{ number_format($remaining, 2) }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-900/50 border border-gray-700/50 px-4 py-4 text-center shadow-inner">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">Avg Daily P&L</p>
                        <p class="text-sm font-bold font-mono {{ $avgPnl >= 0 ? 'text-profit' : 'text-red-400' }}">{{ $avgPnl >= 0 ? '+$' : '-$' }}{{ number_format(abs($avgPnl), 2) }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-900/50 border border-gray-700/50 px-4 py-4 text-center shadow-inner">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">ETA</p>
                        <p class="text-sm font-bold font-mono text-brand-400">
                            @if ($etaDays !== null) {{ $etaDays }}d @elseif ($avgPnl <= 0) <span class="text-red-400">N/A</span> @else <span class="text-gray-500">—</span> @endif
                        </p>
                    </div>
                </div>

                <div class="mb-6 rounded-xl border border-brand-500/20 bg-brand-500/5 px-5 py-4 text-xs font-medium text-brand-200/80 leading-relaxed shadow-inner">
                    <span class="font-bold text-brand-400 mb-2 flex items-center gap-1.5 uppercase tracking-widest text-[10px]">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75z" /><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625z" /></svg>
                        Projection
                    </span>
                    @if ($etaDays !== null)
                        At your current average daily P&L of <span class="font-mono font-bold text-profit drop-shadow-sm">+${{ number_format($avgPnl, 2) }}</span>,
                        you will reach your target of <span class="font-mono font-bold text-white">${{ number_format($target, 2) }}</span>
                        in approximately <span class="font-bold text-brand-300">{{ $etaDays }} day{{ $etaDays !== 1 ? 's' : '' }}</span>.
                        @if ($goal->target_date)
                            <br><span class="opacity-75 block mt-1">Target deadline: <span class="font-mono text-white opacity-90">{{ $goal->target_date->format('M j, Y') }}</span>.</span>
                        @endif
                    @elseif ($avgPnl <= 0)
                        Your average daily P&L is currently <span class="font-mono text-red-400 font-bold">${{ number_format($avgPnl, 2) }}</span>. A positive daily average is needed to project an ETA.
                    @else
                        Goal already reached — set a new target below!
                    @endif
                </div>
                <hr class="border-gray-700/50 mb-6"/>
            @else
                <div class="flex flex-col items-center justify-center py-12 text-center mb-6 bg-gray-900/30 rounded-2xl border border-gray-700/50 border-dashed shadow-inner">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-500/10 mb-4 text-3xl shadow-[0_0_15px_rgba(14,165,233,0.15)] border border-brand-500/20">🎯</div>
                    <p class="text-base font-bold text-white tracking-wide">No Active Goal</p>
                    <p class="text-xs font-medium text-gray-400 mt-2 max-w-sm leading-relaxed">Set a target balance and let the system track your progress, calculate daily requirements, and project an ETA.</p>
                </div>
            @endif

            <form method="POST" action="{{ route('isre.goal.store') }}" x-data="{ submitting: false }" @submit="submitting = true" class="bg-gray-900/40 p-5 rounded-2xl border border-gray-700/50 shadow-inner">
                @csrf
                <p class="text-[10px] font-bold uppercase tracking-widest text-brand-400 mb-4 flex items-center gap-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                    {{ $goalData ? 'Update Financial Goal' : 'Set New Goal' }}
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-5">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-2">Target Balance ($) <span class="text-brand-500">*</span></label>
                        <input type="number" id="goal_target_amount" name="target_amount" value="{{ old('target_amount', $goalData ? (float) $goalData['goal']->target_amount : '') }}" min="1" step="0.01" required placeholder="e.g. 50000.00" class="w-full rounded-xl border border-gray-700/60 bg-gray-900 px-4 py-3 text-sm text-white font-mono font-bold placeholder-gray-600 focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500 shadow-inner transition-all"/>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-2">Target Date <span class="text-gray-600 normal-case tracking-normal ml-1">(optional)</span></label>
                        <input type="date" name="target_date" value="{{ old('target_date', ($goalData['goal'] ?? null)?->target_date?->format('Y-m-d') ?? '') }}" min="{{ now()->addDay()->toDateString() }}" class="w-full rounded-xl border border-gray-700/60 bg-gray-900 px-4 py-3 text-sm text-white font-mono font-bold focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500 shadow-inner transition-all [color-scheme:dark]"/>
                    </div>
                </div>
                @if ($goalData)
                    <div class="mb-5 flex items-start gap-2 bg-amber-500/10 px-4 py-3 rounded-xl border border-amber-500/20 shadow-inner text-amber-400 text-xs font-bold">
                        <svg class="h-4 w-4 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        <span>Saving a new goal will abandon tracking for your current one.</span>
                    </div>
                @endif
                <button type="submit" :disabled="submitting" class="w-full relative group overflow-hidden rounded-xl bg-brand-600 hover:bg-brand-500 text-white font-bold text-sm py-3.5 transition-all disabled:opacity-60 disabled:cursor-not-allowed shadow-[0_0_15px_rgba(14,165,233,0.2)] hover:shadow-[0_0_25px_rgba(14,165,233,0.4)] focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 focus:ring-offset-gray-900 tracking-wide">
                    <span class="relative z-10 flex items-center justify-center gap-2">
                        <span x-show="!submitting">🎯 Save Goal Parameters</span>
                        <span x-show="submitting" class="flex items-center gap-2">
                            <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                            Saving...
                        </span>
                    </span>
                </button>
            </form>
        </div>
    </div>

    {{-- ============================================================
         RIGHT: AI Stake Advisor Widget
         ============================================================ --}}
    <div class="rounded-2xl border bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden relative transition-colors duration-500
                @if ($latestRecommendation)
                    @php $badge = $latestRecommendation->badgeColor(); @endphp
                    {{ $badge['action'] === 'increase' ? 'border-profit/40 shadow-[0_0_30px_rgba(16,185,129,0.1)]'
                        : ($badge['action'] === 'reduce' ? 'border-red-500/40 shadow-[0_0_30px_rgba(239,68,68,0.1)]'
                            : 'border-brand-500/40 shadow-[0_0_30px_rgba(14,165,233,0.1)]') }}
                @else
                    border-gray-700/60
                @endif">

        <div class="border-b border-gray-700/50 px-6 py-5 flex items-center gap-4 bg-gray-900/40">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500/10 border border-brand-500/20 text-brand-400 text-xl shadow-inner">🤖</div>
            <div>
                <h2 class="text-base font-bold text-white tracking-wide">AI Risk Manager</h2>
                <p class="text-xs font-medium text-gray-400 mt-0.5">Python's real-time risk-adjusted analytics.</p>
            </div>
        </div>

        <div class="px-6 py-6 relative">

            @if ($latestRecommendation === null)
                <div class="flex flex-col items-center justify-center py-14 text-center">
                    <div class="relative mb-6">
                        <div class="absolute inset-0 bg-brand-500/20 rounded-full blur-xl animate-pulse"></div>
                        <div class="relative flex h-20 w-20 items-center justify-center rounded-2xl bg-gray-800/80 border border-gray-700/50 text-4xl shadow-inner">🤖</div>
                    </div>
                    <p class="text-base font-bold text-white tracking-wide">Engine Ready</p>
                    <p class="text-xs font-medium text-gray-400 mt-2 max-w-sm leading-relaxed">The Python machine learning engine analyzes your trading performance periodically. Insights will appear here automatically.</p>
                    <div class="mt-8 flex items-center justify-center gap-2.5 rounded-full bg-gray-900/80 border border-gray-700/50 px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-gray-400 shadow-inner">
                        <span class="relative flex h-2.5 w-2.5">
                          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-profit opacity-75"></span>
                          <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-profit"></span>
                        </span>
                        Monitoring trade streams...
                    </div>
                </div>

            @else
                @php
                    $rec       = $latestRecommendation;
                    $badge     = $rec->badgeColor();
                    $confColor = $rec->confidenceColor();
                    $score     = $rec->confidence_score;

                    $arcTotal = 204;
                    $arcFill  = ($score / 100) * $arcTotal;

                    // Extract ML Payload and Base Stake safely
                    $meta = is_string($rec->metadata) ? json_decode($rec->metadata, true) : $rec->metadata;
                    $payload = $meta['action_payload'] ?? null;
                    $currentBaseStake = $meta['base_stake'] ?? $rec->current_stake ?? 0.00;
                    $suggestedStake = isset($payload['new_stake']) ? $payload['new_stake'] : ($rec->recommended_stake ?? $currentBaseStake);
                @endphp

                <div class="flex items-center justify-between mb-6">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-2">Primary Directive</p>
                        <span class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold uppercase tracking-widest shadow-inner ring-1 ring-inset {{ $badge['bg'] }} {{ $badge['text'] }} {{ $badge['ring'] }}">
                            {{ $badge['icon'] }} {{ str_replace('_', ' ', $rec->recommendation_type) }}
                        </span>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-2">Last Analyzed</p>
                        <p class="text-[11px] font-bold text-brand-400 font-mono bg-brand-500/10 px-2.5 py-1.5 rounded-lg border border-brand-500/20 shadow-inner inline-block">
                            {{ $rec->created_at->diffForHumans() }}
                        </p>
                    </div>
                </div>

                <div class="mb-6 rounded-xl border border-gray-700/50 bg-gray-900/40 p-5 shadow-inner relative overflow-hidden">
                    <div class="absolute left-0 top-0 w-1 h-full {{ $badge['bg'] }} opacity-80"></div>
                    <p class="text-sm text-gray-300 leading-relaxed font-medium pl-2">
                        {{ $rec->recommendation_text }}
                    </p>
                </div>

                @if (isset($payload['new_stake']) || isset($rec->recommended_stake))
                    <div class="grid grid-cols-[1fr_auto_1fr] gap-4 mb-6">
                        <div class="rounded-xl bg-gray-900/50 border border-gray-700/50 px-4 py-4 text-center shadow-inner">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">Current Base</p>
                            <p class="text-xl font-bold text-white font-mono">${{ number_format((float) $currentBaseStake, 2) }}</p>
                        </div>
                        <div class="flex items-center justify-center">
                            <div class="bg-gray-800 rounded-full p-2.5 border border-gray-700/50 shadow-inner relative z-10">
                                <svg class="h-5 w-5 {{ $badge['text'] }}" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </div>
                        </div>
                        <div class="rounded-xl border px-4 py-4 text-center relative overflow-hidden shadow-inner {{ $badge['bg'] }} {{ $badge['ring'] }} ring-1 ring-inset">
                            <div class="absolute inset-0 bg-gradient-to-br from-white/5 to-transparent pointer-events-none"></div>
                            <p class="relative z-10 text-[10px] font-bold uppercase tracking-widest {{ $badge['text'] }} opacity-90 mb-1.5">ML Target</p>
                            <p class="relative z-10 text-xl font-bold {{ $badge['text'] }} font-mono drop-shadow-sm">${{ number_format((float) $suggestedStake, 2) }}</p>
                        </div>
                    </div>
                @endif

                <div class="flex items-center gap-6 mb-6 rounded-xl bg-gray-900/40 border border-gray-700/50 px-5 py-5 shadow-inner">
                    <div class="shrink-0 relative">
                        <svg width="80" height="50" viewBox="0 0 160 100" class="drop-shadow-lg">
                            <path d="M 15 90 A 65 65 0 0 1 145 90" fill="none" stroke="#374151" stroke-width="14" stroke-linecap="round"/>
                            <path d="M 15 90 A 65 65 0 0 1 145 90" fill="none" stroke="{{ $confColor['stroke'] }}" stroke-width="14" stroke-linecap="round" stroke-dasharray="{{ $arcFill }} {{ $arcTotal }}" stroke-dashoffset="0" class="transition-all duration-1000 ease-out" style="filter: drop-shadow(0 0 4px {{ str_replace('1)', '0.5)', $confColor['stroke']) }});"/>
                            <text x="80" y="85" text-anchor="middle" font-size="24" font-weight="900" fill="{{ $confColor['stroke'] }}" font-family="monospace">{{ $score * 100 }}</text>
                        </svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1">Model Confidence</p>
                        <p class="text-base font-bold {{ $confColor['text'] }} tracking-wide drop-shadow-sm">{{ $rec->confidenceTier() }}</p>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-600 mt-1">Analyzed across 12 risk dimensions</p>
                    </div>
                </div>

                @if (! empty($rec->reasons))
                    <div class="mb-6 bg-gray-900/40 rounded-xl p-5 border border-gray-700/50 shadow-inner">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-brand-400 mb-3.5 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            Key Factors
                        </p>
                        <ul class="space-y-3">
                            @foreach ($rec->reasons as $factor => $detail)
                                <li class="flex items-start gap-3 text-xs font-medium">
                                    <span class="mt-0.5 h-4 w-4 shrink-0 flex items-center justify-center rounded-full {{ $badge['bg'] }} {{ $badge['text'] }} ring-1 ring-inset {{ $badge['ring'] }} font-bold text-[10px]">✓</span>
                                    <span>
                                        <span class="font-bold text-white tracking-wide">{{ is_string($factor) ? ucfirst(str_replace('_', ' ', $factor)) . ':' : '' }}</span>
                                        <span class="text-gray-400 font-mono ml-1">{{ is_array($detail) ? implode(', ', $detail) : $detail }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- ==========================================================
                     DYNAMIC ML ACTION BUTTONS (Including New Advanced Features)
                     ========================================================== --}}
                @if ($payload && isset($payload['command']))

                    {{-- 1. Stake Update Action --}}
                    @if ($payload['command'] === 'update_base_stake')
                        <form method="POST" action="{{ route('isre.recommendation.accept', $rec->id) }}" x-data="{ submitting: false, confirmed: false }" @submit.prevent="if (!confirmed) { if (confirm('Execute Protocol?\n\nNew base stake: \${{ number_format((float) $suggestedStake, 2) }}\n\nThis syncs immediately with the Python trading engine.')) { confirmed = true; submitting = true; $el.submit(); } }">
                            @csrf
                            <button type="submit" :disabled="submitting" class="w-full relative group overflow-hidden rounded-xl px-5 py-4 text-sm font-bold tracking-wide transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-900 disabled:opacity-60 disabled:cursor-not-allowed {{ $badge['action'] === 'increase' ? 'bg-profit hover:bg-profit/80 text-white focus:ring-profit shadow-[0_0_15px_rgba(16,185,129,0.3)] hover:shadow-[0_0_25px_rgba(16,185,129,0.5)]' : ($badge['action'] === 'reduce' ? 'bg-red-600 hover:bg-red-500 text-white focus:ring-red-500 shadow-[0_0_15px_rgba(239,68,68,0.3)] hover:shadow-[0_0_25px_rgba(239,68,68,0.5)]' : 'bg-brand-600 hover:bg-brand-500 text-white focus:ring-brand-500 shadow-[0_0_15px_rgba(14,165,233,0.3)] hover:shadow-[0_0_25px_rgba(14,165,233,0.5)]') }}">
                                <span class="relative z-10 flex items-center justify-center gap-2">
                                    <svg x-show="submitting" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" style="display: none;"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                                    <span x-text="submitting ? 'Syncing via Redis…' : '{{ $badge['icon'] }} Execute Recommendation — \${{ number_format((float) $suggestedStake, 2) }}'">{{ $badge['icon'] }} Execute Recommendation — ${{ number_format((float) $suggestedStake, 2) }}</span>
                                </span>
                            </button>
                        </form>

                    {{-- 2. Redirect to Goals Action --}}
                    @elseif ($payload['command'] === 'redirect_to_goals')
                        <button onclick="document.getElementById('goal_target_amount').focus()" class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-5 py-4 text-sm font-bold bg-brand-600 hover:bg-brand-500 text-white tracking-wide transition-all shadow-[0_0_15px_rgba(14,165,233,0.3)] hover:shadow-[0_0_25px_rgba(14,165,233,0.5)] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500">
                            🎯 Initialize Financial Goal
                        </button>

                    {{-- 3. Revenge Trading (Lock Trades) Action --}}
                    @elseif ($payload['command'] === 'lock_trading_temporary')
                        <form method="POST" action="{{ route('isre.recommendation.accept', $rec->id) }}" x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <button type="submit" :disabled="submitting" class="w-full relative group overflow-hidden rounded-xl px-5 py-4 text-sm font-bold tracking-wide bg-red-600 hover:bg-red-500 text-white transition-all shadow-[0_0_15px_rgba(239,68,68,0.3)] hover:shadow-[0_0_25px_rgba(239,68,68,0.5)] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 disabled:opacity-60">
                                <span class="relative z-10 flex items-center justify-center gap-2">
                                    <span x-show="!submitting">🛑 Acknowledge & Lock Trades ({{ $payload['duration_mins'] }}m)</span>
                                    <span x-show="submitting">Locking...</span>
                                </span>
                            </button>
                        </form>

                    {{-- 4. Update Expiry Time Action --}}
                    @elseif ($payload['command'] === 'update_default_duration')
                        <form method="POST" action="{{ route('isre.recommendation.accept', $rec->id) }}" x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <button type="submit" :disabled="submitting" class="w-full relative group overflow-hidden rounded-xl px-5 py-4 text-sm font-bold tracking-wide bg-profit hover:bg-profit/80 text-white transition-all shadow-[0_0_15px_rgba(16,185,129,0.3)] hover:shadow-[0_0_25px_rgba(16,185,129,0.5)] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-profit disabled:opacity-60">
                                <span class="relative z-10 flex items-center justify-center gap-2">
                                    <span x-show="!submitting">⏱️ Set Default Expiry to {{ $payload['duration'] / 60 }} Minutes</span>
                                    <span x-show="submitting">Updating...</span>
                                </span>
                            </button>
                        </form>
                    @endif
                @else
                    {{-- Default Acknowledge (No DB Action Required - e.g. Directional Bias alert) --}}
                    <form method="POST" action="{{ route('isre.recommendation.accept', $rec->id) }}">
                        @csrf
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-5 py-4 text-sm font-bold tracking-wide bg-gray-700 hover:bg-gray-600 border border-gray-600 text-white transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                            ✓ Acknowledge Insight
                        </button>
                    </form>
                @endif

                <p class="text-center text-[10px] font-bold uppercase tracking-widest text-gray-500 mt-4 flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-profit" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Executing pushes configuration to Engine Redis Pipeline.
                </p>
            @endif
        </div>
    </div>

</div>

{{-- ================================================================
     BOTTOM ROW — Recommendation History Table
     ================================================================ --}}
<div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">

    <div class="flex items-center justify-between border-b border-gray-700/50 px-6 py-5 bg-gray-900/40">
        <h2 class="text-base font-bold text-white flex items-center gap-2 tracking-wide">
            <span class="text-brand-400">📜</span> Event History Log
        </h2>
        <span class="text-[10px] font-bold uppercase tracking-widest text-brand-400 bg-brand-500/10 px-3 py-1.5 rounded-lg border border-brand-500/20 shadow-inner">
            Archived Engine Directives
        </span>
    </div>

    @if ($history->isEmpty())
        <div class="flex flex-col items-center justify-center py-20 text-center">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-900/50 mb-4 text-3xl border border-gray-700/50 shadow-inner text-gray-500">📭</div>
            <p class="text-base font-bold text-white tracking-wide">No Architecture Logs</p>
            <p class="text-xs font-medium text-gray-500 mt-2 max-w-sm leading-relaxed">Records will populate securely here after Python completes its first cycle analysis on your account.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700/50 bg-gray-900/60 text-[10px] uppercase tracking-widest">
                        <th class="px-6 py-4 text-left text-gray-400 font-bold">Timestamp</th>
                        <th class="px-6 py-4 text-right text-gray-400 font-bold">Base Stake</th>
                        <th class="px-6 py-4 text-right text-gray-400 font-bold">Computed Target</th>
                        <th class="px-6 py-4 text-center text-gray-400 font-bold">Directive</th>
                        <th class="px-6 py-4 text-center text-gray-400 font-bold">Confidence</th>
                        <th class="px-6 py-4 text-center text-gray-400 font-bold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/40">
                    @foreach ($history as $item)
                        @php
                            $b = $item->badgeColor();
                            $cc = $item->confidenceColor();

                            // Adjust background rings for the UI style
                            $b['bg'] = str_replace('500/10', '500/10', $b['bg']);
                            $b['ring'] = str_replace('500/30', '500/30 ring-inset', $b['ring']);

                            $itemMeta = is_string($item->metadata) ? json_decode($item->metadata, true) : $item->metadata;
                            $histPayload = $itemMeta['action_payload'] ?? null;
                            $histCurrentStake = $itemMeta['base_stake'] ?? $item->current_stake ?? 0.00;
                            $histSuggestedStake = isset($histPayload['new_stake']) ? $histPayload['new_stake'] : ($item->recommended_stake ?? $histCurrentStake);
                        @endphp
                        <tr class="hover:bg-gray-700/30 transition-colors duration-200">
                            <td class="px-6 py-4 text-gray-400 font-mono text-xs font-semibold whitespace-nowrap">{{ $item->created_at->format('Y-m-d H:i') }}</td>
                            <td class="px-6 py-4 text-right font-mono font-bold text-gray-300">${{ number_format((float) $histCurrentStake, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono font-bold {{ $b['text'] }} drop-shadow-sm">
                                @if (isset($histPayload['new_stake']) || isset($item->recommended_stake))
                                    ${{ number_format((float) $histSuggestedStake, 2) }}
                                @else
                                    <span class="text-gray-600">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest ring-1 shadow-inner {{ $b['bg'] }} {{ $b['text'] }} {{ $b['ring'] }}">
                                    {{ $b['icon'] }} {{ str_replace('_', ' ', $item->recommendation_type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex items-center gap-2">
                                    <div class="w-16 bg-gray-900 rounded-full h-1.5 overflow-hidden border border-gray-700/50 shadow-inner">
                                        <div class="h-1.5 rounded-full shadow-[0_0_5px_currentColor]" style="width: {{ $item->confidence_score * 100 }}%; background: {{ $item->confidenceColor()['stroke'] }}; color: {{ $item->confidenceColor()['stroke'] }}"></div>
                                    </div>
                                    <span class="text-[11px] font-mono font-bold {{ $cc['text'] }}">{{ $item->confidence_score * 100 }}%</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if ($item->is_applied)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest bg-profit/10 text-profit ring-1 ring-inset ring-profit/20 shadow-inner">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                        Executed
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest bg-gray-500/10 text-gray-400 ring-1 ring-inset ring-gray-500/30 shadow-inner">Pending</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($history->hasPages())
            <div class="border-t border-gray-700/50 px-6 py-4 bg-gray-900/40">
                {{ $history->links() }}
            </div>
        @endif
    @endif
</div>

@endsection
