@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

{{-- ================================================================
     ALPINE DATA SCOPE - Bridges Python WebSocket/API to UI
     ================================================================ --}}
<div x-data="{
    data: window.liveData || {
        trading_state: { account: {}, open_trades: [], recent_history: [] },
        analytics: { report: { overall: {}, metadata: {} } }
    }
}" class="pb-6">

    {{-- ================================================================
         Page Header
         ================================================================ --}}
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">
                👋 Welcome back,
                <span class="text-brand-400">{{ auth()->user()->name }}</span>
            </h1>
            <p class="mt-1 text-sm text-slate-400">
                {{ now()->format('l, F j Y') }}
                &nbsp;·&nbsp;
                Live Trading Overview
            </p>
        </div>

        {{-- Live indicator --}}
        <div class="flex items-center gap-2 text-sm text-slate-400">
            <span class="relative flex h-2.5 w-2.5">
                <span class="absolute inline-flex h-full w-full rounded-full bg-profit opacity-75 animate-ping"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-profit"></span>
            </span>
            <span x-text="data.trading_state?.account_sync?.synchronized ? 'System Synchronized' : 'System Live'">System Live</span>
        </div>
    </div>

    {{-- ================================================================
         TOP ROW — KPI Cards
         ================================================================ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

        {{-- KPI 1: Account Balance --}}
        <div class="relative rounded-2xl overflow-hidden border border-brand-500/30 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20">
            <div class="absolute inset-0 bg-gradient-to-br from-brand-500/10 to-transparent pointer-events-none"></div>
            <div class="relative px-6 py-6 flex flex-col h-full justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Total Balance</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500/20 text-xl shadow-inner shadow-brand-500/20">💰</span>
                    </div>
                    <p class="text-3xl font-bold font-mono text-brand-400 tracking-tight"
                       x-text="'$' + Number(data.trading_state?.account?.balance ?? 0).toFixed(2)">
                        $0.00
                    </p>
                </div>
                <div class="mt-5 pt-4 border-t border-gray-700/60">
                    <p class="text-xs text-slate-400 font-medium">Live connected broker total</p>
                </div>
            </div>
        </div>

        {{-- KPI 2: Today vs Overall P&L --}}
        <div class="relative rounded-2xl overflow-hidden border bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20"
             :class="(data.trading_state?.account?.daily_profit ?? 0) >= 0 ? 'border-profit/30' : 'border-red-500/30'">
            <div class="absolute inset-0 bg-gradient-to-br pointer-events-none"
                 :class="(data.trading_state?.account?.daily_profit ?? 0) >= 0 ? 'from-profit/10' : 'from-red-500/10'"></div>
            <div class="relative px-6 py-6 flex flex-col h-full justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Today's P&L</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl text-xl shadow-inner"
                              :class="(data.trading_state?.account?.daily_profit ?? 0) >= 0 ? 'bg-profit/20 shadow-profit/20' : 'bg-red-500/20 shadow-red-500/20'"
                              x-text="(data.trading_state?.account?.daily_profit ?? 0) >= 0 ? '📈' : '📉'">
                        </span>
                    </div>
                    <p class="text-3xl font-bold font-mono tracking-tight"
                       :class="(data.trading_state?.account?.daily_profit ?? 0) >= 0 ? 'text-profit' : 'text-red-400'"
                       x-text="((data.trading_state?.account?.daily_profit ?? 0) >= 0 ? '+$' : '-$') + Math.abs(data.trading_state?.account?.daily_profit ?? 0).toFixed(2)">
                        $0.00
                    </p>
                </div>

                <div class="mt-5 pt-4 border-t border-gray-700/60 flex justify-between items-center text-xs">
                    <span class="text-slate-400 font-medium">All-Time P&L:</span>
                    <span class="font-mono font-bold text-sm tracking-wide"
                          :class="(data.analytics?.report?.overall?.total_profit ?? 0) >= 0 ? 'text-profit' : 'text-red-400'"
                          x-text="((data.analytics?.report?.overall?.total_profit ?? 0) >= 0 ? '+$' : '-$') + Math.abs(data.analytics?.report?.overall?.total_profit ?? 0).toFixed(2)">
                        $0.00
                    </span>
                </div>
            </div>
        </div>

        {{-- KPI 3: Overall Win Rate (From Analytics Report) --}}
        <div class="relative rounded-2xl overflow-hidden border bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20"
             :class="(data.analytics?.report?.overall?.win_rate ?? 0) >= 55 ? 'border-profit/30' : ((data.analytics?.report?.overall?.win_rate ?? 0) >= 45 ? 'border-amber-500/30' : 'border-red-500/30')">
            <div class="absolute inset-0 bg-gradient-to-br pointer-events-none"
                 :class="(data.analytics?.report?.overall?.win_rate ?? 0) >= 55 ? 'from-profit/10' : ((data.analytics?.report?.overall?.win_rate ?? 0) >= 45 ? 'from-amber-500/10' : 'from-red-500/10')"></div>
            <div class="relative px-6 py-6 flex flex-col h-full justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Overall Win Rate</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl text-xl shadow-inner"
                              :class="(data.analytics?.report?.overall?.win_rate ?? 0) >= 55 ? 'bg-profit/20 shadow-profit/20' : ((data.analytics?.report?.overall?.win_rate ?? 0) >= 45 ? 'bg-amber-500/20 shadow-amber-500/20' : 'bg-red-500/20 shadow-red-500/20')">🎯</span>
                    </div>
                    <p class="text-3xl font-bold font-mono tracking-tight"
                       :class="(data.analytics?.report?.overall?.win_rate ?? 0) >= 55 ? 'text-profit' : ((data.analytics?.report?.overall?.win_rate ?? 0) >= 45 ? 'text-amber-400' : 'text-red-400')"
                       x-text="Number(data.analytics?.report?.overall?.win_rate ?? 0).toFixed(1) + '%'">
                        0.0%
                    </p>
                </div>

                <div class="mt-5 pt-4 border-t border-gray-700/60 flex justify-between items-center text-xs">
                    <span class="text-slate-400 font-medium">Total Signals Validated:</span>
                    <span class="font-mono font-bold text-sm tracking-wide text-white"
                          x-text="data.analytics?.report?.metadata?.total_signals ?? 0">
                        0
                    </span>
                </div>
            </div>
        </div>

        {{-- KPI 4: Active Trades Count --}}
        <div class="relative rounded-2xl overflow-hidden border border-brand-500/30 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20">
            <div class="absolute inset-0 bg-gradient-to-br from-brand-500/10 to-transparent pointer-events-none"></div>
            <div class="relative px-6 py-6 flex flex-col h-full justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Active Trades</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500/20 text-xl shadow-inner shadow-brand-500/20">⚡</span>
                    </div>
                    <p class="text-3xl font-bold font-mono text-brand-400 tracking-tight"
                       x-text="data.trading_state?.open_trades?.length ?? 0">
                        0
                    </p>
                    <p class="mt-1.5 text-xs text-slate-400 font-medium">Executing or pending right now</p>
                </div>

                <div class="mt-5 pt-4 border-t border-gray-700/60 flex items-center gap-2">
                    <template x-if="(data.trading_state?.open_trades?.length ?? 0) > 0">
                        <div class="flex items-center gap-2">
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75 animate-ping"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-brand-500"></span>
                            </span>
                            <span class="text-xs text-brand-400 font-bold uppercase tracking-wide">Engine Active</span>
                        </div>
                    </template>
                    <template x-if="(data.trading_state?.open_trades?.length ?? 0) === 0">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-2.5 w-2.5 rounded-full bg-gray-600"></span>
                            <span class="text-xs text-slate-400 font-medium">No open positions</span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- ================================================================
         MIDDLE ROW — Live Open Trades + Recent History
         ================================================================ --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">

        {{-- ---- LEFT: Live Open Trades ---- --}}
        <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden flex flex-col">
            <div class="flex items-center justify-between border-b border-gray-700/60 px-6 py-5 bg-gray-900/20">
                <div class="flex items-center gap-3">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="absolute inline-flex h-full w-full rounded-full bg-profit opacity-75 animate-ping"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-profit"></span>
                    </span>
                    <h2 class="text-base font-bold text-white tracking-wide">Live Open Trades</h2>
                </div>
                <a href="/cockpit" class="text-xs font-semibold text-brand-400 hover:text-brand-300 transition-colors flex items-center gap-1">
                    View Command Center <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            {{-- Empty State --}}
            <template x-if="(data.trading_state?.open_trades?.length ?? 0) === 0">
                <div class="flex flex-col items-center justify-center py-16 text-center px-6 flex-1">
                    <p class="text-sm font-medium text-slate-400">No active positions currently executing.</p>
                </div>
            </template>

            {{-- Populated State --}}
            <template x-if="(data.trading_state?.open_trades?.length ?? 0) > 0">
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-700/40 bg-gray-900/40">
                                <th class="px-6 py-3.5 text-left text-slate-400 font-semibold tracking-wide">Asset</th>
                                <th class="px-6 py-3.5 text-left text-slate-400 font-semibold tracking-wide">Direction</th>
                                <th class="px-6 py-3.5 text-right text-slate-400 font-semibold tracking-wide">Stake</th>
                                <th class="px-6 py-3.5 text-center text-slate-400 font-semibold tracking-wide">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/40">
                            <template x-for="trade in (data.trading_state?.open_trades || [])" :key="trade.id || trade.asset">
                                <tr class="hover:bg-gray-700/20 transition-colors">
                                    <td class="px-6 py-4 font-mono font-bold text-white tracking-tight" x-text="trade.asset"></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-bold uppercase tracking-wider"
                                              :class="(trade.direction.toLowerCase() === 'call' || trade.direction.toLowerCase() === 'buy') ? 'bg-profit/10 text-profit border border-profit/20' : 'bg-red-500/10 text-red-400 border border-red-500/20'"
                                              x-text="trade.direction.toUpperCase()">
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right font-mono text-slate-300 font-medium" x-text="'$' + Number(trade.stake_amount || 0).toFixed(2)"></td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 bg-brand-500/10 text-brand-400 text-xs font-bold uppercase tracking-wide border border-brand-500/20">
                                            <span class="relative flex h-1.5 w-1.5">
                                                <span class="absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75 animate-ping"></span>
                                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-brand-500"></span>
                                            </span>
                                            Executing
                                        </span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>

        {{-- ---- RIGHT: Recent Closed Trade History ---- --}}
        <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden flex flex-col">
            <div class="flex items-center justify-between border-b border-gray-700/60 px-6 py-5 bg-gray-900/20">
                <h2 class="text-base font-bold text-white tracking-wide flex items-center gap-2">📋 Recent History</h2>
                <a href="{{ route('analytics.index') }}" class="text-xs font-semibold text-brand-400 hover:text-brand-300 transition-colors flex items-center gap-1">
                    Full Analytics <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            {{-- Empty State --}}
            <template x-if="(data.trading_state?.recent_history?.length ?? 0) === 0">
                <div class="flex flex-col items-center justify-center py-16 text-center px-6 flex-1">
                    <p class="text-sm font-medium text-slate-400">No closed trades yet.</p>
                </div>
            </template>

            {{-- Populated State --}}
            <template x-if="(data.trading_state?.recent_history?.length ?? 0) > 0">
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-700/40 bg-gray-900/40">
                                <th class="px-6 py-3.5 text-left text-slate-400 font-semibold tracking-wide">Asset</th>
                                <th class="px-6 py-3.5 text-right text-slate-400 font-semibold tracking-wide">Stake</th>
                                <th class="px-6 py-3.5 text-right text-slate-400 font-semibold tracking-wide">P&L</th>
                                <th class="px-6 py-3.5 text-center text-slate-400 font-semibold tracking-wide">Result</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/40">
                            <template x-for="trade in (data.trading_state?.recent_history || [])" :key="trade.id || Math.random()">
                                <tr class="transition-colors"
                                    :class="trade.status === 'won' ? 'bg-profit/5 hover:bg-profit/10' : (trade.status === 'lost' ? 'bg-red-500/5 hover:bg-red-500/10' : 'hover:bg-gray-700/30')">
                                    <td class="px-6 py-4 font-mono font-bold text-white tracking-tight" x-text="trade.asset"></td>
                                    <td class="px-6 py-4 text-right font-mono text-slate-400 font-medium" x-text="'$' + Number(trade.stake_amount || 0).toFixed(2)"></td>
                                    <td class="px-6 py-4 text-right font-mono font-bold tracking-tight"
                                        :class="(trade.profit_loss || 0) > 0 ? 'text-profit' : ((trade.profit_loss || 0) < 0 ? 'text-red-400' : 'text-slate-400')"
                                        x-text="((trade.profit_loss || 0) >= 0 ? '+$' : '-$') + Math.abs(trade.profit_loss || 0).toFixed(2)">
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider"
                                              :class="trade.status === 'won' ? 'bg-profit/10 text-profit border border-profit/20' : (trade.status === 'lost' ? 'bg-red-500/10 text-red-400 border border-red-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20')"
                                              x-text="trade.status.toUpperCase()">
                                        </span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </div>

    {{-- ================================================================
         BOTTOM ROW — Quick Actions Bar
         ================================================================ --}}
    <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
        <div class="border-b border-gray-700/60 px-6 py-4 bg-gray-900/20">
            <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400">⚡ Quick Actions</h2>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 divide-x divide-y divide-gray-700/40 sm:divide-y-0">

            {{-- Action 1: Signals --}}
            <a href="/signals" class="group flex flex-col items-center justify-center gap-3 px-6 py-8 transition-all duration-200 hover:bg-brand-500/5">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500/10 border border-brand-500/20 transition-all duration-200 group-hover:bg-brand-500/20 group-hover:border-brand-500/40 group-hover:-translate-y-1 group-hover:shadow-lg group-hover:shadow-brand-500/20">
                    <span class="text-2xl">📡</span>
                </div>
                <div class="text-center">
                    <p class="text-sm font-bold text-white group-hover:text-brand-400 transition-colors">Signals</p>
                    <p class="text-xs text-slate-500 mt-1 font-medium">Live opportunities</p>
                </div>
            </a>

            {{-- Action 2: Trades --}}
            <a href="/trades" class="group flex flex-col items-center justify-center gap-3 px-6 py-8 transition-all duration-200 hover:bg-brand-500/5">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500/10 border border-brand-500/20 transition-all duration-200 group-hover:bg-brand-500/20 group-hover:border-brand-500/40 group-hover:-translate-y-1 group-hover:shadow-lg group-hover:shadow-brand-500/20">
                    <span class="text-2xl">🧾</span>
                </div>
                <div class="text-center">
                    <p class="text-sm font-bold text-white group-hover:text-brand-400 transition-colors">Trades</p>
                    <p class="text-xs text-slate-500 mt-1 font-medium">Full log history</p>
                </div>
            </a>

            {{-- Action 3: Analytics --}}
            <a href="{{ route('analytics.index') }}" class="group flex flex-col items-center justify-center gap-3 px-6 py-8 transition-all duration-200 hover:bg-brand-500/5">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500/10 border border-brand-500/20 transition-all duration-200 group-hover:bg-brand-500/20 group-hover:border-brand-500/40 group-hover:-translate-y-1 group-hover:shadow-lg group-hover:shadow-brand-500/20">
                    <span class="text-2xl">📈</span>
                </div>
                <div class="text-center">
                    <p class="text-sm font-bold text-white group-hover:text-brand-400 transition-colors">Analytics</p>
                    <p class="text-xs text-slate-500 mt-1 font-medium">Performance data</p>
                </div>
            </a>

            {{-- Action 4: Command Center --}}
            <a href="/cockpit" class="group flex flex-col items-center justify-center gap-3 px-6 py-8 transition-all duration-200 hover:bg-brand-500/5">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500/10 border border-brand-500/20 transition-all duration-200 group-hover:bg-brand-500/20 group-hover:border-brand-500/40 group-hover:-translate-y-1 group-hover:shadow-lg group-hover:shadow-brand-500/20">
                    <span class="text-2xl">⚡</span>
                </div>
                <div class="text-center">
                    <p class="text-sm font-bold text-white group-hover:text-brand-400 transition-colors">Commands</p>
                    <p class="text-xs text-slate-500 mt-1 font-medium">Live bot controls</p>
                </div>
            </a>

        </div>
    </div>

</div>

@endsection
