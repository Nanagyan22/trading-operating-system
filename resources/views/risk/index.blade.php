{{-- resources/views/risk/index.blade.php --}}

@extends('layouts.app')

@section('title', 'Risk Management')

@section('content')

{{-- ============================================================
     Page Header
     ============================================================ --}}
<div class="mb-8 flex items-start justify-between">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
            🛡️ Risk Management
        </h1>
        <p class="mt-1 text-sm text-gray-400 max-w-2xl">
            Automated circuit breakers protect your capital. Configure daily loss and
            trade limits per account. Python enforces these rules before every trade
            and will halt an account instantly upon breach.
        </p>
    </div>
</div>

{{-- ============================================================
     Flash Messages
     ============================================================ --}}
@if (session('success'))
    <div
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 5000)"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="mb-6 flex items-center gap-3 rounded-lg border border-green-500/30
               bg-green-500/10 px-4 py-3 text-green-400 text-sm"
    >
        <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414
                     L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                  clip-rule="evenodd"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 rounded-lg border border-red-500/30 bg-red-500/10
                px-4 py-3 text-red-400 text-sm">
        <p class="font-semibold mb-1">Please correct the following:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- ============================================================
     Active Risk Configurations
     ============================================================ --}}
@if (count($summaries) > 0)
    <div class="space-y-6 mb-10">
        <h2 class="text-lg font-semibold text-gray-200">
            Active Risk Configurations
        </h2>

        @foreach ($summaries as $summary)
            @php
                $statusColor = match($summary['overall_status']) {
                    'breached' => 'red',
                    'warning'  => 'yellow',
                    default    => 'emerald',
                };
                $accountId  = $summary['account_id'];
                $isBroken   = $summary['is_circuit_broken'];
            @endphp

            <div
                x-data="riskDashboard({{ json_encode($summary) }}, {{ $accountId }})"
                class="rounded-xl border overflow-hidden shadow-lg
                       {{ $isBroken
                           ? 'border-red-500/50 bg-gray-800/70'
                           : 'border-gray-700 bg-gray-800/60' }}"
            >
                {{-- ----------------------------------------------------------------
                     Card Header
                     ---------------------------------------------------------------- --}}
                <div class="flex items-center justify-between px-6 py-4
                            border-b border-gray-700"
                     :class="data.is_circuit_broken
                         ? 'bg-red-500/10'
                         : 'bg-transparent'">

                    <div class="flex items-center gap-3">
                        {{-- Status indicator dot --}}
                        <div class="relative flex h-3 w-3">
                            <span class="absolute inline-flex h-full w-full
                                         rounded-full opacity-75 animate-ping"
                                  :class="{
                                     'bg-red-500':    data.is_circuit_broken,
                                     'bg-yellow-500': !data.is_circuit_broken && data.overall_status === 'warning',
                                     'bg-emerald-500': data.overall_status === 'safe'
                                  }"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3"
                                  :class="{
                                     'bg-red-500':    data.is_circuit_broken,
                                     'bg-yellow-500': !data.is_circuit_broken && data.overall_status === 'warning',
                                     'bg-emerald-500': data.overall_status === 'safe'
                                  }"></span>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-white">
                                {{-- We resolve account name from the summaries --}}
                                @php
                                    $acct = $tradingAccounts->firstWhere('id', $accountId);
                                @endphp
                                {{ $acct?->name ?? 'Account #'.$accountId }}
                            </p>
                            <p class="text-xs text-gray-400">
                                {{ $acct?->broker_name ?? '' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        {{-- Overall status badge --}}
                        <span class="inline-flex items-center rounded-full px-3 py-1
                                     text-xs font-semibold"
                              :class="{
                                  'bg-red-500/20 text-red-400 ring-1 ring-red-500/30':
                                      data.overall_status === 'breached',
                                  'bg-yellow-500/20 text-yellow-400 ring-1 ring-yellow-500/30':
                                      data.overall_status === 'warning',
                                  'bg-emerald-500/20 text-emerald-400 ring-1 ring-emerald-500/30':
                                      data.overall_status === 'safe',
                              }"
                              x-text="data.overall_status.toUpperCase()">
                        </span>

                        {{-- Auto-refresh toggle --}}
                        <button
                            @click="togglePolling"
                            :title="polling ? 'Pause live updates' : 'Start live updates'"
                            class="p-1.5 rounded-lg text-gray-400 hover:text-white
                                   hover:bg-gray-700 transition-colors"
                        >
                            <svg x-show="polling" class="h-4 w-4 text-indigo-400 animate-spin"
                                 fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                        stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor"
                                      d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            <svg x-show="!polling" class="h-4 w-4"
                                 fill="none" stroke="currentColor"
                                 stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9
                                         m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357
                                         2H15"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- ----------------------------------------------------------------
                     Main Content Grid
                     ---------------------------------------------------------------- --}}
                <div class="px-6 py-5 grid grid-cols-1 lg:grid-cols-3 gap-6">

                    {{-- ---- LEFT: Risk Health Gauge ---- --}}
                    <div class="flex flex-col items-center justify-center
                                rounded-lg bg-gray-900/50 border border-gray-700/50 p-5">
                        <p class="text-xs font-semibold uppercase tracking-widest
                                  text-gray-400 mb-4">
                            Risk Health Gauge
                        </p>

                        {{-- SVG Arc Gauge --}}
                        <div class="relative">
                            <svg width="160" height="100" viewBox="0 0 160 100">
                                {{-- Background arc --}}
                                <path
                                    d="M 15 90 A 65 65 0 0 1 145 90"
                                    fill="none"
                                    stroke="#374151"
                                    stroke-width="14"
                                    stroke-linecap="round"
                                />
                                {{-- Foreground arc (dynamic) --}}
                                <path
                                    d="M 15 90 A 65 65 0 0 1 145 90"
                                    fill="none"
                                    :stroke="gaugeColor"
                                    stroke-width="14"
                                    stroke-linecap="round"
                                    :stroke-dasharray="gaugeDash"
                                    stroke-dashoffset="0"
                                    style="transition: stroke-dasharray 0.6s ease"
                                />
                                {{-- Centre text --}}
                                <text x="80" y="82" text-anchor="middle"
                                      class="text-base font-bold"
                                      :fill="gaugeColor"
                                      font-size="18"
                                      font-weight="700"
                                      x-text="gaugeLabel">
                                </text>
                            </svg>
                        </div>

                        {{-- Legend --}}
                        <div class="flex items-center gap-4 mt-2 text-xs text-gray-500">
                            <span class="flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>Safe
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-yellow-500"></span>Warning
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-red-500"></span>Breach
                            </span>
                        </div>

                        {{-- Circuit broken timestamp --}}
                        <div x-show="data.is_circuit_broken"
                             class="mt-3 text-center text-xs text-red-400">
                            <p class="font-semibold">⚡ Circuit Open</p>
                            <p x-text="'Since: ' + (data.circuit_broken_since ?? '—')"></p>
                        </div>
                    </div>

                    {{-- ---- CENTRE: Progress Bars ---- --}}
                    <div class="space-y-6 flex flex-col justify-center">

                        {{-- Daily Loss Progress --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-medium text-gray-400">
                                    Today's Loss Limit
                                </span>
                                <span class="text-xs font-mono font-semibold"
                                      :class="{
                                          'text-red-400':    data.loss_pct >= 100,
                                          'text-yellow-400': data.loss_pct >= 70 && data.loss_pct < 100,
                                          'text-emerald-400': data.loss_pct < 70,
                                      }">
                                    $<span x-text="data.today_loss.toFixed(2)"></span>
                                    /
                                    $<span x-text="data.max_daily_loss.toFixed(2)"></span>
                                </span>
                            </div>
                            <div class="w-full bg-gray-700 rounded-full h-3 overflow-hidden">
                                <div
                                    class="h-3 rounded-full transition-all duration-700"
                                    :class="{
                                        'bg-red-500':    data.loss_pct >= 100,
                                        'bg-yellow-500': data.loss_pct >= 70 && data.loss_pct < 100,
                                        'bg-emerald-500': data.loss_pct < 70,
                                    }"
                                    :style="'width: ' + Math.min(data.loss_pct, 100) + '%'"
                                ></div>
                            </div>
                            <div class="flex justify-between mt-1 text-xs text-gray-600">
                                <span>0%</span>
                                <span x-text="data.loss_pct.toFixed(1) + '% used'"></span>
                                <span>100%</span>
                            </div>
                            <p x-show="data.max_daily_loss === 0"
                               class="mt-1 text-xs text-gray-500 italic">
                                No loss limit configured (0 = disabled)
                            </p>
                        </div>

                        {{-- Daily Trade Count Progress --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-medium text-gray-400">
                                    Today's Trade Limit
                                </span>
                                <span class="text-xs font-mono font-semibold"
                                      :class="{
                                          'text-red-400':    data.trade_pct >= 100,
                                          'text-yellow-400': data.trade_pct >= 70 && data.trade_pct < 100,
                                          'text-emerald-400': data.trade_pct < 70,
                                      }">
                                    <span x-text="data.today_trades"></span>
                                    /
                                    <span x-text="data.max_daily_trades"></span>
                                    trades
                                </span>
                            </div>
                            <div class="w-full bg-gray-700 rounded-full h-3 overflow-hidden">
                                <div
                                    class="h-3 rounded-full transition-all duration-700"
                                    :class="{
                                        'bg-red-500':    data.trade_pct >= 100,
                                        'bg-yellow-500': data.trade_pct >= 70 && data.trade_pct < 100,
                                        'bg-emerald-500': data.trade_pct < 70,
                                    }"
                                    :style="'width: ' + Math.min(data.trade_pct, 100) + '%'"
                                ></div>
                            </div>
                            <div class="flex justify-between mt-1 text-xs text-gray-600">
                                <span>0</span>
                                <span x-text="data.trade_pct.toFixed(1) + '% used'"></span>
                                <span x-text="data.max_daily_trades + ' max'"></span>
                            </div>
                            <p x-show="data.max_daily_trades === 0"
                               class="mt-1 text-xs text-gray-500 italic">
                                No trade limit configured (0 = disabled)
                            </p>
                        </div>

                        {{-- Today's P&L Summary --}}
                        <div class="flex items-center justify-between
                                    rounded-lg bg-gray-900/40 border border-gray-700/40 px-4 py-3">
                            <span class="text-xs text-gray-400">Today's Net P&L</span>
                            <span class="text-sm font-mono font-bold"
                                  :class="data.today_pnl >= 0
                                      ? 'text-emerald-400'
                                      : 'text-red-400'"
                                  x-text="(data.today_pnl >= 0 ? '+$' : '-$') +
                                          Math.abs(data.today_pnl).toFixed(2)">
                            </span>
                        </div>
                    </div>

                    {{-- ---- RIGHT: Status & Controls ---- --}}
                    <div class="flex flex-col justify-between gap-4">

                        {{-- Stop on breach toggle display --}}
                        <div class="rounded-lg bg-gray-900/40 border border-gray-700/40 px-4 py-3">
                            <p class="text-xs font-semibold text-gray-400 mb-2">
                                Breach Behaviour
                            </p>
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-4 rounded-full flex items-center px-0.5"
                                     :class="data.stop_on_breach
                                         ? 'bg-indigo-600 justify-end'
                                         : 'bg-gray-600 justify-start'">
                                    <div class="w-3 h-3 rounded-full bg-white"></div>
                                </div>
                                <span class="text-sm text-white"
                                      x-text="data.stop_on_breach
                                          ? 'Halt on breach: ON'
                                          : 'Halt on breach: OFF'">
                                </span>
                            </div>
                            <p class="mt-1.5 text-xs text-gray-500">
                                Python will
                                <span x-text="data.stop_on_breach
                                    ? 'immediately halt trading'
                                    : 'only log a warning'"
                                    class="font-medium text-gray-300">
                                </span>
                                when a limit is breached.
                            </p>
                        </div>

                        {{-- EMERGENCY RESET BUTTON (only shown when circuit is broken) --}}
                        <div x-show="data.is_circuit_broken" x-transition>
                            <div class="rounded-lg border border-red-500/40
                                        bg-red-500/10 px-4 py-4 text-center">
                                <p class="text-sm font-semibold text-red-400 mb-1">
                                    ⚡ Circuit Breaker OPEN
                                </p>
                                <p class="text-xs text-gray-400 mb-3">
                                    Trading is halted for this account. Manually
                                    resume only after reviewing today's performance.
                                </p>
                                <button
                                    @click="resetCircuit"
                                    :disabled="resetting"
                                    class="w-full inline-flex items-center justify-center
                                           gap-2 rounded-lg bg-red-600 px-4 py-2
                                           text-sm font-semibold text-white
                                           hover:bg-red-500 disabled:opacity-50
                                           disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg x-show="resetting"
                                         class="h-4 w-4 animate-spin"
                                         fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12"
                                                r="10" stroke="currentColor"
                                                stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor"
                                              d="M4 12a8 8 0 018-8v8H4z"/>
                                    </svg>
                                    <svg x-show="!resetting" class="h-4 w-4"
                                         fill="none" stroke="currentColor"
                                         stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0
                                                 0H9m11 11v-5h-.581m0 0a8.003 8.003 0
                                                 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                    <span x-text="resetting
                                        ? 'Resuming…'
                                        : '🔓 Emergency Reset / Resume Trading'">
                                    </span>
                                </button>

                                {{-- Reset feedback --}}
                                <div x-show="resetMsg"
                                     class="mt-2 text-xs"
                                     :class="resetSuccess ? 'text-green-400' : 'text-red-400'"
                                     x-text="resetMsg">
                                </div>
                            </div>
                        </div>

                        {{-- Normal state controls --}}
                        <div x-show="!data.is_circuit_broken" x-transition>
                            <div class="rounded-lg border border-emerald-500/20
                                        bg-emerald-500/5 px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-2 mb-1">
                                    <svg class="h-4 w-4 text-emerald-400"
                                         fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                              d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293
                                                 a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1
                                                 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                              clip-rule="evenodd"/>
                                    </svg>
                                    <span class="text-sm font-semibold text-emerald-400">
                                        Trading Active
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500">
                                    Circuit breaker is closed. Python is monitoring limits.
                                </p>
                            </div>
                        </div>

                        {{-- Last updated --}}
                        <p class="text-xs text-gray-600 text-right" x-text="'Updated: ' + lastUpdated">
                        </p>
                    </div>
                </div>

                {{-- ----------------------------------------------------------------
                     Collapsible Edit Form
                     ---------------------------------------------------------------- --}}
                <div x-data="{ open: false }">
                    <button
                        @click="open = !open"
                        class="w-full flex items-center justify-between
                               border-t border-gray-700 px-6 py-3 text-sm
                               text-gray-400 hover:text-white
                               hover:bg-gray-700/30 transition-colors"
                    >
                        <span class="font-medium">Edit Risk Limits</span>
                        <svg :class="open ? 'rotate-180' : ''"
                             class="h-4 w-4 transition-transform"
                             fill="none" stroke="currentColor"
                             stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open"
                         x-collapse
                         class="border-t border-gray-700 px-6 py-5">
                        @include('risk._form', [
                            'accountId'       => $accountId,
                            'summary'         => $summary,
                            'tradingAccounts' => $tradingAccounts,
                        ])
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- ============================================================
     Add New Configuration Card
     ============================================================ --}}
