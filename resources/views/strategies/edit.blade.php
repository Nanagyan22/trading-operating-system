{{--
    Strategy Engine — Edit Form
    Brand-Aligned Dark Mode UI | Glassmorphism
--}}

@extends('layouts.app')

@section('title', 'Edit Engine Pipeline')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto space-y-8">

    {{-- ── Hidden Delete Form (Fixes HTML nesting bug) ───────────────────── --}}
    <form id="delete-strategy-form" method="POST" action="{{ route('strategies.destroy', $strategy->id) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    {{-- ── Page Header ──────────────────────────────────────────────────── --}}
    <div class="mb-8">
        <div class="flex items-center gap-3 mb-1">
            <a href="{{ route('strategies.index') }}"
               class="text-[#0284c7] hover:text-[#0ea5e9] transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <h1 class="text-2xl font-bold text-[#0284c7] tracking-tight">
                Edit Pipeline: <span class="text-[#0ea5e9]">{{ $strategy->name }}</span>
            </h1>
        </div>
        <p class="text-[#0284c7]/80 font-medium text-sm ml-9 leading-relaxed">
            Modify the configuration parameters for this automated Smart Engine pipeline.
        </p>
    </div>

    {{-- ── Status Banner ────────────────────────────────────────────────── --}}
    <div class="mb-6">
        <div class="flex items-center justify-between px-5 py-4 rounded-xl backdrop-blur-md border shadow-lg
                    {{ $strategy->isOperational()
                        ? 'bg-[#10b981]/10 border-[#10b981]/30 shadow-[0_0_15px_rgba(16,185,129,0.1)]'
                        : 'bg-amber-500/10 border-amber-500/30 shadow-[0_0_15px_rgba(245,158,11,0.1)]' }}">
            <div class="flex items-center gap-3">
                @if ($strategy->isOperational())
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10b981] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#10b981] shadow-[0_0_5px_rgba(16,185,129,0.8)]"></span>
                    </span>
                    <span class="text-[#10b981] text-sm font-extrabold tracking-wide uppercase">Engine Operational</span>
                @else
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shadow-[0_0_5px_rgba(245,158,11,0.8)]"></span>
                    <span class="text-amber-500 text-sm font-extrabold tracking-wide uppercase">
                        {{ $strategy->configuration_status ?? 'Action Required' }}
                    </span>
                @endif
            </div>
            <span class="text-[#0284c7] font-bold text-xs">
                Created {{ $strategy->created_at->diffForHumans() }}
            </span>
        </div>
    </div>

    {{-- ── Validation Errors ────────────────────────────────────────────── --}}
    @if ($errors->any())
        <div class="mb-6">
            <div class="bg-red-500/10 border border-red-500/30 rounded-xl p-4 backdrop-blur-md shadow-[0_0_15px_rgba(239,68,68,0.1)]">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <div>
                        <p class="text-red-400 font-bold text-sm mb-2">Please fix the following issues:</p>
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li class="text-red-400/80 font-semibold text-xs">{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <form method="POST"
          action="{{ route('strategies.update', $strategy->id) }}"
          class="space-y-6">
        @csrf
        @method('PUT')

        {{-- ── Identity ─────────────────────────────────────────────────── --}}
        <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md p-6 shadow-xl relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

            <div class="flex items-center gap-3 mb-6 mt-1">
                <span class="flex items-center justify-center w-8 h-8 rounded-xl
                             bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9]
                             text-sm font-bold shadow-inner">1</span>
                <h2 class="text-[#0284c7] font-bold text-lg tracking-wide">Engine Identity</h2>
            </div>

            <div class="space-y-5">
                <div>
                    <label for="name" class="block text-sm font-bold text-[#0284c7] mb-1.5">
                        Pipeline Name <span class="text-[#0ea5e9]">*</span>
                    </label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', $strategy->name) }}"
                           required
                           class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl
                                  px-4 py-3 text-white text-sm font-medium placeholder-[#0284c7]/50
                                  focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]/50
                                  focus:border-[#0ea5e9] transition-all duration-200
                                  @error('name') border-red-500/70 @enderror">
                    @error('name')
                        <p class="text-red-400 font-semibold text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-bold text-[#0284c7] mb-1.5">
                        Description
                        <span class="text-[#0284c7]/70 font-semibold text-xs ml-1">(Optional strategy notes)</span>
                    </label>
                    <textarea id="description"
                              name="description"
                              rows="3"
                              class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl
                                     px-4 py-3 text-white text-sm font-medium placeholder-[#0284c7]/50
                                     focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]/50
                                     focus:border-[#0ea5e9] transition-all duration-200
                                     resize-none @error('description') border-red-500/70 @enderror">{{ old('description', $strategy->description) }}</textarea>
                    @error('description')
                        <p class="text-red-400 font-semibold text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- ── Signal Source ─────────────────────────────────────────────── --}}
        <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md p-6 shadow-xl relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

            <div class="flex items-center gap-3 mb-6 mt-1">
                <span class="flex items-center justify-center w-8 h-8 rounded-xl
                             bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9]
                             text-sm font-bold shadow-inner">2</span>
                <h2 class="text-[#0284c7] font-bold text-lg tracking-wide">Data Source</h2>
            </div>

            @if ($telegramSessions->isEmpty())
                <div class="rounded-xl border border-dashed border-[#374151]/60
                            bg-[#111827]/40 p-6 text-center backdrop-blur-md">
                    <p class="text-[#0284c7] font-bold text-sm mb-3">No active Telegram Nodes available.</p>
                    <a href="{{ route('telegram.index') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9] text-sm font-bold hover:bg-[#0ea5e9] hover:text-white transition-all duration-300 shadow-[0_0_10px_rgba(14,165,233,0.1)] hover:shadow-[0_0_15px_rgba(14,165,233,0.3)]">
                        Connect Telegram Node →
                    </a>
                </div>
            @else
                <div>
                    <label for="telegram_session_id" class="block text-sm font-bold text-[#0284c7] mb-1.5">
                        Select Ingestion Node
                    </label>
                    <div class="relative">
                        <select id="telegram_session_id"
                                name="telegram_session_id"
                                class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl
                                       px-4 py-3 text-white text-sm font-medium appearance-none
                                       focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]/50
                                       focus:border-[#0ea5e9] transition-all duration-200
                                       @error('telegram_session_id') border-red-500/70 @enderror">
                            <option value="" class="bg-[#111827] text-gray-400">— Keep Offline (Draft Mode) —</option>
                            @foreach ($telegramSessions as $session)
                                <option value="{{ $session->id }}" class="bg-[#111827]"
                                    {{ old('telegram_session_id', $strategy->telegram_session_id) == $session->id ? 'selected' : '' }}>
                                    {{ $session->display_name }}
                                    ({{ $session->channels->count() }} Subscribed Channel{{ $session->channels->count() !== 1 ? 's' : '' }})
                                    @if (!$session->isConnected()) — [⚠ Node Offline] @endif
                                </option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-[#0284c7]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                    @error('telegram_session_id')
                        <p class="text-red-400 font-semibold text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </div>

        {{-- ── Execution Target ────────────────────────────────────────────── --}}
        <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md p-6 shadow-xl relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

            <div class="flex items-center gap-3 mb-6 mt-1">
                <span class="flex items-center justify-center w-8 h-8 rounded-xl
                             bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9]
                             text-sm font-bold shadow-inner">3</span>
                <h2 class="text-[#0284c7] font-bold text-lg tracking-wide">Execution Target</h2>
            </div>

            @if ($tradingAccounts->isEmpty())
                <div class="rounded-xl border border-dashed border-[#374151]/60
                            bg-[#111827]/40 p-6 text-center backdrop-blur-md">
                    <p class="text-[#0284c7] font-bold text-sm mb-3">No Execution Accounts configured.</p>
                    <a href="{{ route('trading-accounts.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9] text-sm font-bold hover:bg-[#0ea5e9] hover:text-white transition-all duration-300 shadow-[0_0_10px_rgba(14,165,233,0.1)] hover:shadow-[0_0_15px_rgba(14,165,233,0.3)]">
                        Add Broker Integration →
                    </a>
                </div>
            @else
                <div class="space-y-3">
                    <label class="block text-sm font-bold text-[#0284c7] mb-2">
                        Select Target Broker Account
                    </label>
                    @foreach ($tradingAccounts as $account)
                        <label class="flex items-start gap-4 p-4 rounded-xl border cursor-pointer
                                      transition-all duration-200
                                      {{ old('trading_account_id', $strategy->trading_account_id) == $account->id
                                          ? 'border-[#0ea5e9] bg-[#0ea5e9]/10 shadow-[inset_0_0_15px_rgba(14,165,233,0.15)]'
                                          : 'border-[#374151]/60 bg-[#111827]/40 hover:border-[#0ea5e9]/50 hover:bg-[#111827]/60' }}">

                            <input type="radio"
                                   name="trading_account_id"
                                   value="{{ $account->id }}"
                                   {{ old('trading_account_id', $strategy->trading_account_id) == $account->id ? 'checked' : '' }}
                                   class="mt-1 text-[#0ea5e9] focus:ring-[#0ea5e9] bg-[#111827] border-[#374151]/60">

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-white font-bold text-sm tracking-tight">{{ $account->name }}</span>

                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider
                                                 {{ $account->account_type->value === 'demo'
                                                     ? 'bg-amber-500/10 text-amber-500 border border-amber-500/20'
                                                     : 'bg-red-500/10 text-red-500 border border-red-500/20' }}">
                                        {{ $account->account_type->label() }}
                                    </span>

                                    @if ($account->isReady())
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md
                                                     text-[10px] font-bold uppercase tracking-wider
                                                     bg-[#10b981]/10 text-[#10b981] border border-[#10b981]/20 shadow-[0_0_8px_rgba(16,185,129,0.15)]">
                                            <span class="relative flex h-1.5 w-1.5">
                                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10b981] opacity-75"></span>
                                              <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-[#10b981]"></span>
                                            </span>
                                            Engine Ready
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="text-[#0284c7] text-xs font-bold">{{ $account->broker_display_name }}</span>
                                    <span class="text-[#374151]/80 text-xs">•</span>
                                    <span class="text-[#0284c7] font-semibold text-xs">
                                        Live Bal: <span class="{{ $account->balance > 0 ? 'text-[#10b981] font-extrabold' : 'text-white font-bold' }}">{{ number_format($account->balance, 2) }} {{ $account->currency }}</span>
                                    </span>
                                </div>
                            </div>
                        </label>
                    @endforeach

                    <label class="flex items-center gap-4 p-4 rounded-xl border cursor-pointer
                                  transition-all duration-200 border-[#374151]/60
                                  bg-[#111827]/40 hover:border-[#0ea5e9]/50 hover:bg-[#111827]/60">
                        <input type="radio"
                               name="trading_account_id"
                               value=""
                               {{ old('trading_account_id', $strategy->trading_account_id) === null ? 'checked' : '' }}
                               class="text-[#0ea5e9] focus:ring-[#0ea5e9] bg-[#111827] border-[#374151]/60">
                        <span class="text-[#0284c7]/80 text-sm italic font-bold">Save as draft (Assign target execution later)</span>
                    </label>

                    @error('trading_account_id')
                        <p class="text-red-400 font-semibold text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </div>

        {{-- ── Risk Management (ADDED DECIMALS HERE) ─────────────────────── --}}
        <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md p-6 shadow-xl relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

            <div class="flex items-center gap-3 mb-2 mt-1">
                <span class="flex items-center justify-center w-8 h-8 rounded-xl
                             bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9]
                             text-sm font-bold shadow-inner">4</span>
                <h2 class="text-[#0284c7] font-bold text-lg tracking-wide">Risk Management</h2>
            </div>

            <p class="text-[#0284c7]/80 font-medium text-sm mb-5 leading-relaxed pl-11">
                Configure base stakes and loss-recovery mechanics.
            </p>

            <div class="space-y-5 pl-11">
                <div>
                    <label for="base_stake" class="block text-sm font-bold text-[#0284c7] mb-1.5">
                        Base Stake Amount ($) <span class="text-[#0ea5e9]">*</span>
                    </label>
                    <input type="number"
                           id="base_stake"
                           name="base_stake"
                           value="{{ old('base_stake', $strategy->base_stake ?? '') }}"
                           step="any"
                           min="0.1"
                           required
                           placeholder="0.20"
                           class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl
                                  px-4 py-3 text-white text-sm font-medium placeholder-[#0284c7]/50
                                  focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]/50
                                  focus:border-[#0ea5e9] transition-all duration-200
                                  @error('base_stake') border-red-500/70 @enderror">
                    @error('base_stake')
                        <p class="text-red-400 font-semibold text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- ── Activation Toggle ─────────────────────────────────────────── --}}
        <div class="rounded-xl border border-[#0ea5e9]/40 bg-[#1f2937]/40 backdrop-blur-md p-6 shadow-[0_0_25px_rgba(14,165,233,0.1)] relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mt-1">
                <div>
                    <h3 class="text-[#0284c7] font-bold text-lg tracking-wide flex items-center gap-2">
                        Engine Status
                    </h3>
                    <p class="text-[#0284c7]/80 font-medium text-sm mt-1 leading-relaxed max-w-lg">
                        Enable to arm the automated trading engine. It will immediately begin processing signals based on these configurations.
                    </p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer flex-shrink-0">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           {{ old('is_active', $strategy->is_active) ? 'checked' : '' }}
                           class="sr-only peer">
                    <div class="w-14 h-7 bg-[#111827] peer-focus:outline-none
                                peer-focus:ring-2 peer-focus:ring-[#0ea5e9]/50
                                rounded-full peer
                                peer-checked:after:translate-x-full
                                peer-checked:after:border-white after:content-['']
                                after:absolute after:top-[2px] after:left-[2px]
                                after:bg-[#374151] peer-checked:after:bg-white after:rounded-full after:h-6 after:w-6
                                after:transition-all peer-checked:bg-[#0ea5e9]
                                border border-[#374151]/60 peer-checked:border-[#0ea5e9] shadow-inner"></div>
                </label>
            </div>
        </div>

        {{-- ── Actions (FIXED CUT-OFF HERE) ────────────────────────────────── --}}
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 pb-8">
            <div class="flex items-center gap-3 w-full sm:w-auto">
                <a href="{{ route('strategies.index') }}"
                   class="px-5 py-2.5 rounded-xl border border-[#374151]/60 text-[#0284c7] bg-[#111827]/40 backdrop-blur-md
                          text-sm font-bold hover:text-[#0ea5e9] hover:bg-[#1f2937] hover:border-[#0ea5e9]/50
                          transition-all duration-200">
                    Cancel
                </a>

                {{-- Trigger the external hidden form --}}
                <button type="button"
                        onclick="if(confirm('Remove pipeline \'{{ addslashes($strategy->name) }}\'? This cannot be undone. Linked channels will be unassigned but not deleted.')) document.getElementById('delete-strategy-form').submit();"
                        class="px-5 py-2.5 rounded-xl border border-red-500/30 text-red-500 bg-red-500/10 backdrop-blur-md
                               text-sm font-bold hover:text-white hover:bg-red-500 hover:border-red-500
                               transition-all duration-200">
                    Delete Pipeline
                </button>
            </div>

            <button type="submit"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-sm font-bold shadow-[0_0_15px_rgba(14,165,233,0.3)] hover:shadow-[0_0_20px_rgba(14,165,233,0.5)] transition-all duration-300 hover:scale-[1.02]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                Save Configurations
            </button>
        </div>

    </form>
</div>
@endsection
