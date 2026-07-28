{{--
    Broker Simulator — Configuration Dashboard
    Dark Mode Tailwind UI | AlpineJS
    Phase 10: Configure win rate, latency, slippage, and reset demo balances.
    Layout: @extends('layouts.app') — NO x-app-layout component.
--}}

@extends('layouts.app')

@section('title', 'Broker Simulator')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8"
     x-data="simulatorDashboard()">

    {{-- ── Page Header ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl
                            bg-emerald-600/20 border border-emerald-500/30">
                    <svg class="h-5 w-5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-white">Broker Simulator</h1>
            </div>
            <p class="mt-2 text-sm text-slate-400 max-w-2xl">
                Configure paper trading behaviour for your simulator accounts.
                Python reads these settings before each simulated trade to produce realistic results.
            </p>
        </div>

        {{-- Add Config Button (shows only if unconfigured accounts exist) --}}
        @if($unConfiguredAccounts->isNotEmpty())
            <button @click="showAddModal = true"
                    class="inline-flex flex-shrink-0 items-center gap-2 rounded-xl bg-emerald-600
                           px-4 py-2.5 text-sm font-semibold text-white shadow-sm
                           hover:bg-emerald-500 transition-colors duration-150">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Configuration
            </button>
        @endif
    </div>

    {{-- ── Flash Messages ─────────────────────────────────────────────────────── --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="text-sm text-emerald-300">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <p class="text-sm text-red-300">{{ session('error') }}</p>
        </div>
    @endif

    {{-- ── Architecture Notice ─────────────────────────────────────────────────── --}}
    <div class="rounded-xl border border-emerald-700/30 bg-emerald-900/20 px-5 py-4">
        <div class="flex items-start gap-4">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <div>
                <p class="text-sm font-semibold text-emerald-300">How the Simulator Works</p>
                <p class="mt-1 text-xs text-emerald-400/70 leading-relaxed">
                    Python reads these configuration values from the database before executing each simulated trade.
                    Setting updates are applied immediately and also published to the Python service via Redis.
                    All simulated trades run through the complete pipeline: Signal → Strategy → Queue → Python → Result.
                    No real money is ever used.
                </p>
            </div>
        </div>
    </div>

    {{-- ── Empty State ─────────────────────────────────────────────────────────── --}}
    @if($hasNoSimulatorAccounts)
        <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed
                    border-slate-600/50 bg-slate-800/20 py-20 px-6 text-center">
            <svg class="h-14 w-14 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3" />
            </svg>
            <h3 class="mt-5 text-base font-semibold text-white">No Simulator Accounts</h3>
            <p class="mt-2 max-w-sm text-sm text-slate-400 leading-relaxed">
                You need a Trading Account with the "Simulator" broker to use this feature.
                Create one in the Trading Accounts section first.
            </p>
            <a href="{{ route('trading-accounts.create') }}"
               class="mt-6 inline-flex items-center gap-2 rounded-xl bg-emerald-600
                      px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500
                      transition-colors duration-150">
                Create Simulator Account
            </a>
        </div>

    @else
        {{-- ── Configuration Cards Grid ─────────────────────────────────────────── --}}
        @if($configurations->isEmpty())
            <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed
                        border-slate-600/50 bg-slate-800/20 py-14 px-6 text-center">
                <p class="text-sm text-slate-400">No configurations yet. Click "Add Configuration" to get started.</p>
            </div>
        @else
            <div class="space-y-6">
                @foreach($configurations as $config)
                <div class="rounded-2xl border
                            {{ $config->is_active
                                ? 'border-emerald-500/30 bg-slate-800/50'
                                : 'border-slate-700/40 bg-slate-800/30 opacity-75' }}
                            overflow-hidden"
                     x-data="simulatorCard(
                         {{ $config->id }},
                         {{ $config->win_rate_percentage }},
                         {{ $config->latency_ms }},
                         {{ $config->slippage_bps }},
                         {{ $config->variance_percentage }},
                         {{ $config->max_concurrent_trades }},
                         {{ $config->min_stake }},
                         {{ $config->max_stake }},
                         {{ $config->payout_percentage_override ?? 'null' }},
                         {{ $config->is_active ? 'true' : 'false' }},
                         {{ $config->auto_execute_signals ? 'true' : 'false' }}
                     )">

                    {{-- Card Header --}}
                    <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-slate-700/50
                                {{ $config->is_active ? 'bg-emerald-950/20' : 'bg-slate-900/20' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl
                                        bg-emerald-600/20 border border-emerald-500/30">
                                <svg class="h-5 w-5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-white truncate">
                                    {{ $config->tradingAccount?->name ?? 'Unknown Account' }}
                                </h3>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="text-xs text-slate-400">
                                        {{ $config->tradingAccount?->account_type->label() ?? '' }}
                                    </span>
                                    <span class="text-slate-600">·</span>
                                    <span class="text-xs font-semibold text-white">
                                        ${{ number_format($config->tradingAccount?->balance ?? 0, 2) }}
                                        {{ $config->tradingAccount?->currency ?? '' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 flex-shrink-0">
                            {{-- Active Toggle --}}
                            <span class="text-xs text-slate-400">Active</span>
                            <div class="relative cursor-pointer"
                                 @click="isActive = !isActive">
                                <div class="w-10 h-5 rounded-full transition-colors duration-200"
                                     :class="isActive ? 'bg-emerald-600' : 'bg-slate-600'">
                                    <div class="absolute top-0.5 left-0.5 h-4 w-4 rounded-full bg-white shadow
                                                transition-transform duration-200"
                                         :class="isActive ? 'translate-x-5' : 'translate-x-0'">
                                    </div>
                                </div>
                            </div>

                            {{-- Delete --}}
                            <form action="{{ route('simulator.destroy', $config->id) }}" method="POST"
                                  x-data
                                  @submit.prevent="if(confirm('Remove this simulator configuration?')) $el.submit()">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-lg p-1.5 text-slate-500 hover:text-red-400
                                               hover:bg-red-500/10 transition-colors duration-150">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Configuration Form --}}
                    <form action="{{ route('simulator.update', $config->id) }}"
                          method="POST"
                          class="p-6 space-y-8"
                          @submit="loading = true">
                        @csrf
                        @method('PUT')

                        {{-- Hidden is_active bound to Alpine toggle --}}
                        <input type="hidden" name="is_active" :value="isActive ? '1' : '0'">
                        <input type="hidden" name="auto_execute_signals" :value="autoExecute ? '1' : '0'">

                        {{-- ── Main Sliders Grid ──────────────────────────────────── --}}
                        <div class="grid grid-cols-1 gap-8 sm:grid-cols-2">

                            {{-- Win Rate Slider --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <label class="text-sm font-semibold text-white flex items-center gap-2">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-md
                                                     bg-emerald-500/20 border border-emerald-500/30">
                                            <svg class="h-3.5 w-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                                            </svg>
                                        </span>
                                        Win Rate
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <span class="text-2xl font-bold"
                                              :class="winRate >= 70 ? 'text-emerald-400' : (winRate >= 50 ? 'text-yellow-400' : 'text-red-400')"
                                              x-text="winRate + '%'">
                                        </span>
                                    </div>
                                </div>

                                {{-- Visual win rate bar --}}
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-700">
                                    <div class="h-full rounded-full transition-all duration-300"
                                         :class="winRate >= 70 ? 'bg-emerald-500' : (winRate >= 50 ? 'bg-yellow-500' : 'bg-red-500')"
                                         :style="`width: ${winRate}%`">
                                    </div>
                                </div>

                                <input type="range"
                                       name="win_rate_percentage"
                                       x-model="winRate"
                                       min="0" max="100" step="5"
                                       class="w-full h-2 rounded-full appearance-none cursor-pointer
                                              bg-slate-700 accent-emerald-500">
                                <div class="flex justify-between text-xs text-slate-600">
                                    <span>0% (Always Lose)</span>
                                    <span>50%</span>
                                    <span>100% (Always Win)</span>
                                </div>
                                <p class="text-xs text-slate-500">
                                    Python uses this as the probability of a WIN outcome on each simulated trade.
                                </p>
                            </div>

                            {{-- Latency Slider --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <label class="text-sm font-semibold text-white flex items-center gap-2">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-md
                                                     bg-blue-500/20 border border-blue-500/30">
                                            <svg class="h-3.5 w-3.5 text-blue-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </span>
                                        Order Latency
                                    </label>
                                    <span class="text-xl font-bold text-blue-400"
                                          x-text="latency === 0 ? 'Instant' : (latency < 1000 ? latency + 'ms' : (latency/1000).toFixed(1) + 's')">
                                    </span>
                                </div>

                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-700">
                                    <div class="h-full rounded-full bg-blue-500 transition-all duration-300"
                                         :style="`width: ${(latency / 5000) * 100}%`">
                                    </div>
                                </div>

                                <input type="range"
                                       name="latency_ms"
                                       x-model="latency"
                                       min="0" max="5000" step="100"
                                       class="w-full h-2 rounded-full appearance-none cursor-pointer
                                              bg-slate-700 accent-blue-500">
                                <div class="flex justify-between text-xs text-slate-600">
                                    <span>0ms</span>
                                    <span>2500ms</span>
                                    <span>5000ms</span>
                                </div>
                                <p class="text-xs text-slate-500">
                                    Python sleeps this duration before "placing" each simulated trade.
                                    Models real-world broker API response times.
                                </p>
                            </div>

                            {{-- Slippage Slider --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <label class="text-sm font-semibold text-white flex items-center gap-2">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-md
                                                     bg-orange-500/20 border border-orange-500/30">
                                            <svg class="h-3.5 w-3.5 text-orange-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
                                            </svg>
                                        </span>
                                        Price Slippage
                                    </label>
                                    <span class="text-xl font-bold text-orange-400"
                                          x-text="slippage === 0 ? 'None' : slippage + ' bps (' + (slippage/100).toFixed(2) + '%)'">
                                    </span>
                                </div>

                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-700">
                                    <div class="h-full rounded-full bg-orange-500 transition-all duration-300"
                                         :style="`width: ${(slippage / 500) * 100}%`">
                                    </div>
                                </div>

                                <input type="range"
                                       name="slippage_bps"
                                       x-model="slippage"
                                       min="0" max="500" step="10"
                                       class="w-full h-2 rounded-full appearance-none cursor-pointer
                                              bg-slate-700 accent-orange-500">
                                <div class="flex justify-between text-xs text-slate-600">
                                    <span>0 bps (No slippage)</span>
                                    <span>250 bps</span>
                                    <span>500 bps (5%)</span>
                                </div>
                                <p class="text-xs text-slate-500">
                                    Applied to the entry price: ± (price × slippage_bps / 10,000).
                                    Models real-world price movement between signal detection and execution.
                                </p>
                            </div>

                            {{-- Variance Slider --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <label class="text-sm font-semibold text-white flex items-center gap-2">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-md
                                                     bg-purple-500/20 border border-purple-500/30">
                                            <svg class="h-3.5 w-3.5 text-purple-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                            </svg>
                                        </span>
                                        Win Rate Variance
                                    </label>
                                    <span class="text-xl font-bold text-purple-400"
                                          x-text="variance === 0 ? 'None (Deterministic)' : '±' + variance + '%'">
                                    </span>
                                </div>

                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-700">
                                    <div class="h-full rounded-full bg-purple-500 transition-all duration-300"
                                         :style="`width: ${(variance / 20) * 100}%`">
                                    </div>
                                </div>

                                <input type="range"
                                       name="variance_percentage"
                                       x-model="variance"
                                       min="0" max="20" step="1"
                                       class="w-full h-2 rounded-full appearance-none cursor-pointer
                                              bg-slate-700 accent-purple-500">
                                <div class="flex justify-between text-xs text-slate-600">
                                    <span>0% (Deterministic)</span>
                                    <span>±20%</span>
                                </div>
                                <p class="text-xs text-slate-500">
                                    Random variance applied to win rate per trade, simulating unpredictable market conditions.
                                </p>
                            </div>
                        </div>

                        {{-- ── Advanced Settings Row ──────────────────────────────── --}}
                        <div class="rounded-xl border border-slate-700/40 bg-slate-900/30 p-5 space-y-5">
                            <h4 class="text-sm font-semibold text-slate-300">Advanced Settings</h4>
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">

                                {{-- Max Concurrent Trades --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-400 mb-2">
                                        Max Concurrent Trades
                                        <span class="text-slate-600">(0 = unlimited)</span>
                                    </label>
                                    <input type="number" name="max_concurrent_trades"
                                           x-model="maxConcurrent"
                                           min="0" max="50"
                                           class="block w-full rounded-xl border border-slate-600/60
                                                  bg-slate-900/50 px-3 py-2 text-sm text-white
                                                  focus:border-indigo-500 focus:outline-none
                                                  transition-colors duration-150" />
                                </div>

                                {{-- Min Stake --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-400 mb-2">
                                        Min Stake ($)
                                    </label>
                                    <input type="number" name="min_stake"
                                           x-model="minStake"
                                           min="0.01" max="100" step="0.01"
                                           class="block w-full rounded-xl border border-slate-600/60
                                                  bg-slate-900/50 px-3 py-2 text-sm text-white
                                                  focus:border-indigo-500 focus:outline-none
                                                  transition-colors duration-150" />
                                </div>

                                {{-- Max Stake --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-400 mb-2">
                                        Max Stake ($)
                                    </label>
                                    <input type="number" name="max_stake"
                                           x-model="maxStake"
                                           min="1" max="100000" step="1"
                                           class="block w-full rounded-xl border border-slate-600/60
                                                  bg-slate-900/50 px-3 py-2 text-sm text-white
                                                  focus:border-indigo-500 focus:outline-none
                                                  transition-colors duration-150" />
                                </div>

                                {{-- Payout Override --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-400 mb-2">
                                        Payout % Override
                                        <span class="text-slate-600">(blank = realistic)</span>
                                    </label>
                                    <input type="number" name="payout_percentage_override"
                                           x-model="payoutOverride"
                                           min="50" max="95" placeholder="e.g. 85"
                                           class="block w-full rounded-xl border border-slate-600/60
                                                  bg-slate-900/50 px-3 py-2 text-sm text-white
                                                  placeholder-slate-600
                                                  focus:border-indigo-500 focus:outline-none
                                                  transition-colors duration-150" />
                                </div>

                                {{-- Auto Execute Toggle --}}
                                <div class="flex items-center gap-3 sm:col-span-2">
                                    <button type="button"
                                            @click="autoExecute = !autoExecute"
                                            class="relative inline-flex h-6 w-11 items-center rounded-full
                                                   transition-colors duration-200"
                                            :class="autoExecute ? 'bg-indigo-600' : 'bg-slate-600'">
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow
                                                     transition-transform duration-200"
                                              :class="autoExecute ? 'translate-x-6' : 'translate-x-1'">
                                        </span>
                                    </button>
                                    <div>
                                        <p class="text-sm font-medium text-white">Auto-Execute Signals</p>
                                        <p class="text-xs text-slate-500">
                                            Python executes signals immediately without waiting for user approval.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ── Save Button ─────────────────────────────────────────── --}}
                        <div class="flex items-center justify-between gap-4">
                            {{-- Last updated info --}}
                            <p class="text-xs text-slate-500">
                                Last updated: {{ $config->updated_at->diffForHumans() }}
                                @if($config->last_reset_at)
                                    · Balance last reset: {{ $config->last_reset_at->diffForHumans() }}
                                @endif
                            </p>

                            <button type="submit"
                                    :disabled="loading"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600
                                           px-5 py-2.5 text-sm font-semibold text-white
                                           hover:bg-emerald-500 disabled:opacity-60 disabled:cursor-not-allowed
                                           transition-colors duration-150">
                                <svg x-show="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <svg x-show="!loading" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.75V16.5L12 14.25 7.5 16.5V3.75m9 0H18A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6A2.25 2.25 0 016 3.75h1.5m9 0h-9" />
                                </svg>
                                <span x-text="loading ? 'Saving...' : 'Save Configuration'"></span>
                            </button>
                        </div>
                    </form>

                    {{-- ── Demo Balance Reset Panel ─────────────────────────────── --}}
                    <div class="border-t border-slate-700/50 bg-slate-900/30 px-6 py-5">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h4 class="text-sm font-semibold text-white flex items-center gap-2">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                    </svg>
                                    Reset Demo Balance
                                </h4>
                                <p class="mt-1 text-xs text-slate-500">
                                    Current balance:
                                    <span class="font-semibold text-white">
                                        ${{ number_format($config->tradingAccount?->balance ?? 0, 2) }}
                                        {{ $config->tradingAccount?->currency ?? '' }}
                                    </span>
                                    · Updates MySQL and notifies Python via Redis.
                                </p>
                            </div>

                            <form action="{{ route('simulator.reset-balance', $config->tradingAccount?->id) }}"
                                  method="POST"
                                  x-data="{ resetBalance: '' }"
                                  @submit.prevent="if(confirm('Reset demo balance to $' + resetBalance + '?')) $el.submit()"
                                  class="flex items-center gap-3 flex-shrink-0">
                                @csrf

                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-sm">$</span>
                                    <input type="number"
                                           name="new_balance"
                                           x-model="resetBalance"
                                           placeholder="10000"
                                           min="100" max="1000000" step="100"
                                           required
                                           class="pl-7 pr-4 py-2 rounded-xl border border-slate-600/60
                                                  bg-slate-800/80 text-sm text-white w-32
                                                  focus:border-indigo-500 focus:outline-none
                                                  transition-colors duration-150
                                                  placeholder-slate-600" />
                                </div>

                                <button type="submit"
                                        :disabled="!resetBalance || resetBalance < 100"
                                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2
                                               text-sm font-semibold text-slate-300 ring-1 ring-slate-600/50
                                               bg-slate-700/40 hover:bg-slate-700 hover:text-white
                                               disabled:opacity-50 disabled:cursor-not-allowed
                                               transition-colors duration-150">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                    </svg>
                                    Reset Balance
                                </button>
                            </form>
                        </div>

                        {{-- Quick preset buttons --}}
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="text-xs text-slate-600 self-center mr-1">Quick presets:</span>
                            @foreach([1000, 5000, 10000, 50000] as $preset)
                                <button type="button"
                                        onclick="document.querySelector('input[name=new_balance]').value = {{ $preset }}"
                                        class="rounded-lg px-2.5 py-1 text-xs font-medium text-slate-400
                                               ring-1 ring-slate-700/50 bg-slate-800/50
                                               hover:text-white hover:ring-slate-600 transition-colors">
                                    ${{ number_format($preset) }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif

        {{-- ── Add Configuration for Unconfigured Accounts ─────────────────────── --}}
        @if($unConfiguredAccounts->isNotEmpty())
            <div class="rounded-2xl border border-dashed border-slate-600/50 bg-slate-800/20 p-5">
                <h3 class="text-sm font-semibold text-slate-300 mb-4">
                    Unconfigured Simulator Accounts
                </h3>
                <form action="{{ route('simulator.store') }}" method="POST"
                      class="flex flex-wrap items-center gap-3" x-data>
                    @csrf
                    <select name="trading_account_id" required
                            class="rounded-xl border border-slate-600/60 bg-slate-900/50 px-3 py-2.5
                                   text-sm text-white focus:border-emerald-500 focus:outline-none
                                   transition-colors duration-150">
                        <option value="">Select simulator account</option>
                        @foreach($unConfiguredAccounts as $account)
                            <option value="{{ $account->id }}">
                                {{ $account->name }} ({{ $account->account_type->label() }})
                            </option>
                        @endforeach
                    </select>
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5
                                   text-sm font-semibold text-white hover:bg-emerald-500
                                   transition-colors duration-150">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Create Configuration
                    </button>
                </form>
            </div>
        @endif
    @endif

    {{-- ── Add Config Modal (triggered by header button) ──────────────────────── --}}
    @if($unConfiguredAccounts->isNotEmpty())
    <div x-show="showAddModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm"
             @click="showAddModal = false"></div>
        <div class="relative z-10 w-full max-w-sm mx-4 rounded-2xl border border-slate-700/60
                    bg-slate-800 shadow-2xl p-6 space-y-5"
             x-show="showAddModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">

            <h3 class="text-base font-semibold text-white">Add Simulator Configuration</h3>

            <form action="{{ route('simulator.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">
                        Simulator Account
                    </label>
                    <select name="trading_account_id" required
                            class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50
                                   px-3 py-2.5 text-sm text-white focus:border-emerald-500
                                   focus:outline-none transition-colors duration-150">
                        <option value="">Select account</option>
                        @foreach($unConfiguredAccounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" @click="showAddModal = false"
                            class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-300
                                   ring-1 ring-slate-600/50 bg-slate-700/40 hover:bg-slate-700
                                   transition-colors duration-150">
                        Cancel
                    </button>
                    <button type="submit"
                            class="rounded-xl px-4 py-2 text-sm font-semibold text-white
                                   bg-emerald-600 hover:bg-emerald-500 transition-colors duration-150">
                        Create
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>

@push('scripts')
<script>
    function simulatorDashboard() {
        return {
            showAddModal: false,
        };
    }

    function simulatorCard(
        id, winRate, latency, slippage, variance,
        maxConcurrent, minStake, maxStake, payoutOverride,
        isActive, autoExecute
    ) {
        return {
            id,
            winRate,
            latency,
            slippage,
            variance,
            maxConcurrent,
            minStake,
            maxStake,
            payoutOverride,
            isActive,
            autoExecute,
            loading: false,

            // Computed: win rate label
            get winRateLabel() {
                if (this.winRate >= 70) return 'High (Optimistic)';
                if (this.winRate >= 50) return 'Medium (Realistic)';
                return 'Low (Conservative)';
            },
        };
    }
</script>
@endpush

@endsection