<div
    x-data="{ open: {{ count($summaries) === 0 ? 'true' : 'false' }} }"
    class="rounded-xl border border-dashed border-gray-600
           bg-gray-800/40 overflow-hidden"
>
    <button
        @click="open = !open"
        class="w-full flex items-center justify-between px-6 py-4
               text-sm font-medium text-gray-300 hover:text-white
               hover:bg-gray-700/20 transition-colors"
    >
        <span class="flex items-center gap-2">
            <svg class="h-4 w-4 text-indigo-400"
                 fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 4v16m8-8H4"/>
            </svg>
            Configure Risk Limits for a New Account
        </span>
        <svg :class="open ? 'rotate-180' : ''"
             class="h-4 w-4 transition-transform text-gray-400"
             fill="none" stroke="currentColor"
             stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-show="open"
         x-collapse
         class="border-t border-gray-700 px-6 py-5">
        @include('risk._form', [
            'accountId'       => null,
            'summary'         => null,
            'tradingAccounts' => $tradingAccounts,
        ])
    </div>
</div>

{{-- ============================================================
     AlpineJS Risk Dashboard Component
     ============================================================ --}}
<script>
function riskDashboard(initialData, accountId) {
    return {
        data:         initialData,
        accountId:    accountId,
        polling:      false,
        pollInterval: null,
        resetting:    false,
        resetMsg:     '',
        resetSuccess: false,
        lastUpdated:  new Date().toLocaleTimeString(),

        // ---- Gauge calculations ----
        get gaugeValue() {
            // Worst of loss% and trade% drives the gauge
            return Math.min(100, Math.max(
                this.data.loss_pct  ?? 0,
                this.data.trade_pct ?? 0
            ));
        },

        get gaugeColor() {
            if (this.data.is_circuit_broken || this.gaugeValue >= 100) return '#ef4444';
            if (this.gaugeValue >= 70)                                  return '#eab308';
            return '#10b981';
        },

        get gaugeDash() {
            // The semicircular arc has a perimeter of ~204px
            const total = 204;
            const fill  = (this.gaugeValue / 100) * total;
            return `${fill} ${total}`;
        },

        get gaugeLabel() {
            if (this.data.is_circuit_broken) return '⚡';
            return Math.round(this.gaugeValue) + '%';
        },

        // ---- Live polling ----
        togglePolling() {
            this.polling ? this.stopPolling() : this.startPolling();
        },

        startPolling() {
            this.polling     = true;
            this.pollInterval = setInterval(() => this.fetchStatus(), 10000);
        },

        stopPolling() {
            this.polling = false;
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        },

        async fetchStatus() {
            try {
                const response = await fetch(`/risk/${this.accountId}/status`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                    },
                });
                const json = await response.json();
                if (json.success) {
                    this.data        = json.data;
                    this.lastUpdated = new Date().toLocaleTimeString();
                }
            } catch (err) {
                console.error('Risk status poll failed:', err);
            }
        },

        // ---- Circuit breaker reset ----
        async resetCircuit() {
            if (! confirm(
                '⚠️ Are you sure you want to manually resume trading?\n\n' +
                'Ensure you have reviewed today\'s performance before proceeding.'
            )) return;

            this.resetting    = true;
            this.resetMsg     = '';
            this.resetSuccess = false;

            try {
                const response = await fetch(`/risk/${this.accountId}/reset`, {
                    method:  'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                        'X-CSRF-TOKEN':
                            document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                });

                const json = await response.json();
                this.resetSuccess = json.success;
                this.resetMsg     = json.message ?? (json.success
                    ? 'Trading resumed successfully.'
                    : 'Failed to reset circuit breaker.');

                if (json.success) {
                    // Refresh local data after a short delay
                    setTimeout(() => this.fetchStatus(), 1000);
                }
            } catch (err) {
                this.resetMsg = 'Network error: ' + err.message;
            } finally {
                this.resetting = false;
            }
        },

        // Cleanup on component destroy
        destroy() {
            this.stopPolling();
        },
    };
}
</script>

@endsection
