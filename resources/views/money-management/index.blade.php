{{-- resources/views/money-management/index.blade.php --}}

@extends('layouts.app')

@section('title', 'Money Management Engine')

@section('content')

{{-- ============================================================
     Page Header
     ============================================================ --}}
<div class="mb-8 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
            <span class="text-brand-400">💰</span> Money Management Engine
        </h1>
        <p class="mt-1 text-sm text-gray-400 font-medium">
            Configure stake sizing strategies per trading account. Use the
            <span class="text-brand-400 font-bold">Stake Preview</span>
            calculator to model losing streaks before going live.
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
        x-init="setTimeout(() => show = false, 4000)"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="mb-6 flex items-start gap-3 rounded-2xl border border-profit/30
               bg-profit/10 px-5 py-4 backdrop-blur-md shadow-lg shadow-profit/5"
    >
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-profit" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-sm font-bold tracking-wide text-profit">{{ session('success') }}</p>
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-500/30 bg-red-500/10 px-5 py-4 backdrop-blur-md shadow-lg shadow-red-500/5">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
        <div class="text-sm font-bold tracking-wide text-red-400">
            <p class="mb-1">Please fix the following errors:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs font-medium">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

{{-- ============================================================
     Existing Settings Cards
     ============================================================ --}}
@if ($settings->isNotEmpty())
    <div class="mb-10 space-y-6">
        <h2 class="text-sm font-bold text-white uppercase tracking-widest flex items-center gap-2">
            <svg class="h-4 w-4 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
            </svg>
            Active Configurations
        </h2>

        @foreach ($settings as $setting)
            @php
                // Clean up broker name mapping (e.g., pocket_option -> Pocket Option)
                $brokerRaw = $setting->tradingAccount->broker_display_name
                          ?? $setting->tradingAccount->broker
                          ?? $setting->tradingAccount->account_type
                          ?? 'UNKNOWN BROKER';

                // Handle enum values if returned
                $brokerRaw = $brokerRaw instanceof \UnitEnum ? $brokerRaw->value : $brokerRaw;

                // Format nicely
                $brokerDisplay = ucwords(str_replace('_', ' ', $brokerRaw));
            @endphp

            {{-- ----------------------------------------------------------------
                 Individual setting card — each has its own Alpine component
                 so previews are independent of one another.
                 ---------------------------------------------------------------- --}}
            <div
                x-data="stakePreview(
                    {{ $setting->id }},
                    '{{ $setting->strategy_type->value ?? '' }}',
                    {{ (float) $setting->base_stake_amount }},
                    {{ (float) $setting->max_stake_amount }}
                )"
                class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40
                       backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden"
            >
                <div class="absolute inset-0 bg-gradient-to-br from-brand-500/5 to-transparent pointer-events-none"></div>

                {{-- Card Header --}}
                <div class="relative flex items-center justify-between
                            border-b border-gray-700/60 px-6 py-4 bg-gray-900/40">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center
                                    rounded-xl bg-brand-500/10 border border-brand-500/20 shadow-inner">
                            <svg class="h-5 w-5 text-brand-400" fill="none"
                                 stroke="currentColor" stroke-width="2"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-base font-bold text-white tracking-tight">
                                {{ $setting->tradingAccount->name ?? 'Account #'.$setting->trading_account_id }}
                            </p>
                            <p class="text-xs font-semibold text-gray-400 tracking-wide uppercase">
                                {{ $brokerDisplay }}
                            </p>
                        </div>
                    </div>

                    {{-- Strategy Badge --}}
                    <span @class([
                        'inline-flex items-center rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-widest shadow-inner',
                        'bg-brand-500/10 text-brand-400 ring-1 ring-inset ring-brand-500/30'
                            => $setting->strategy_type === \App\Enums\StakingStrategy::FLAT,
                        'bg-amber-500/10 text-amber-400 ring-1 ring-inset ring-amber-500/30'
                            => $setting->strategy_type === \App\Enums\StakingStrategy::MARTINGALE,
                        'bg-profit/10 text-profit ring-1 ring-inset ring-profit/30'
                            => $setting->strategy_type === \App\Enums\StakingStrategy::COMPOUND,
                    ])>
                        {{ $setting->strategy_type->label() ?? 'UNKNOWN' }}
                    </span>
                </div>

                {{-- Card Body: Settings Summary + Edit Form --}}
                <div class="relative px-6 py-6 grid grid-cols-1 lg:grid-cols-2 gap-8">

                    {{-- Left: Current values --}}
                    <div class="space-y-5">
                        <h3 class="text-[11px] font-bold uppercase tracking-widest text-slate-400">
                            Current Settings
                        </h3>

                        <dl class="grid grid-cols-2 gap-4">
                            <div class="bg-gray-900/40 rounded-xl border border-gray-700/50 p-3 shadow-inner">
                                <dt class="text-[10px] uppercase tracking-widest text-slate-500 font-bold mb-1">Base Stake</dt>
                                <dd class="text-base font-mono font-bold text-white">
                                    ${{ number_format((float) $setting->base_stake_amount, 2) }}
                                </dd>
                            </div>
                            <div class="bg-gray-900/40 rounded-xl border border-gray-700/50 p-3 shadow-inner">
                                <dt class="text-[10px] uppercase tracking-widest text-slate-500 font-bold mb-1">Max Stake</dt>
                                <dd class="text-base font-mono font-bold text-white">
                                    ${{ number_format((float) $setting->max_stake_amount, 2) }}
                                </dd>
                            </div>

                            @if ($setting->martingale_multiplier !== null)
                                <div class="bg-amber-500/5 rounded-xl border border-amber-500/10 p-3 shadow-inner">
                                    <dt class="text-[10px] uppercase tracking-widest text-amber-400/70 font-bold mb-1">Multiplier</dt>
                                    <dd class="text-base font-mono font-bold text-amber-400">
                                        ×{{ number_format((float) $setting->martingale_multiplier, 2) }}
                                    </dd>
                                </div>
                            @endif

                            @if ($setting->compound_percentage !== null)
                                <div class="bg-profit/5 rounded-xl border border-profit/10 p-3 shadow-inner">
                                    <dt class="text-[10px] uppercase tracking-widest text-profit/70 font-bold mb-1">Compound %</dt>
                                    <dd class="text-base font-mono font-bold text-profit">
                                        {{ number_format((float) $setting->compound_percentage, 2) }}%
                                    </dd>
                                </div>
                            @endif

                            <div class="col-span-2 mt-2">
                                <dt class="text-[10px] uppercase tracking-widest text-slate-500 font-bold">Strategy Description</dt>
                                <dd class="text-sm font-medium text-gray-300 mt-1 leading-relaxed bg-gray-900/30 rounded-xl p-3 border border-gray-700/30">
                                    {{ $setting->strategy_type->description() ?? 'No description available.' }}
                                </dd>
                            </div>
                        </dl>

                        {{-- Last updated --}}
                        <p class="text-[10px] font-bold tracking-widest uppercase text-gray-500 flex items-center gap-1">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Updated: {{ $setting->updated_at?->diffForHumans() ?? '—' }}
                        </p>
                    </div>

                    {{-- Right: Preview Calculator --}}
                    <div class="bg-gray-900/50 rounded-2xl border border-gray-700/50 p-5 shadow-inner">
                        <h3 class="text-[11px] font-bold uppercase tracking-widest text-brand-400 mb-5 flex items-center gap-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625z" />
                            </svg>
                            Stake Preview Calculator
                        </h3>

                        <div class="flex flex-col sm:flex-row items-end gap-3 mb-5">
                            {{-- Starting balance override --}}
                            <div class="w-full sm:w-auto">
                                <label class="block text-[10px] font-bold tracking-widest uppercase text-gray-400 mb-1.5">
                                    Starting Balance ($)
                                </label>
                                <input
                                    type="number"
                                    x-model.number="startingBalance"
                                    min="1"
                                    step="0.01"
                                    placeholder="Auto"
                                    class="w-full sm:w-36 rounded-xl border border-gray-700/60
                                           bg-gray-800 px-3 py-2 text-sm text-white font-mono
                                           placeholder-gray-500 focus:border-brand-500
                                           focus:outline-none focus:ring-1 focus:ring-brand-500 shadow-inner"
                                />
                            </div>

                            {{-- Number of losses --}}
                            <div class="w-full sm:w-auto flex-1">
                                <label class="block text-[10px] font-bold tracking-widest uppercase text-gray-400 mb-1.5">
                                    Consecutive Losses
                                </label>
                                <select
                                    x-model.number="losses"
                                    class="w-full rounded-xl border border-gray-700/60
                                           bg-gray-800 px-3 py-2 text-sm text-white font-medium
                                           focus:border-brand-500 focus:outline-none
                                           focus:ring-1 focus:ring-brand-500 shadow-inner appearance-none"
                                >
                                    @foreach (range(3, 20) as $n)
                                        <option value="{{ $n }}"
                                            {{ $n === 5 ? 'selected' : '' }}>
                                            {{ $n }} losses
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Run button --}}
                            <button
                                @click="runPreview"
                                :disabled="loading"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl
                                       bg-brand-600 px-4 py-2 text-sm font-bold tracking-wide
                                       text-white hover:bg-brand-500 disabled:opacity-50
                                       disabled:cursor-not-allowed transition-all shadow-lg shadow-brand-500/20"
                            >
                                <svg x-show="loading"
                                     class="h-4 w-4 animate-spin"
                                     fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12"
                                            r="10" stroke="currentColor"
                                            stroke-width="4"/>
                                    <path class="opacity-75" fill="currentColor"
                                          d="M4 12a8 8 0 018-8v8H4z"/>
                                </svg>
                                <span x-text="loading ? 'Calculating…' : 'Run Preview'"></span>
                            </button>
                        </div>

                        {{-- Error state --}}
                        <div x-show="errorMsg" x-cloak
                             class="mb-4 rounded-xl border border-red-500/30
                                    bg-red-500/10 px-4 py-3 text-xs font-bold text-red-400">
                            <span x-text="errorMsg"></span>
                        </div>

                        {{-- Preview Table --}}
                        <div x-show="rows.length > 0" x-cloak>
                            <div class="overflow-x-auto rounded-xl border border-gray-700/60 shadow-inner bg-gray-800/50">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-gray-900/60 border-b border-gray-700/60">
                                        <tr>
                                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-widest text-gray-400">#</th>
                                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-widest text-gray-400">Bal Before</th>
                                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-widest text-gray-400">Stake</th>
                                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-widest text-gray-400">Bal After</th>
                                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-widest text-gray-400">Drawdown</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-700/50">
                                        <template x-for="row in rows" :key="row.round">
                                            <tr :class="row.is_capped
                                                    ? 'bg-amber-500/10'
                                                    : 'hover:bg-gray-700/30'"
                                                class="transition-colors duration-150">
                                                <td class="px-4 py-3 text-gray-400 font-mono font-semibold"
                                                    x-text="row.round"></td>
                                                <td class="px-4 py-3 text-gray-300 font-mono"
                                                    x-text="'$' + row.balance_before.toFixed(2)"></td>
                                                <td class="px-4 py-3 font-mono font-bold"
                                                    :class="row.is_capped
                                                        ? 'text-amber-400'
                                                        : 'text-white'"
                                                    x-text="'$' + row.stake.toFixed(2) + (row.is_capped ? ' ⚠' : '')">
                                                </td>
                                                <td class="px-4 py-3 font-mono"
                                                    :class="row.balance_after < row.balance_before * 0.5
                                                        ? 'text-red-400 font-bold'
                                                        : 'text-gray-300'"
                                                    x-text="'$' + row.balance_after.toFixed(2)"></td>
                                                <td class="px-4 py-3 font-mono font-bold"
                                                    :class="row.drawdown_pct > 20
                                                        ? 'text-red-400'
                                                        : row.drawdown_pct > 10
                                                            ? 'text-amber-400'
                                                            : 'text-gray-400'"
                                                    x-text="row.drawdown_pct.toFixed(2) + '%'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    {{-- Summary footer --}}
                                    <tfoot class="border-t border-gray-700/60 bg-gray-900/60">
                                        <tr>
                                            <td colspan="3"
                                                class="px-4 py-3 text-[10px] uppercase tracking-widest text-gray-400 font-bold">
                                                Total lost after <span x-text="rows.length"></span> losses:
                                            </td>
                                            <td colspan="2"
                                                class="px-4 py-3 text-sm font-mono font-bold text-red-400">
                                                −$<span x-text="totalLost.toFixed(2)"></span>
                                                <span class="text-[10px] text-red-400/70 ml-1 font-sans">(<span x-text="totalDrawdownPct.toFixed(2)"></span>%)</span>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            {{-- Cap warning --}}
                            <div x-show="rows.some(r => r.is_capped)"
                               class="mt-3 flex items-start gap-2 text-xs font-bold text-amber-400 bg-amber-500/10 rounded-lg p-3 border border-amber-500/20">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span>Rows highlighted in amber hit the maximum stake cap limit.</span>
                            </div>
                        </div>

                        {{-- Empty state --}}
                        <div x-show="rows.length === 0 && !loading && !errorMsg"
                             class="flex flex-col items-center justify-center
                                    rounded-xl border border-dashed border-gray-700/60
                                    py-10 text-center text-gray-500 bg-gray-800/30">
                            <div class="h-12 w-12 rounded-full bg-gray-800 border border-gray-700/50 flex items-center justify-center mb-3 shadow-inner">
                                <svg class="h-6 w-6 text-gray-500"
                                     fill="none" stroke="currentColor"
                                     stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621
                                             0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21
                                             6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621
                                             0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125
                                             1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625z"/>
                                </svg>
                            </div>
                            <p class="text-sm font-medium tracking-wide">Click <strong class="text-gray-300">Run Preview</strong> to model a losing streak.</p>
                        </div>
                    </div>
                </div>

                {{-- Collapsible Edit Form --}}
                <div x-data="{ open: false }" class="relative">
                    <button
                        @click="open = !open"
                        class="w-full flex items-center justify-between
                               border-t border-gray-700/60 bg-gray-900/60 px-6 py-4
                               text-sm font-bold tracking-wide text-gray-400 hover:text-white
                               hover:bg-gray-800 transition-colors"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.107-1.204l-.527-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Edit Configuration Settings
                        </span>
                        <svg :class="open ? 'rotate-180 text-brand-400' : ''"
                             class="h-4 w-4 transition-transform duration-200"
                             fill="none" stroke="currentColor"
                             stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open"
                         x-collapse
                         class="border-t border-gray-700/60 bg-gray-800/80 px-6 py-6 shadow-inner">
                        @include('money-management._form', [
                            'formSetting'    => $setting,
                            'strategies'     => $strategies,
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
<div x-data="{ open: {{ $settings->isEmpty() ? 'true' : 'false' }} }"
     class="rounded-2xl border border-dashed border-gray-700/60
            bg-gray-800/40 backdrop-blur-md overflow-hidden transition-all duration-300 hover:border-brand-500/50 hover:bg-gray-800/60">
    <button
        @click="open = !open"
        class="w-full flex items-center justify-between
               px-6 py-5 text-sm font-bold tracking-wide text-gray-300
               hover:text-white transition-colors"
    >
        <span class="flex items-center gap-3">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-500/10 border border-brand-500/20 shadow-inner">
                <svg class="h-4 w-4 text-brand-400" fill="none"
                     stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 4v16m8-8H4"/>
                </svg>
            </div>
            Add / Configure a Trading Account
        </span>
        <svg :class="open ? 'rotate-180 text-brand-400' : ''"
             class="h-5 w-5 transition-transform duration-200 text-gray-500"
             fill="none" stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-show="open" x-collapse class="border-t border-gray-700/60 bg-gray-900/40 px-6 py-6 shadow-inner">
        @include('money-management._form', [
            'formSetting'     => null,
            'strategies'      => $strategies,
            'tradingAccounts' => $tradingAccounts,
        ])
    </div>
</div>

{{-- ============================================================
     Alpine JS Component
     ============================================================ --}}
<script>
function stakePreview(settingId, strategy, baseStake, maxStake) {
    return {
        settingId:        settingId,
        strategy:         strategy,
        baseStake:        baseStake,
        maxStake:         maxStake,
        losses:           5,
        startingBalance:  '',
        rows:             [],
        loading:          false,
        errorMsg:         '',

        get totalLost() {
            if (!this.rows.length) return 0;
            const first  = this.rows[0].balance_before;
            const last   = this.rows[this.rows.length - 1].balance_after;
            return Math.max(0, first - last);
        },

        get totalDrawdownPct() {
            if (!this.rows.length) return 0;
            const first = this.rows[0].balance_before;
            if (first <= 0) return 0;
            return (this.totalLost / first) * 100;
        },

        async runPreview() {
            this.loading  = true;
            this.errorMsg = '';
            this.rows     = [];

            try {
                const params = new URLSearchParams({ losses: this.losses });
                if (this.startingBalance) {
                    params.append('starting_balance', this.startingBalance);
                }

                const url      = `/money-management/${this.settingId}/preview?${params}`;
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                    },
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    this.errorMsg = data.message ?? 'An unexpected error occurred.';
                    return;
                }

                this.rows = data.rows;

            } catch (err) {
                this.errorMsg = 'Network error: ' + err.message;
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>

@endsection
