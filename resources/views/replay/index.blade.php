{{-- resources/views/replay/index.blade.php --}}

@extends('layouts.app')

@section('title', 'Replay System — Backtesting')

@section('content')

{{-- ================================================================
     Page Header
     ================================================================ --}}
<div class="mb-8">
    <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
        ⏪ Replay System
        <span class="text-sm font-normal text-gray-400 ml-1">Historical Backtesting</span>
    </h1>
    <p class="mt-1 text-sm text-gray-400 max-w-2xl">
        Select an asset, date range, and strategy. Laravel will dispatch the request
        to the Python engine via Redis. Results populate automatically when complete.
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
         class="mb-6 flex items-center gap-3 rounded-lg border border-emerald-500/30
                bg-emerald-500/10 px-4 py-3 text-emerald-400 text-sm">
        <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0
                     00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414
                     1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-6 rounded-lg border border-red-500/30 bg-red-500/10
                px-4 py-3 text-red-400 text-sm">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 rounded-lg border border-red-500/30 bg-red-500/10
                px-4 py-3 text-red-400 text-sm">
        <p class="font-semibold mb-1">Please fix the following:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- ================================================================
     New Backtest Form
     ================================================================ --}}
<div class="mb-10 rounded-xl border border-gray-700/60
            bg-gray-800/50 backdrop-blur-sm
            ring-1 ring-inset ring-white/5 overflow-hidden">

    <div class="border-b border-gray-700/60 px-6 py-4 flex items-center gap-3">
        <div class="flex h-8 w-8 items-center justify-center
                    rounded-lg bg-indigo-500/20 text-indigo-400">
            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M14.752 11.168l-3.197-2.132A1 1 0 0010
                         9.87v4.263a1 1 0 001.555.832l3.197-2.132a1
                         1 0 000-1.664z"/>
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <h2 class="text-sm font-semibold text-white">Start New Backtest</h2>
            <p class="text-xs text-gray-400">
                Results are processed by Python and returned asynchronously.
            </p>
        </div>
    </div>

    <form method="POST"
          action="{{ route('replay.store') }}"
          x-data="{ submitting: false }"
          @submit="submitting = true"
          class="px-6 py-5">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">

            {{-- Asset --}}
            <div>
                <label for="asset"
                       class="block text-xs font-medium text-gray-400 mb-1.5">
                    Asset <span class="text-red-500">*</span>
                </label>
                <select
                    id="asset"
                    name="asset"
                    required
                    class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                           px-3 py-2 text-sm text-white focus:border-indigo-500
                           focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
                    <option value="">— Select asset —</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset }}"
                            @selected(old('asset') === $asset)>
                            {{ $asset }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Strategy --}}
            <div>
                <label for="strategy_id"
                       class="block text-xs font-medium text-gray-400 mb-1.5">
                    Strategy
                    <span class="text-gray-500 font-normal">(optional)</span>
                </label>
                <select
                    id="strategy_id"
                    name="strategy_id"
                    class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                           px-3 py-2 text-sm text-white focus:border-indigo-500
                           focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
                    <option value="">— No strategy —</option>
                    @foreach ($strategies as $strategy)
                        <option value="{{ $strategy->id }}"
                            @selected(old('strategy_id') == $strategy->id)>
                            {{ $strategy->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Initial Balance --}}
            <div>
                <label for="initial_balance"
                       class="block text-xs font-medium text-gray-400 mb-1.5">
                    Initial Balance ($) <span class="text-red-500">*</span>
                </label>
                <input
                    type="number"
                    id="initial_balance"
                    name="initial_balance"
                    value="{{ old('initial_balance', '10000') }}"
                    min="1"
                    step="0.01"
                    required
                    placeholder="e.g. 10000.00"
                    class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                           px-3 py-2 text-sm text-white placeholder-gray-500
                           focus:border-indigo-500 focus:outline-none
                           focus:ring-1 focus:ring-indigo-500"
                />
            </div>

            {{-- Start Date --}}
            <div>
                <label for="start_date"
                       class="block text-xs font-medium text-gray-400 mb-1.5">
                    Start Date <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="{{ old('start_date') }}"
                    max="{{ now()->toDateString() }}"
                    required
                    class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                           px-3 py-2 text-sm text-white
                           focus:border-indigo-500 focus:outline-none
                           focus:ring-1 focus:ring-indigo-500
                           [color-scheme:dark]"
                />
            </div>

            {{-- End Date --}}
            <div>
                <label for="end_date"
                       class="block text-xs font-medium text-gray-400 mb-1.5">
                    End Date <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="{{ old('end_date') }}"
                    max="{{ now()->toDateString() }}"
                    required
                    class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                           px-3 py-2 text-sm text-white
                           focus:border-indigo-500 focus:outline-none
                           focus:ring-1 focus:ring-indigo-500
                           [color-scheme:dark]"
                />
            </div>

            {{-- Submit --}}
            <div class="flex items-end">
                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full inline-flex items-center justify-center gap-2
                           rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold
                           text-white hover:bg-indigo-500 disabled:opacity-60
                           disabled:cursor-not-allowed transition-colors
                           focus:outline-none focus:ring-2 focus:ring-indigo-500
                           focus:ring-offset-2 focus:ring-offset-gray-900"
                >
                    <svg x-show="submitting"
                         class="h-4 w-4 animate-spin"
                         fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor"
                              d="M4 12a8 8 0 018-8v8H4z"/>
                    </svg>
                    <svg x-show="!submitting" class="h-4 w-4"
                         fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span x-text="submitting ? 'Dispatching…' : 'Run Backtest'"></span>
                </button>
            </div>
        </div>
    </form>
