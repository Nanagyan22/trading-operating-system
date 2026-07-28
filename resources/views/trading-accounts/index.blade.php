{{--
    Trading Accounts — Index View
    Custom Brand Tailwind UI | AlpineJS Real-Time Integration
--}}

@extends('layouts.app')

@section('title', 'Trading Accounts')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8"
     x-data="tradingAccounts()">

    {{-- ── Page Header ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2">
                <span class="text-brand-400">🏦</span> Broker Connections
            </h1>
            <p class="mt-1 text-sm text-slate-400 font-medium">
                Manage your live and simulated trading environments securely.
            </p>
        </div>

        <a href="{{ route('trading-accounts.create') }}"
           class="inline-flex flex-shrink-0 items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5
                  text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-400
                  focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2
                  focus-visible:outline-brand-500 hover:-translate-y-0.5 transition-all duration-200">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Add Account
        </a>
    </div>

    {{-- ── Flash Messages ─────────────────────────────────────────────────────── --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-2xl border border-profit/30 bg-profit/10 px-5 py-4 backdrop-blur-md shadow-lg shadow-profit/5">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-profit" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="text-sm font-bold tracking-wide text-profit">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-2xl border border-red-500/30 bg-red-500/10 px-5 py-4 backdrop-blur-md shadow-lg shadow-red-500/5">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <p class="text-sm font-bold tracking-wide text-red-400">{{ session('error') }}</p>
        </div>
    @endif

    {{-- ── Security Notice ────────────────────────────────────────────────────── --}}
    <div class="relative overflow-hidden rounded-2xl border border-brand-500/30 bg-gray-800/40 px-6 py-5 backdrop-blur-md shadow-lg shadow-black/20">
        <div class="absolute inset-0 bg-gradient-to-br from-brand-500/5 to-transparent mix-blend-overlay pointer-events-none"></div>
        <div class="relative flex items-start gap-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500/10 border border-brand-500/20">
                <svg class="h-5 w-5 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-brand-400 uppercase tracking-widest">Military-Grade Encryption</p>
                <p class="mt-1.5 text-xs text-slate-400 font-medium leading-relaxed">
                    Your broker credentials and API keys are encrypted using AES-256-CBC before storage.
                    They are never logged, transmitted in plaintext, or visible in the database.
                    Verification is performed strictly in-memory by the Smart Trading Engine.
                </p>
            </div>
        </div>
    </div>

    {{-- ── Stats Row ──────────────────────────────────────────────────────────── --}}
    @if($accounts->isNotEmpty())
    <div class="grid grid-cols-2 gap-5 sm:grid-cols-4">
        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 p-5 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-gray-700/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Total Accounts</p>
            <p class="mt-2 text-3xl font-bold font-mono text-white tracking-tight">{{ $accounts->count() }}</p>
        </div>
        <div class="relative rounded-2xl border border-brand-500/30 bg-gray-800/40 p-5 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-brand-500/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-brand-400 uppercase tracking-widest font-bold">Primary Target</p>
            <p class="mt-2 text-base font-bold text-white truncate pt-1">
                {{ $activeAccount?->name ?? '—' }}
            </p>
        </div>
        <div class="relative rounded-2xl border border-profit/30 bg-gray-800/40 p-5 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-profit/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-profit uppercase tracking-widest font-bold">Active Balance</p>
            <p class="mt-2 text-3xl font-bold font-mono tracking-tight text-white">
                @if($activeAccount)
                    <span class="text-sm text-slate-400 font-normal">{{ $activeAccount->currency }}</span>
                    <span class="text-profit" x-text="formatCurrency(balances[{{ $activeAccount->id }}] || {{ $activeAccount->balance }})">
                        {{ number_format($activeAccount->balance, 2) }}
                    </span>
                @else
                    <span class="text-sm text-slate-500">No active account</span>
                @endif
            </p>
        </div>
        <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 p-5 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-gray-700/10 to-transparent pointer-events-none"></div>
            <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Verified Status</p>
            <p class="mt-2 text-3xl font-bold font-mono tracking-tight text-white">
                <span class="text-profit">{{ $accounts->filter(fn($a) => $a->status->isHealthy())->count() }}</span>
                <span class="text-sm text-slate-500 font-normal">/ {{ $accounts->count() }}</span>
            </p>
        </div>
    </div>
    @endif

    {{-- ── Account Cards ───────────────────────────────────────────────────────── --}}
    @if($accounts->isEmpty())
        {{-- Empty State --}}
        <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-gray-600/50 bg-gray-800/40 py-24 px-6 text-center backdrop-blur-md shadow-lg shadow-black/10">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-900/50 border border-gray-700/50 shadow-inner mb-6">
                <svg class="h-8 w-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75" />
                </svg>
            </div>
            <h3 class="text-lg font-bold text-white">No trading accounts yet</h3>
            <p class="mt-2 max-w-sm text-sm text-slate-400 font-medium leading-relaxed">
                Connect your first broker account. The Smart Trading Engine will securely connect and execute trades automatically.
            </p>
            <a href="{{ route('trading-accounts.create') }}"
               class="mt-8 inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-3
                      text-sm font-bold text-white shadow-lg shadow-brand-500/20
                      hover:bg-brand-400 hover:-translate-y-0.5 transition-all duration-200">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Your First Account
            </a>
        </div>

    @else

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach($accounts as $account)
            <div class="group relative flex flex-col rounded-2xl border
                        {{ $account->is_active
                            ? 'border-brand-500/50 bg-gray-800/60 shadow-[0_0_20px_rgba(14,165,233,0.1)]'
                            : 'border-gray-700/60 bg-gray-800/40 shadow-lg shadow-black/20' }}
                        backdrop-blur-md transition-all duration-300 overflow-hidden hover:border-gray-600">

                {{-- Active indicator stripe --}}
                @if($account->is_active)
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-brand-500 via-brand-400 to-brand-500 opacity-80"></div>
                @endif

                {{-- Card Header --}}
                <div class="p-6 pb-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            {{-- Broker Icon --}}
                            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl shadow-inner
                                        {{ $account->isSimulated()
                                            ? 'bg-amber-500/20 border border-amber-500/30'
                                            : 'bg-brand-500/20 border border-brand-500/30' }}">
                                @if($account->isSimulated())
                                    <svg class="h-6 w-6 text-amber-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3" />
                                    </svg>
                                @else
                                    <svg class="h-6 w-6 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0136h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 000-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75" />
                                    </svg>
                                @endif
                            </div>

                            {{-- Name & Broker --}}
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-base font-bold text-white tracking-tight truncate">
                                        {{ $account->name }}
                                    </h3>
                                    @if($account->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-md bg-brand-500/20 px-2 py-0.5 text-[10px] font-bold text-brand-400 ring-1 ring-inset ring-brand-500/30 uppercase tracking-widest">
                                            <span class="relative flex h-1.5 w-1.5">
                                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75"></span>
                                              <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-brand-500"></span>
                                            </span>
                                            Active Target
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs font-medium text-slate-400">{{ $account->broker_display_name }}</p>
                            </div>
                        </div>

                        {{-- Status Badge --}}
                        <span class="inline-flex flex-shrink-0 items-center rounded-md px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-widest ring-1 ring-inset shadow-inner {{ $account->status->badgeClass() }}">
                            {{ $account->status->label() }}
                        </span>
                    </div>

                    {{-- Account Type & Tags --}}
                    <div class="mt-5 flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest ring-1 ring-inset {{ $account->account_type->badgeClass() }}">
                            {{ $account->account_type->label() }}
                        </span>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400 bg-gray-900/50 px-2.5 py-1 rounded-md ring-1 ring-gray-700/50 shadow-inner">
                            {{ $account->currency }}
                        </span>
                        @if(!$account->hasCredentials() && !$account->isSimulated())
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-widest text-amber-400 bg-amber-400/10 px-2.5 py-1 rounded-md ring-1 ring-amber-400/20 shadow-inner">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                </svg>
                                Missing Credentials
                            </span>
                        @endif
                    </div>

                    @if($account->last_error)
                        <div class="mt-5 rounded-xl bg-red-500/10 border border-red-500/20 px-4 py-3 shadow-inner">
                            <p class="text-xs font-medium text-red-400 leading-relaxed line-clamp-2">
                                <span class="font-bold text-red-300 uppercase tracking-wider text-[10px] block mb-0.5">Engine Error:</span>
                                {{ $account->last_error }}
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Divider --}}
                <div class="mx-6 border-t border-gray-700/50"></div>

                {{-- Balance Row (Alpine Data Binding for Polling) --}}
                <div class="grid grid-cols-2 gap-0 px-6 py-4 bg-gray-900/20">
                    <div class="pr-5 border-r border-gray-700/50">
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Live Balance</p>
                        <p class="mt-1 text-2xl font-bold font-mono text-white tracking-tight">
                            <span class="text-sm font-normal text-slate-500 mr-0.5">{{ $account->currency }}</span>
                            <span class="{{ $account->balance > 0 ? 'text-profit' : 'text-slate-300' }}" x-text="formatCurrency(balances[{{ $account->id }}] || {{ $account->balance }})">
                                {{ number_format($account->balance, 2) }}
                            </span>
                        </p>
                    </div>
                    <div class="pl-5 flex flex-col justify-center">
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Engine Sync</p>
                        <p class="mt-1 text-sm font-medium text-slate-300">
                            {{ $account->last_synced_at ? $account->last_synced_at->diffForHumans() : 'Pending' }}
                        </p>
                    </div>
                </div>

                {{-- Divider --}}
                <div class="mx-6 border-t border-gray-700/50"></div>

                {{-- Actions Footer --}}
                <div class="flex items-center justify-between gap-3 px-6 py-4 bg-gray-900/40">
                    {{-- Set Active --}}
                    @if(!$account->is_active)
                        <form action="{{ route('trading-accounts.set-active', $account->id) }}"
                              method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs
                                           font-bold uppercase tracking-wider text-slate-300 ring-1 ring-gray-600/50
                                           bg-gray-800 hover:bg-brand-500 hover:text-white hover:ring-brand-400
                                           transition-all duration-200 shadow-md">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 010 1.972l-11.54 6.347a1.125 1.125 0 01-1.667-.986V5.653z" />
                                </svg>
                                Set Active
                            </button>
                        </form>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-widest text-brand-400 bg-brand-500/10 px-3 py-2 rounded-lg ring-1 ring-brand-500/20">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Primary Ready
                        </span>
                    @endif

                    {{-- Sync / Edit / Delete --}}
                    <div class="flex items-center gap-2.5">

                        {{-- Sync Button --}}
                        <form action="{{ route('trading-accounts.sync', $account->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" title="Force Sync Balance"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs
                                           font-bold text-profit ring-1 ring-profit/30 shadow-md
                                           bg-profit/10 hover:bg-profit hover:text-white
                                           transition-all duration-200">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                Sync
                            </button>
                        </form>

                        {{-- Verify Button --}}
                        @if(!$account->isSimulated())
                            <form action="{{ route('trading-accounts.verify', $account->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" title="Launch Verification / Refresh Cookies"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs
                                               font-bold text-amber-400 ring-1 ring-amber-500/30 shadow-md
                                               bg-amber-500/10 hover:bg-amber-500 hover:text-white
                                               transition-all duration-200">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                                    </svg>
                                    Verify
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('trading-accounts.edit', $account->id) }}"
                           class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs
                                  font-bold text-brand-300 ring-1 ring-brand-500/40 shadow-md
                                  bg-brand-600/10 hover:bg-brand-500 hover:text-white transition-all duration-200">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.50 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                            </svg>
                            Edit
                        </a>

                        @if(!$account->is_active)
                        <button
                            type="button"
                            @click="$dispatch('confirm-delete', {
                                id: {{ $account->id }},
                                name: '{{ addslashes($account->name) }}'
                            })"
                            class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs
                                   font-bold text-red-400 ring-1 ring-red-500/30 shadow-md
                                   bg-red-500/10 hover:bg-red-500 hover:text-white transition-all duration-200">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                            Delete
                        </button>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- ── Delete Confirmation Modal ─────────────────────────────────────── --}}
        <div
            x-data="deleteModal()"
            x-show="open"
            x-cloak
            @confirm-delete.window="show($event.detail)"
            class="fixed inset-0 z-50 flex items-center justify-center"
        >
            {{-- Backdrop --}}
            <div class="absolute inset-0 bg-gray-950/80 backdrop-blur-sm transition-opacity"
                 x-show="open"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="open = false"></div>

            {{-- Modal --}}
            <div class="relative z-10 w-full max-w-md mx-4 rounded-3xl border border-gray-700/60
                        bg-gray-800 shadow-2xl shadow-black/50 overflow-hidden"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">

                <div class="p-6">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center
                                    rounded-full bg-red-500/10 border border-red-500/20">
                            <svg class="h-6 w-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div class="pt-1">
                            <h3 class="text-lg font-bold text-white tracking-tight">Delete Trading Account</h3>
                            <p class="mt-2 text-sm text-slate-400 font-medium leading-relaxed">
                                Are you sure you want to delete
                                <span class="font-bold text-white" x-text="`'${accountName}'`"></span>?
                                This action immediately stops the Smart Trading Engine on this account and cannot be undone.
                            </p>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end gap-3">
                        <button @click="open = false"
                                type="button"
                                class="rounded-xl px-5 py-2.5 text-sm font-bold text-slate-300
                                       ring-1 ring-gray-600/50 bg-gray-700/40 hover:bg-gray-700
                                       transition-colors duration-200">
                            Cancel
                        </button>

                        <form :action="`/trading-accounts/${accountId}`" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="rounded-xl px-5 py-2.5 text-sm font-bold text-white
                                           bg-red-500 shadow-lg shadow-red-500/20 hover:bg-red-400
                                           transition-colors duration-200">
                                Delete Account
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    @endif

</div>

@push('scripts')
<script>
    function tradingAccounts() {
        return {
            balances: {},

            init() {
                // Initialize balances locally to prevent flash of empty data
                @foreach($accounts as $account)
                    this.balances[{{ $account->id }}] = {{ (float) $account->balance }};
                @endforeach

                // Sub-second polling (1000ms) for real-time Engine sync
                setInterval(() => {
                    fetch('{{ route("trading-accounts.status") }}', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        data.forEach(account => {
                            this.balances[account.id] = account.balance;
                        });
                    })
                    .catch(err => console.debug('Engine sync standby:', err));
                }, 1000);
            },

            formatCurrency(value) {
                return new Intl.NumberFormat('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(value);
            }
        };
    }

    function deleteModal() {
        return {
            open:        false,
            accountId:   null,
            accountName: '',

            show({ id, name }) {
                this.accountId   = id;
                this.accountName = name;
                this.open        = true;
            }
        };
    }
</script>
@endpush
@endsection
