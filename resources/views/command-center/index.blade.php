{{-- resources/views/command-center/index.blade.php --}}

@extends('layouts.app')

@section('title', 'Live Command Center')

@section('content')

<div
    x-data="commandCenter(
        {{ Js::from($initialPayload) }},
        {{ $accountId ?? 'null' }}
    )"
    x-init="startPolling"
    @beforeunload.window="stopPolling"
    class="space-y-6 max-w-[1600px] mx-auto"
>

    {{-- ==============================================================
         TOP BAR — Header + Bot Status + Global Controls
         ============================================================== --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">

        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span class="text-brand-400">⚡</span> Live Command Center
                {{-- Live pulse indicator --}}
                <span class="relative flex h-2.5 w-2.5 ml-1">
                    <span class="absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5 font-medium">
                Live real-time feed (1s interval) —
                <span x-text="'Last update: ' + lastUpdated" class="text-brand-400 font-mono tracking-tight"></span>
            </p>
        </div>

        {{-- Emergency Controls --}}
        <div class="flex items-center gap-3 flex-wrap">

            {{-- Pause (YELLOW) --}}
            <button
                @click="sendCommand('pause')"
                :disabled="commanding"
                class="inline-flex items-center gap-2 rounded-xl border border-yellow-500/40 bg-yellow-500/10 px-5 py-2.5 text-sm font-bold text-yellow-400 hover:bg-yellow-500/20 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-lg shadow-black/10"
            >
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                Pause Assistant
            </button>

            {{-- Resume (GREEN) --}}
            <button
                @click="sendCommand('resume')"
                :disabled="commanding"
                class="inline-flex items-center gap-2 rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-5 py-2.5 text-sm font-bold text-emerald-400 hover:bg-emerald-500/20 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-lg shadow-black/10"
            >
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd"/>
                </svg>
                Resume
            </button>

            {{-- Emergency Stop (RED) --}}
            <button
                @click="confirmEmergencyStop"
                :disabled="commanding"
                class="inline-flex items-center gap-2 rounded-xl border border-red-500/50 bg-red-500/10 px-5 py-2.5 text-sm font-bold text-red-400 hover:bg-red-500/20 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-[0_0_15px_rgba(239,68,68,0.2)]"
            >
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                🚨 Emergency Stop
            </button>
        </div>
    </div>

    {{-- Command feedback toast --}}
    <div
        x-show="commandMsg"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="rounded-xl border backdrop-blur-md px-5 py-3.5 text-sm font-bold shadow-lg"
        :class="commandSuccess
            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-400 shadow-emerald-500/10'
            : 'border-red-500/30 bg-red-500/10 text-red-400 shadow-red-500/10'"
        x-text="commandMsg"
        x-cloak
    ></div>

    {{-- ==============================================================
         MAIN GRID LAYOUT
         ============================================================== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">

        {{-- ---- STAT CARD: Bot Status ---- --}}
        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md px-6 py-5 shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-indigo-500/10 to-transparent pointer-events-none"></div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400 mb-4">
                Trade Assistant
            </p>
            <div class="flex items-center gap-3">
                {{-- DYNAMIC COLOR DOTS (Green/Yellow/Red) --}}
                <div class="relative flex h-3.5 w-3.5 shrink-0">
                    <span class="absolute inline-flex h-full w-full rounded-full opacity-75"
                          :class="{
                              'bg-emerald-400 animate-ping': data.bot_status?.status === 'running',
                              'bg-yellow-400 animate-pulse': data.bot_status?.status === 'paused',
                              'bg-red-400': data.bot_status?.status === 'stopped' || !data.bot_status?.online || data.bot_status?.status === 'offline'
                          }"
                    ></span>
                    <span class="relative inline-flex rounded-full h-3.5 w-3.5"
                          :class="{
                              'bg-emerald-500': data.bot_status?.status === 'running',
                              'bg-yellow-500': data.bot_status?.status === 'paused',
                              'bg-red-500': data.bot_status?.status === 'stopped' || !data.bot_status?.online || data.bot_status?.status === 'offline'
                          }"
                    ></span>
                </div>
                {{-- DYNAMIC TEXT COLOR --}}
                <span class="text-xl font-bold capitalize tracking-wide transition-colors"
                      :class="{
                          'text-emerald-400': data.bot_status?.status === 'running',
                          'text-yellow-400': data.bot_status?.status === 'paused',
                          'text-red-400': data.bot_status?.status === 'stopped' || !data.bot_status?.online || data.bot_status?.status === 'offline'
                      }"
                      x-text="data.bot_status?.status ?? 'Unknown'"></span>
            </div>
            <dl class="mt-4 space-y-2 text-xs text-slate-400 font-medium border-t border-gray-700/50 pt-3">
                <div class="flex justify-between">
                    <dt>PID</dt>
                    <dd class="font-mono text-white" x-text="data.bot_status?.pid ?? '—'"></dd>
                </div>
                <div class="flex justify-between">
                    <dt>Version</dt>
                    <dd class="font-mono text-brand-400" x-text="data.bot_status?.version ?? '—'"></dd>
                </div>
                <div class="flex justify-between">
                    <dt>Last Signal</dt>
                    <dd class="font-mono text-white text-right max-w-[120px] truncate"
                        x-text="data.bot_status?.last_signal_at
                            ? new Date(data.bot_status.last_signal_at).toLocaleTimeString()
                            : '—'">
                    </dd>
                </div>
            </dl>
        </div>

        {{-- ---- STAT CARD: Today's P&L ---- --}}
        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md px-6 py-5 shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-profit/5 to-transparent pointer-events-none"></div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400 mb-3">
                Today's Session
            </p>
            <p class="text-3xl font-bold font-mono tracking-tight"
               :class="(data.today_pnl?.total_pnl ?? 0) >= 0 ? 'text-profit' : 'text-red-400'"
               x-text="((data.today_pnl?.total_pnl ?? 0) >= 0 ? '+$' : '-$') + Math.abs(data.today_pnl?.total_pnl ?? 0).toFixed(2)">
            </p>
            <dl class="mt-4 grid grid-cols-3 gap-2 text-xs text-center border-t border-gray-700/50 pt-3">
                <div class="rounded-xl bg-gray-900/40 border border-gray-700/30 p-2">
                    <dt class="text-[10px] uppercase tracking-widest text-slate-500 font-bold mb-0.5">Trades</dt>
                    <dd class="font-bold text-white font-mono" x-text="data.today_pnl?.total_trades ?? 0"></dd>
                </div>
                <div class="rounded-xl bg-profit/5 border border-profit/10 p-2 shadow-inner">
                    <dt class="text-[10px] uppercase tracking-widest text-profit font-bold mb-0.5">Wins</dt>
                    <dd class="font-bold text-profit font-mono" x-text="data.today_pnl?.total_wins ?? 0"></dd>
                </div>
                <div class="rounded-xl bg-brand-500/5 border border-brand-500/10 p-2 shadow-inner">
                    <dt class="text-[10px] uppercase tracking-widest text-brand-400 font-bold mb-0.5">Win %</dt>
                    <dd class="font-bold text-brand-400 font-mono" x-text="(data.today_pnl?.win_rate ?? 0) + '%'"></dd>
                </div>
            </dl>
        </div>

        {{-- ---- STAT CARD: Open Positions ---- --}}
        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md px-6 py-5 shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-brand-500/10 to-transparent pointer-events-none"></div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400 mb-3">
                Active Positions
            </p>
            <p class="text-3xl font-bold text-brand-400 font-mono tracking-tight"
               x-text="(data.active_trades ?? []).length"></p>
            <dl class="mt-4 space-y-2 text-xs text-slate-400 font-medium border-t border-gray-700/50 pt-3">
                <div class="flex justify-between">
                    <dt>All-Time Trades</dt>
                    <dd class="font-mono text-white" x-text="data.trade_stats?.total_all_time ?? 0"></dd>
                </div>
                <div class="flex justify-between">
                    <dt>Avg Stake</dt>
                    <dd class="font-mono text-brand-400" x-text="'$' + (data.trade_stats?.avg_stake ?? 0).toFixed(2)"></dd>
                </div>
                <div class="flex justify-between">
                    <dt>Best Trade</dt>
                    <dd class="font-mono text-profit font-bold" x-text="'+$' + (data.trade_stats?.best_trade_pnl ?? 0).toFixed(2)"></dd>
                </div>
            </dl>
        </div>

        {{-- ---- STAT CARD: Overall Risk ---- --}}
        <div class="relative rounded-2xl border overflow-hidden bg-gray-800/40 backdrop-blur-md px-6 py-5 shadow-lg shadow-black/20"
             :class="{
                 'border-red-500/50 shadow-[0_0_20px_rgba(239,68,68,0.15)]':    overallRisk === 'breached',
                 'border-amber-500/40 shadow-[0_0_20px_rgba(245,158,11,0.1)]': overallRisk === 'warning',
                 'border-gray-700/60':   overallRisk === 'safe' || overallRisk === 'unconfigured',
             }">
            <div class="absolute inset-0 pointer-events-none bg-gradient-to-br"
                 :class="{
                     'from-red-500/10':    overallRisk === 'breached',
                     'from-amber-500/10':  overallRisk === 'warning',
                     'from-profit/5':      overallRisk === 'safe',
                 }">
            </div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400 mb-3">
                Risk Management
            </p>
            <p class="text-2xl font-bold capitalize tracking-tight"
               :class="{
                   'text-red-400':     overallRisk === 'breached',
                   'text-amber-400':   overallRisk === 'warning',
                   'text-profit':      overallRisk === 'safe',
                   'text-slate-400':   overallRisk === 'unconfigured',
               }"
               x-text="overallRisk">
            </p>

            <div class="mt-4 space-y-3 border-t border-gray-700/50 pt-3">
                <template x-for="rs in (data.risk_summaries ?? [])" :key="rs.account_id">
                    <div class="flex items-center justify-between text-xs font-medium">
                        <span class="text-slate-300 truncate max-w-[90px]" x-text="accountName(rs.account_id)"></span>
                        <span class="flex items-center gap-1.5">
                            <span x-show="rs.is_circuit_broken" class="text-red-400 text-[10px] uppercase tracking-widest font-bold bg-red-500/10 px-2 py-0.5 rounded border border-red-500/20">
                                ⚡ Locked
                            </span>
                            <span x-show="!rs.is_circuit_broken && rs.configured" class="font-mono font-bold"
                                  :class="{
                                      'text-red-400':     rs.overall_status === 'breached',
                                      'text-amber-400':   rs.overall_status === 'warning',
                                      'text-profit':      rs.overall_status === 'safe',
                                  }"
                                  x-text="Math.max(rs.loss_pct, rs.trade_pct).toFixed(0) + '%'">
                            </span>
                            <span x-show="!rs.configured" class="text-slate-500 text-[10px] font-bold uppercase tracking-widest">
                                N/A
                            </span>
                        </span>
                    </div>
                </template>
                <p x-show="(data.risk_summaries ?? []).length === 0" class="text-xs text-slate-500 italic">No risk limits set.</p>
            </div>
        </div>
    </div>

    {{-- ==============================================================
         BOTTOM GRID — Active Trades + Signal Feed
         ============================================================== --}}
    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6">

        {{-- ============================================================
             Active Trades Table (3/5 width on XL)
             ============================================================ --}}
        <div class="xl:col-span-3 rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden flex flex-col">
            <div class="flex items-center justify-between px-6 py-5 border-b border-gray-700/60 bg-gray-900/40">
                <p class="text-base font-bold text-white tracking-wide flex items-center gap-2">
                    <span class="text-brand-400">📊</span> Execution Feed
                    <span class="ml-2 rounded-full bg-brand-500/10 border border-brand-500/20 text-brand-400 text-xs px-2.5 py-0.5 font-mono"
                          x-text="(data.active_trades ?? []).length"></span>
                </p>
                <span class="text-[10px] font-bold text-brand-400 tracking-widest uppercase">Live Market</span>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-700/40 bg-gray-900/20">
                            <th class="px-6 py-3.5 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Account</th>
                            <th class="px-6 py-3.5 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Asset</th>
                            <th class="px-6 py-3.5 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Action</th>
                            <th class="px-6 py-3.5 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">Stake</th>
                            <th class="px-6 py-3.5 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">Live P&L</th>
                            <th class="px-6 py-3.5 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">Timer</th>
                            <th class="px-6 py-3.5 text-center text-[10px] font-bold uppercase tracking-widest text-slate-400">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/40">
                        <template x-for="trade in (data.active_trades ?? [])" :key="trade.id">
                            <tr class="hover:bg-gray-700/30 transition-colors">
                                <td class="px-6 py-4 text-slate-300 font-medium truncate max-w-[120px]" x-text="trade.account_name"></td>
                                <td class="px-6 py-4 font-mono font-bold text-white tracking-tight" x-text="trade.symbol"></td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest border shadow-inner"
                                          :class="trade.direction.toLowerCase() === 'buy' || trade.direction.toLowerCase() === 'call'
                                              ? 'bg-profit/10 text-profit border-profit/20'
                                              : 'bg-red-500/10 text-red-400 border-red-500/20'"
                                          x-text="trade.direction">
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-slate-300 font-bold tracking-tight" x-text="'$' + (trade.stake ?? 0).toFixed(2)"></td>
                                <td class="px-6 py-4 text-right font-mono font-bold tracking-tight"
                                    :class="(trade.current_pnl ?? 0) >= 0 ? 'text-profit' : 'text-red-400'"
                                    x-text="((trade.current_pnl ?? 0) >= 0 ? '+$' : '-$') + Math.abs(trade.current_pnl ?? 0).toFixed(2)">
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-slate-400 font-medium" x-text="trade.duration_mins !== null ? trade.duration_mins + 'm' : '—'"></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 bg-brand-500/10 border border-brand-500/20 text-brand-400 text-[10px] font-bold uppercase tracking-widest shadow-inner">
                                        <span class="relative flex h-1.5 w-1.5">
                                            <span class="absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75 animate-ping"></span>
                                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-brand-500"></span>
                                        </span>
                                        <span x-text="trade.status"></span>
                                    </span>
                                </td>
                            </tr>
                        </template>
                        {{-- Empty state --}}
                        <tr x-show="(data.active_trades ?? []).length === 0">
                            <td colspan="7" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-500">
                                    <svg class="h-8 w-8 mb-3 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                    <span class="text-sm font-medium">System ready. Awaiting market execution.</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ============================================================
             Signal Feed (2/5 width on XL)
             ============================================================ --}}
        <div class="xl:col-span-2 rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden flex flex-col">
            <div class="flex items-center justify-between px-6 py-5 border-b border-gray-700/60 bg-gray-900/40 shrink-0">
                <p class="text-base font-bold text-white tracking-wide flex items-center gap-2">
                    <span class="text-indigo-400">📡</span> Intercepted Signals
                    <span class="ml-2 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 text-xs px-2.5 py-0.5 font-mono"
                          x-text="(data.signal_feed ?? []).length"></span>
                </p>
                <span class="text-[10px] font-bold text-indigo-400 tracking-widest uppercase">Node Stream</span>
            </div>

            <div class="overflow-y-auto flex-1 custom-scrollbar" style="max-height: 550px;">
                <template x-for="signal in (data.signal_feed ?? [])" :key="signal.id">
                    <div class="flex items-start gap-4 px-6 py-5 border-b border-gray-700/30 hover:bg-gray-700/20 transition-colors">

                        {{-- Direction Badge --}}
                        <div class="mt-1 shrink-0">
                            <span class="inline-flex items-center justify-center w-14 rounded-lg border text-xs font-bold py-1.5 uppercase tracking-wide shadow-inner"
                                  :class="{
                                      'bg-profit/10 text-profit border-profit/20': signal.direction && (signal.direction.toLowerCase() === 'buy' || signal.direction.toLowerCase() === 'call'),
                                      'bg-red-500/10 text-red-400 border-red-500/20': signal.direction && (signal.direction.toLowerCase() === 'sell' || signal.direction.toLowerCase() === 'put'),
                                      'bg-gray-700/40 text-slate-400 border-gray-600/30': !signal.direction || !['buy','sell','call','put'].includes(signal.direction.toLowerCase()),
                                  }"
                                  x-text="signal.direction ?? 'RAW'">
                            </span>
                        </div>

                        {{-- Signal Details --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <span class="font-mono font-bold text-base text-white tracking-tight truncate" x-text="signal.symbol ?? 'UNKNOWN'"></span>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500 shrink-0"
                                      x-text="signal.age_mins !== null ? Math.max(0, Math.round(Math.abs(signal.age_mins))) + ' MINS AGO' : 'JUST NOW'">
                                </span>
                            </div>

                            {{-- 🔥 CLEANED RAW MESSAGE TEXT 🔥 --}}
                            <div class="bg-gray-900/80 rounded-xl border border-gray-700/50 p-4 shadow-inner">
                                <p class="text-[13px] text-slate-300 font-medium leading-relaxed break-words whitespace-pre-line"
                                   x-html="formatMessage(signal.raw_message ?? signal.message)"></p>
                            </div>

                            <div class="flex items-center justify-between mt-3 pt-3 border-t border-gray-700/30">
                                <span class="text-[10px] text-indigo-400 font-bold tracking-widest uppercase flex items-center gap-1.5">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/></svg>
                                    <span x-text="signal.source ?? 'Telegram'"></span>
                                </span>
                                <span class="text-[10px] rounded-md px-2 py-0.5 font-bold uppercase tracking-widest border shadow-inner"
                                      :class="{
                                          'bg-profit/10 text-profit border-profit/20': signal.status === 'executed',
                                          'bg-amber-500/10 text-amber-400 border-amber-500/20': signal.status === 'pending',
                                          'bg-red-500/10 text-red-400 border-red-500/20': signal.status === 'failed',
                                          'bg-gray-500/10 text-slate-400 border-gray-600/30': signal.status === 'skipped',
                                      }"
                                      x-text="signal.status ?? 'Received'">
                                </span>
                            </div>

                            {{-- Confidence bar --}}
                            <div x-show="signal.confidence !== null" class="mt-4 bg-gray-900/40 rounded-lg p-3 border border-gray-700/30">
                                <div class="flex justify-between items-end mb-2">
                                    <span class="text-[10px] text-slate-500 font-bold uppercase tracking-widest">AI Confidence</span>
                                    <span class="text-xs text-indigo-400 font-mono font-bold" x-text="(signal.confidence ?? 0) + '%'"></span>
                                </div>
                                <div class="w-full bg-gray-800 rounded-full h-1.5 border border-gray-700/50 overflow-hidden">
                                    <div class="h-full rounded-full bg-indigo-500 shadow-[0_0_10px_rgba(99,102,241,0.5)] transition-all duration-500"
                                         :style="'width: ' + (signal.confidence ?? 0) + '%'">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Empty state --}}
                <div x-show="(data.signal_feed ?? []).length === 0" class="flex flex-col items-center justify-center py-24 text-center text-slate-500">
                    <div class="h-14 w-14 rounded-2xl bg-gray-800 border border-gray-700/50 flex items-center justify-center mb-4 shadow-inner">
                        <svg class="h-7 w-7 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0"/>
                        </svg>
                    </div>
                    <p class="text-sm font-medium tracking-wide">Node connected. Awaiting signals.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ==============================================================
         Risk Status Bar (Full Width)
         ============================================================== --}}
    <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md px-6 py-5 shadow-lg shadow-black/20 mt-6">
        <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400 mb-5 flex items-center gap-2">
            <span class="text-slate-300">🛡️</span> Security Protocols
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            <template x-for="rs in (data.risk_summaries ?? [])" :key="rs.account_id">
                <div class="rounded-xl border px-5 py-4 bg-gray-900/40 shadow-inner"
                     :class="{
                         'border-red-500/40 shadow-[0_0_15px_rgba(239,68,68,0.1)]':  rs.overall_status === 'breached',
                         'border-amber-500/30': rs.overall_status === 'warning',
                         'border-gray-700/50':  rs.overall_status === 'safe' || rs.overall_status === 'unconfigured',
                     }">
                    <div class="flex items-center justify-between mb-4 border-b border-gray-700/40 pb-3">
                        <p class="text-sm font-bold text-white tracking-wide truncate max-w-[120px]" x-text="accountName(rs.account_id)"></p>
                        <span x-show="rs.is_circuit_broken" class="text-[10px] font-bold uppercase tracking-widest text-red-400 bg-red-500/10 border border-red-500/20 px-2 py-0.5 rounded shadow-inner shrink-0">
                            ⚡ System Locked
                        </span>
                        <span x-show="!rs.is_circuit_broken" class="text-[10px] font-bold uppercase tracking-widest shrink-0 px-2 py-0.5 rounded border shadow-inner"
                              :class="{
                                  'bg-profit/10 text-profit border-profit/20': rs.overall_status === 'safe',
                                  'bg-amber-500/10 text-amber-400 border-amber-500/20': rs.overall_status === 'warning',
                                  'bg-gray-500/10 text-slate-400 border-gray-600/30': rs.overall_status === 'unconfigured',
                              }"
                              x-text="rs.overall_status">
                        </span>
                    </div>

                    {{-- Loss bar --}}
                    <div x-show="rs.configured">
                        <div class="flex justify-between text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-1.5">
                            <span>Drawdown Limit</span>
                            <span x-text="(rs.loss_pct ?? 0) + '%'" class="font-mono text-white"></span>
                        </div>
                        <div class="w-full bg-gray-800 rounded-full h-2 mb-4 border border-gray-700/50 overflow-hidden shadow-inner">
                            <div class="h-full rounded-full transition-all duration-500"
                                 :class="{
                                     'bg-red-500 shadow-[0_0_10px_rgba(239,68,68,0.5)]':    (rs.loss_pct ?? 0) >= 100,
                                     'bg-amber-500 shadow-[0_0_10px_rgba(245,158,11,0.5)]': (rs.loss_pct ?? 0) >= 70 && (rs.loss_pct ?? 0) < 100,
                                     'bg-profit shadow-[0_0_10px_rgba(16,185,129,0.5)]':    (rs.loss_pct ?? 0) < 70,
                                 }"
                                 :style="'width: ' + Math.min(rs.loss_pct ?? 0, 100) + '%'">
                            </div>
                        </div>

                        {{-- Trade bar --}}
                        <div class="flex justify-between text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-1.5">
                            <span>Exposure Limit</span>
                            <span x-text="(rs.trade_pct ?? 0) + '%'" class="font-mono text-white"></span>
                        </div>
                        <div class="w-full bg-gray-800 rounded-full h-2 border border-gray-700/50 overflow-hidden shadow-inner">
                            <div class="h-full rounded-full transition-all duration-500"
                                 :class="{
                                     'bg-red-500 shadow-[0_0_10px_rgba(239,68,68,0.5)]':    (rs.trade_pct ?? 0) >= 100,
                                     'bg-amber-500 shadow-[0_0_10px_rgba(245,158,11,0.5)]': (rs.trade_pct ?? 0) >= 70 && (rs.trade_pct ?? 0) < 100,
                                     'bg-profit shadow-[0_0_10px_rgba(16,185,129,0.5)]':    (rs.trade_pct ?? 0) < 70,
                                 }"
                                 :style="'width: ' + Math.min(rs.trade_pct ?? 0, 100) + '%'">
                            </div>
                        </div>
                    </div>

                    <p x-show="!rs.configured" class="text-xs text-slate-500 italic mt-2 font-medium">No risk parameters configured.</p>
                </div>
            </template>

            <div x-show="(data.risk_summaries ?? []).length === 0" class="col-span-full text-sm font-medium text-slate-500 text-center py-6 border border-dashed border-gray-700/50 rounded-xl">
                No broker configurations detected.
            </div>
        </div>
    </div>