</div>

{{-- ================================================================
     Past Sessions Table
     ================================================================ --}}
<div class="rounded-xl border border-gray-700/60
            bg-gray-800/50 backdrop-blur-sm
            ring-1 ring-inset ring-white/5 overflow-hidden">

    <div class="border-b border-gray-700/60 px-6 py-4 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-white">
            Past Replay Sessions
        </h2>
        <span class="text-xs text-gray-500">
            {{ $sessions->count() }} session{{ $sessions->count() !== 1 ? 's' : '' }}
        </span>
    </div>

    @if ($sessions->isEmpty())
        <div class="flex flex-col items-center justify-center py-16 text-center">
            <svg class="h-10 w-10 text-gray-700 mb-3"
                 fill="none" stroke="currentColor"
                 stroke-width="1" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-gray-400 font-medium">No backtest sessions yet.</p>
            <p class="text-gray-600 text-sm mt-1">
                Use the form above to run your first historical replay.
            </p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700/40 bg-gray-700/20 text-xs">
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">#</th>
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">Asset</th>
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">Strategy</th>
                        <th class="px-5 py-3 text-left text-gray-400 font-medium">Date Range</th>
                        <th class="px-5 py-3 text-right text-gray-400 font-medium">
                            Initial Balance
                        </th>
                        <th class="px-5 py-3 text-right text-gray-400 font-medium">
                            Net Profit
                        </th>
                        <th class="px-5 py-3 text-center text-gray-400 font-medium">Trades</th>
                        <th class="px-5 py-3 text-center text-gray-400 font-medium">Status</th>
                        <th class="px-5 py-3 text-center text-gray-400 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @foreach ($sessions as $session)
                        @php
                            $profit = $session->total_profit;
                        @endphp
                        <tr class="hover:bg-gray-700/20 transition-colors group">
                            <td class="px-5 py-3.5 text-gray-500 font-mono text-xs">
                                #{{ $session->id }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-mono font-semibold text-white">
                                    {{ $session->asset }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-400">
                                {{ $session->strategy?->name ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-gray-400 text-xs font-mono">
                                {{ $session->start_date->format('Y-m-d') }}
                                →
                                {{ $session->end_date->format('Y-m-d') }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-gray-300">
                                ${{ number_format((float) $session->initial_balance, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono font-semibold">
                                @if ($profit === null)
                                    <span class="text-gray-600">—</span>
                                @elseif ($profit >= 0)
                                    <span class="text-emerald-400">
                                        +${{ number_format($profit, 2) }}
                                    </span>
                                @else
                                    <span class="text-red-400">
                                        -${{ number_format(abs($profit), 2) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="text-gray-300 font-mono text-xs">
                                    {{ $session->replay_trades_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @php
                                    $badgeClass = match($session->status) {
                                        'completed' => 'bg-emerald-500/20 text-emerald-400 ring-1 ring-emerald-500/30',
                                        'running'   => 'bg-blue-500/20 text-blue-400 ring-1 ring-blue-500/30',
                                        'failed'    => 'bg-red-500/20 text-red-400 ring-1 ring-red-500/30',
                                        default     => 'bg-yellow-500/20 text-yellow-400 ring-1 ring-yellow-500/30',
                                    };
                                    $badgeIcon = match($session->status) {
                                        'completed' => '✓',
                                        'running'   => '⟳',
                                        'failed'    => '✗',
                                        default     => '…',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1 rounded-full
                                             px-2.5 py-0.5 text-xs font-semibold
                                             {{ $badgeClass }}">
                                    {{ $badgeIcon }}
                                    {{ ucfirst($session->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <a href="{{ route('replay.show', $session->id) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg
                                          border border-indigo-500/30 bg-indigo-500/10
                                          px-3 py-1.5 text-xs font-medium text-indigo-400
                                          hover:bg-indigo-500/20 transition-colors">
                                    <svg class="h-3.5 w-3.5" fill="none"
                                         stroke="currentColor" stroke-width="2"
                                         viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478
                                                 0 8.268 2.943 9.542 7-1.274 4.057-5.064
                                                 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    View
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
