{{-- Trade Queue & Executions — Real-Time Sub-Second Dashboard --}}
@extends('layouts.app')

@section('title', 'Trades')

@section('content')
<div x-data="tradeDashboard()" x-cloak class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8">

    {{-- ── Page Header ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2">
                <span class="text-brand-400">⚡</span> Live Market Executions
            </h1>
            <p class="mt-1 text-sm text-slate-400 font-medium">
                Pending signals are queued for instantaneous automated execution.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
            <div class="flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-brand-300 ring-1 ring-brand-500/30 bg-brand-500/10 shadow-lg shadow-brand-500/10">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-brand-500"></span>
                </span>
                <span x-text="isPolling ? 'Live Sync Active' : 'Reconnecting...'"></span>
            </div>
        </div>
    </div>

    {{-- ── Flash Messages ────────────────────────────────────────────────────── --}}
    @if(session('success'))
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-profit/30 bg-profit/10 px-5 py-4 backdrop-blur-md shadow-lg shadow-profit/5">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-profit" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm font-bold tracking-wide text-profit">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-500/30 bg-red-500/10 px-5 py-4 backdrop-blur-md shadow-lg shadow-red-500/5">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <p class="text-sm font-bold tracking-wide text-red-400">{{ session('error') }}</p>
        </div>
    @endif

    {{-- ── Today's Reactive Summary Stats ────────────────────────────────────── --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6 mb-6">
        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 p-4 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-gray-700/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Today's Trades</p>
            <p class="mt-1.5 text-2xl font-bold font-mono text-white tracking-tight" x-text="summary.total_trades"></p>
        </div>

        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 p-4 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-gray-700/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Win Rate</p>
            <p class="mt-1.5 text-2xl font-bold font-mono tracking-tight"
               :class="summary.win_rate >= 60 ? 'text-profit' : (summary.win_rate >= 40 ? 'text-amber-400' : 'text-red-400')"
               x-text="`${summary.win_rate}%`"></p>
        </div>

        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 p-4 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-gray-700/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Today's P&L</p>
            <p class="mt-1.5 text-2xl font-bold font-mono tracking-tight"
               :class="summary.profit_loss >= 0 ? 'text-profit' : 'text-red-400'"
               x-text="(summary.profit_loss >= 0 ? '+$' : '-$') + Math.abs(summary.profit_loss).toFixed(2)"></p>
        </div>

        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 p-4 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-gray-700/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">W / L / T</p>
            <p class="mt-2 text-lg font-bold font-mono tracking-tight flex items-center">
                <span class="text-profit" x-text="summary.won"></span>
                <span class="text-gray-600 mx-1.5">/</span>
                <span class="text-red-400" x-text="summary.lost"></span>
                <span class="text-gray-600 mx-1.5">/</span>
                <span class="text-gray-400" x-text="summary.tie"></span>
            </p>
        </div>

        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 p-4 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-gray-700/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Pending</p>
            <p class="mt-1.5 text-2xl font-bold font-mono tracking-tight"
               :class="summary.pending > 0 ? 'text-amber-400' : 'text-slate-400'"
               x-text="summary.pending"></p>
        </div>

        <div class="relative rounded-2xl border border-brand-500/30 bg-gray-800/40 p-4 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-brand-500/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-brand-400 uppercase tracking-widest font-bold">Executing</p>
            <p class="mt-1.5 text-2xl font-bold font-mono tracking-tight"
               :class="summary.executing > 0 ? 'text-brand-400' : 'text-slate-400'"
               x-text="summary.executing"></p>
        </div>
    </div>

    {{-- ── Tab Navigation ────────────────────────────────────────────────────── --}}
    <div class="border-b border-gray-700/50 mb-8">
        <nav class="flex gap-8" aria-label="Tabs">
            <button @click="currentTab = 'active'"
                    :class="currentTab === 'active' ? 'border-brand-500 text-white' : 'border-transparent text-slate-400 hover:text-slate-300 hover:border-gray-500'"
                    class="relative whitespace-nowrap border-b-2 px-1 pb-4 pt-2 text-sm font-bold tracking-wide transition-colors duration-200 focus:outline-none">
                Active Operations
                <template x-if="active.length + pending.length > 0">
                    <span class="ml-2 inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest shadow-inner"
                          :class="currentTab === 'active' ? 'bg-brand-500/20 text-brand-300 ring-1 ring-brand-500/30' : 'bg-gray-800 text-slate-400 ring-1 ring-gray-700/50'"
                          x-text="active.length + pending.length">
                    </span>
                </template>
            </button>

            <button @click="currentTab = 'history'"
                    :class="currentTab === 'history' ? 'border-brand-500 text-white' : 'border-transparent text-slate-400 hover:text-slate-300 hover:border-gray-500'"
                    class="relative whitespace-nowrap border-b-2 px-1 pb-4 pt-2 text-sm font-bold tracking-wide transition-colors duration-200 focus:outline-none">
                Settled History
            </button>
        </nav>
    </div>

    {{-- ==================================================================================================== --}}
    {{-- TAB 1: REAL-TIME ACTIVE TRADES (Pending + Executing)                                                 --}}
    {{-- ==================================================================================================== --}}
    <div x-show="currentTab === 'active'" x-cloak class="space-y-10">

        {{-- Pending Queue Section --}}
        <template x-if="pending.length > 0">
            <div>
                <div class="mb-5 flex items-center gap-4">
                    <h2 class="text-sm font-bold text-white uppercase tracking-widest flex items-center gap-2">
                        <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Queued Signals
                    </h2>
                    <div class="h-px flex-1 bg-gray-700/50"></div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500" x-text="`${pending.length} waiting`"></span>
                </div>

                <div class="overflow-hidden rounded-2xl border border-amber-500/20 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-700/50">
                            <thead>
                                <tr class="bg-amber-500/5">
                                    <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">#</th>
                                    <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Asset</th>
                                    <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Direction</th>
                                    <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Duration</th>
                                    <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Stake</th>
                                    <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Account</th>
                                    <th class="px-6 py-4 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-700/30">
                                <template x-for="trade in pending" :key="trade.id">
                                    <tr class="group transition-colors duration-200 hover:bg-gray-700/30">
                                        <td class="px-6 py-4 text-xs font-mono text-slate-500" x-text="trade.id"></td>
                                        <td class="px-6 py-4"><span class="text-sm font-bold text-white tracking-tight" x-text="trade.asset"></span></td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-black uppercase tracking-widest shadow-inner ring-1 ring-inset"
                                                  :class="trade.direction === 'buy' || trade.direction === 'call' ? 'bg-profit/10 text-profit ring-profit/20' : 'bg-red-500/10 text-red-400 ring-red-500/20'">
                                                <svg x-show="trade.direction === 'buy' || trade.direction === 'call'" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                                </svg>
                                                <svg x-show="trade.direction === 'sell' || trade.direction === 'put'" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" />
                                                </svg>
                                                <span x-text="trade.direction_label || trade.direction"></span>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-xs font-semibold text-slate-300" x-text="trade.duration_label"></td>
                                        <td class="px-6 py-4 text-sm font-bold font-mono text-white" x-text="`$${Number(trade.stake_amount).toFixed(2)}`"></td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center rounded-md bg-gray-900/50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 ring-1 ring-inset ring-gray-700/50 shadow-inner" x-text="trade.account_display_name"></span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <form :action="`/trades/${trade.id}/cancel`" method="POST" @submit.prevent="if(confirm('Cancel this pending signal?')) $el.submit()">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-red-400 ring-1 ring-red-500/30 bg-red-500/10 hover:bg-red-500 hover:text-white transition-all duration-200 shadow-md">
                                                    Cancel
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </template>

        {{-- Active Trades Grid Section --}}
        <div>
            <div class="mb-5 flex items-center gap-4">
                <h2 class="text-sm font-bold text-white uppercase tracking-widest flex items-center gap-2">
                    <svg class="h-4 w-4 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                    Live Operations
                </h2>
                <div class="h-px flex-1 bg-gray-700/50"></div>
            </div>

            <template x-if="active.length === 0 && pending.length === 0">
                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-gray-600/50 bg-gray-800/20 py-24 px-6 text-center backdrop-blur-md shadow-lg shadow-black/10">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-900/50 border border-gray-700/50 shadow-inner mb-6">
                        <svg class="h-8 w-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white tracking-tight">No active operations</h3>
                    <p class="mt-2 max-w-sm text-sm text-slate-400 font-medium leading-relaxed">
                        The Smart Engine is monitoring the market. Signals will execute here instantly.
                    </p>
                    <a href="{{ route('signals.index') }}" class="mt-8 inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-400 hover:-translate-y-0.5 transition-all duration-200">
                        View Live Market Signals
                    </a>
                </div>
            </template>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="trade in active" :key="trade.id">
                    <div class="group relative rounded-2xl border transition-all duration-300 overflow-hidden backdrop-blur-md"
                         :class="trade.status === 'executing' ? 'border-brand-500/40 bg-gray-800/60 shadow-[0_0_20px_rgba(14,165,233,0.1)]' : 'border-gray-700/50 bg-gray-800/40 shadow-lg shadow-black/20'">

                        {{-- Pulse indicator (Only when actually executing) --}}
                        <template x-if="trade.status === 'executing'">
                            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-brand-500 via-brand-400 to-brand-500 animate-gradient-x opacity-80"></div>
                        </template>

                        <div class="p-6 space-y-6">
                            {{-- Top Header Row: Asset & Status --}}
                            <div class="flex items-start justify-between gap-2 border-b border-gray-700/50 pb-4">
                                <span class="text-2xl font-bold text-white tracking-tight" x-text="trade.asset"></span>

                                {{-- Big Status Logic --}}
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-widest shadow-inner ring-1 ring-inset"
                                      :class="{
                                          'text-brand-400 bg-brand-400/10 ring-brand-400/20': trade.status === 'executing',
                                          'text-profit bg-profit/10 ring-profit/20': trade.status === 'won',
                                          'text-red-400 bg-red-500/10 ring-red-500/20': trade.status === 'lost',
                                          'text-amber-400 bg-amber-400/10 ring-amber-400/20': trade.status === 'pending',
                                          'text-slate-400 bg-gray-600/10 ring-gray-500/20': !['executing', 'won', 'lost', 'pending'].includes(trade.status)
                                      }">
                                    <template x-if="trade.status === 'executing'">
                                        <span class="relative flex h-1.5 w-1.5">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-brand-500"></span>
                                        </span>
                                    </template>
                                    <span x-text="trade.status === 'executing' ? 'Executing' : (trade.status === 'pending' ? 'Pending' : trade.status_label)"></span>
                                </span>
                            </div>

                            {{-- BIG Direction Badge --}}
                            <div class="flex items-center justify-center">
                                <span class="inline-flex items-center gap-2 rounded-xl w-full justify-center px-4 py-3 text-lg font-black uppercase tracking-widest shadow-inner ring-1 ring-inset"
                                      :class="trade.direction === 'buy' || trade.direction === 'call' ? 'bg-profit/10 text-profit ring-profit/20' : 'bg-red-500/10 text-red-400 ring-red-500/20'">
                                    <svg x-show="trade.direction === 'buy' || trade.direction === 'call'" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                    </svg>
                                    <svg x-show="trade.direction === 'sell' || trade.direction === 'put'" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" />
                                    </svg>
                                    <span x-text="trade.direction_label || trade.direction"></span>
                                </span>
                            </div>

                            {{-- 3-Column Info Grid: Stake, Duration, Payout --}}
                            <div class="grid grid-cols-3 gap-0 bg-gray-900/40 rounded-xl border border-gray-700/50 shadow-inner text-center py-3">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Stake</p>
                                    <p class="mt-1.5 text-base font-bold font-mono text-white" x-text="`$${Number(trade.stake_amount).toFixed(2)}`"></p>
                                </div>
                                <div class="border-x border-gray-700/50 px-2">
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Duration</p>
                                    <p class="mt-1.5 text-sm font-bold text-white" x-text="trade.duration_label"></p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Payout</p>
                                    <p class="mt-1.5 text-sm font-bold text-brand-400" x-text="trade.payout_percentage ? trade.payout_percentage + '%' : 'TBD'"></p>
                                </div>
                            </div>

                            {{-- Fixed 60fps Smooth Progress Bar --}}
                            <div class="pt-2">
                                <div class="flex justify-between items-center text-xs mb-2">
                                    <span class="text-[10px] font-bold uppercase tracking-widest"
                                          :class="trade.status === 'executing' ? 'text-brand-400' : 'text-slate-500'">
                                        Status
                                    </span>
                                    <span class="font-mono font-bold text-white" x-text="formatRemaining(trade)"></span>
                                </div>

                                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-900/80 shadow-inner border border-gray-700/50">
                                    {{-- Only animate progress bar if executing --}}
                                    <template x-if="trade.status === 'executing' && trade.executed_at">
                                        <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-400 transition-all duration-100 ease-linear"
                                             :style="`width: ${calculateProgress(trade)}%`"></div>
                                    </template>
                                    {{-- Full bar if completed --}}
                                    <template x-if="trade.status === 'won' || trade.status === 'lost' || trade.status === 'tie'">
                                        <div class="h-full rounded-full w-full"
                                             :class="trade.status === 'won' ? 'bg-profit' : (trade.status === 'lost' ? 'bg-red-500' : 'bg-gray-500')"></div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- ==================================================================================================== --}}
    {{-- TAB 2: TRADE HISTORY (Static view, unaffected by Alpine interval)                                    --}}
    {{-- ==================================================================================================== --}}
    <div x-show="currentTab === 'history'" x-cloak>
        @if($history->isEmpty())
            <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-gray-600/50 bg-gray-800/20 py-24 px-6 text-center backdrop-blur-md shadow-lg shadow-black/10">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-900/50 border border-gray-700/50 shadow-inner mb-6">
                    <svg class="h-8 w-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-white tracking-tight">No trade history</h3>
                <p class="mt-2 max-w-sm text-sm text-slate-400 font-medium leading-relaxed">Completed trades will appear here with their results and P&L.</p>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-700/50">
                        <thead>
                            <tr class="bg-gray-900/50">
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Asset</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Direction</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Duration</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">MTG</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Payout</th>
                                <th class="px-6 py-4 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">Stake</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Status</th>
                                <th class="px-6 py-4 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">P&L</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Closed</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/30">
                            @foreach($history as $trade)
                                <tr class="group transition-colors duration-200 hover:bg-gray-700/30">
                                    <td class="px-6 py-4"><span class="text-sm font-bold text-white tracking-tight">{{ $trade->asset }}</span></td>

                                    {{-- Big Direction Block --}}
                                    <td class="px-6 py-4">
                                        @php
                                            $dirValue = $trade->direction instanceof \App\Enums\TradeDirection
                                                ? $trade->direction->value
                                                : strtolower($trade->direction);
                                        @endphp
                                        <span class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-black uppercase tracking-widest shadow-inner ring-1 ring-inset {{ ($dirValue === 'buy' || $dirValue === 'call') ? 'bg-profit/10 text-profit ring-profit/20' : 'bg-red-500/10 text-red-400 ring-red-500/20' }}">
                                            @if($dirValue === 'buy' || $dirValue === 'call')
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" /></svg>
                                            @else
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" /></svg>
                                            @endif
                                            {{ strtoupper($dirValue) }}
                                        </span>
                                    </td>

                                    {{-- Duration --}}
                                    <td class="px-6 py-4 text-xs font-semibold text-slate-300">{{ $trade->duration_label }}</td>

                                    {{-- MTG Level --}}
                                    <td class="px-6 py-4 text-xs font-semibold">
                                        @php
                                            $mtgStep = $trade->current_step ?? $trade->martingale_step ?? 0;
                                        @endphp
                                        @if($mtgStep > 0)
                                            <span class="inline-flex items-center rounded-md bg-amber-400/10 px-2 py-1 text-[10px] font-bold uppercase tracking-widest text-amber-400 ring-1 ring-inset ring-amber-400/20 shadow-inner">
                                                Step {{ $mtgStep }}
                                            </span>
                                        @else
                                            <span class="text-slate-500">Normal</span>
                                        @endif
                                    </td>

                                    {{-- Payout Rate --}}
                                    <td class="px-6 py-4 text-xs font-bold text-brand-400 font-mono">
                                        {{ $trade->payout_percentage ? $trade->payout_percentage . '%' : '—' }}
                                    </td>

                                    <td class="px-6 py-4 text-right text-sm font-bold font-mono text-white">${{ number_format($trade->stake_amount, 2) }}</td>

                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest shadow-inner ring-1 ring-inset {{ $trade->status->badgeClass() }}">
                                            {{ $trade->status->label() }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-right">
                                        @if($trade->profit_loss !== null)
                                            <span class="text-sm font-bold font-mono tracking-tight {{ $trade->profit_loss > 0 ? 'text-profit' : ($trade->profit_loss < 0 ? 'text-red-400' : 'text-slate-400') }}">
                                                {{ $trade->profit_loss > 0 ? '+' : '' }}${{ number_format($trade->profit_loss, 2) }}
                                            </span>
                                        @else
                                            <span class="text-xs font-bold text-slate-600">—</span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 text-xs font-semibold text-slate-500">
                                        {{ $trade->closed_at ? $trade->closed_at->diffForHumans() : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($history->hasPages())
                    <div class="border-t border-gray-700/50 bg-gray-900/50 px-6 py-4">
                        {{ $history->withQueryString()->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('tradeDashboard', () => ({
        currentTab: '{{ $defaultTab ?? "active" }}',

        // Inject initial data directly via Blade to prevent layout shift on load
        pending: @json($pendingQueue->map->toSafeArray()),
        active: @json($activeTrades->map->toSafeArray()),
        summary: @json($todaySummary),

        isPolling: true,
        now: Date.now(),
        pollInterval: null,
        timerInterval: null,

        init() {
            // High-speed data polling from Laravel API
            this.pollInterval = setInterval(() => {
                if (this.currentTab === 'active') {
                    this.fetchActiveData();
                }
            }, 800);

            // 60fps local timer for buttery-smooth progress bars
            this.timerInterval = setInterval(() => {
                this.now = Date.now();
            }, 50);
        },

        async fetchActiveData() {
            try {
                const response = await fetch('{{ route("trades.api.active") }}');
                if (response.ok) {
                    const data = await response.json();
                    this.pending = data.pending;
                    this.active = data.active;
                    this.summary = data.summary;
                    this.isPolling = true;
                } else {
                    this.isPolling = false;
                }
            } catch (e) {
                this.isPolling = false;
                console.error('Polling connection lost.');
            }
        },

        // Client-side progress calculation
        calculateProgress(trade) {
            if (!trade.executed_at) return 0;

            // Parse UTC timestamp correctly across browsers
            const start = new Date(trade.executed_at + 'Z').getTime();
            const elapsed = (this.now - start) / 1000;
            const percent = (elapsed / trade.duration_seconds) * 100;

            return Math.min(Math.max(percent, 0), 100);
        },

        // Cleaned up Client-side countdown timer (No more NaN:NaN!)
        formatRemaining(trade) {
            // Handle statuses other than executing gracefully
            if (['won', 'lost', 'tie'].includes(trade.status)) return 'Completed';
            if (trade.status === 'pending') return 'Waiting...';
            if (!trade.executed_at) return 'Starting...';

            const start = new Date(trade.executed_at + 'Z').getTime();

            // Safety check for unparseable dates
            if (isNaN(start)) return 'Processing...';

            const expires = start + (trade.duration_seconds * 1000);
            const remaining = Math.max(0, Math.floor((expires - this.now) / 1000));

            if (remaining <= 0) return 'Processing Outcome...';

            const m = Math.floor(remaining / 60);
            const s = remaining % 60;

            return `${m}:${s.toString().padStart(2, '0')}`;
        }
    }));
});
</script>
@endpush
@endsection