</div>

<style>
    /* Custom Scrollbar for Signal Feed */
    .custom-scrollbar::-webkit-scrollbar { width: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #374151; border-radius: 20px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background-color: #4b5563; }
</style>

<script>
function commandCenter(initialPayload, accountId) {
    function getPreciseTime() {
        const now = new Date();
        return now.toLocaleTimeString('en-US', { hour12: false }) + '.' + String(now.getMilliseconds()).padStart(3, '0');
    }

    return {
        data:           initialPayload || {},
        accountId:      accountId,
        lastUpdated:    getPreciseTime(),
        pollTimer:      null,
        commanding:     false,
        commandMsg:     '',
        commandSuccess: false,
        msgTimer:       null,
        ignoreBotStatus: false,

        // 🔥 Markdown Cleaner Function
        formatMessage(text) {
            if (!text) return 'No raw content available.';
            let t = text;

            // 1. Remove Markdown Bold/Italic formatting (* and _)
            t = t.replace(/\*\*/g, '');
            t = t.replace(/\*/g, '');
            t = t.replace(/__/g, '');
            t = t.replace(/_/g, '');

            // 2. Remove Markdown Links entirely [Link Text](http...)
            t = t.replace(/\[.*?\]\(.*?\)/g, '');

            // 3. Clean up leftover trailing promotional emojis specifically (Optional, but helps layout)
            t = t.replace(/💥\s*$/g, '');
            t = t.replace(/💰\s*$/g, '');

            // 4. Collapse multiple spaces and blank lines
            t = t.replace(/ {2,}/g, ' ');
            t = t.replace(/\n\s*\n/g, '\n');

            // Add HTML breaks so it renders cleanly
            return t.trim().replace(/\n/g, '<br>');
        },

        get overallRisk() {
            const summaries = this.data.risk_summaries ?? [];
            if (summaries.length === 0) return 'unconfigured';
            if (summaries.some(r => r.overall_status === 'breached')) return 'breached';
            if (summaries.some(r => r.overall_status === 'warning'))  return 'warning';
            return 'safe';
        },

        accountName(id) {
            const acct = (this.data.accounts ?? []).find(a => a.id === id);
            return acct ? acct.name : `Broker #${id}`;
        },

        startPolling() {
            this.pollTimer = setInterval(() => this.poll(), 1000);
        },

        stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        async poll() {
            try {
                const params   = this.accountId ? `?account_id=${this.accountId}` : '';
                const response = await fetch(`/command-center/poll${params}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                    },
                });
                const json = await response.json();
                if (json.success) {
                    if (this.ignoreBotStatus && json.data.bot_status) {
                        json.data.bot_status = this.data.bot_status;
                    }
                    this.data        = json.data || this.data;
                    this.lastUpdated = getPreciseTime();
                }
            } catch (err) {
                console.warn('Command Center poll error:', err.message);
            }
        },

        confirmEmergencyStop() {
            if (! confirm('🚨 EMERGENCY STOP\n\nThis will immediately halt ALL trading activity for your account.\n\nAre you absolutely sure?')) return;
            this.sendCommand('emergency_stop');
        },

        async sendCommand(action) {
            this.commanding = true;
            this.commandMsg = '';

            if (this.data && this.data.bot_status) {
                this.ignoreBotStatus = true;

                if (action === 'pause') {
                    this.data.bot_status.status = 'paused';
                    this.data.bot_status.online = true;
                }
                if (action === 'resume') {
                    this.data.bot_status.status = 'running';
                    this.data.bot_status.online = true;
                }
                if (action === 'emergency_stop') {
                    this.data.bot_status.status = 'stopped';
                    this.data.bot_status.online = false;
                }

                setTimeout(() => { this.ignoreBotStatus = false; }, 3000);
            }

            try {
                const body = JSON.stringify({
                    action:     action,
                    account_id: this.accountId ?? null,
                });

                const response = await fetch('/command-center/command', {
                    method:  'POST',
                    headers: {
                        'Content-Type':     'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body,
                });

                const json = await response.json();
                this.commandSuccess = json.success;
                this.commandMsg     = json.message ?? (json.success ? 'Command transmitted successfully.' : 'Failed to reach node.');

            } catch (err) {
                this.commandSuccess = false;
                this.commandMsg     = 'Network failure: ' + err.message;
            } finally {
                this.commanding = false;
                clearTimeout(this.msgTimer);
                this.msgTimer = setTimeout(() => { this.commandMsg = ''; }, 5000);
            }
        },

        destroy() { this.stopPolling(); },
    };
}
</script>

@endsection
