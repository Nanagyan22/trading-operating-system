@extends('layouts.app')
@section('title', 'Trading Accounts')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8" x-data="tradingAccounts()">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2"><span class="text-brand-400">🏦</span> Broker Connections</h1>
            <p class="mt-1 text-sm text-slate-400 font-medium">Manage your live and simulated trading environments securely.</p>
        </div>
        <a href="{{ route('trading-accounts.create') }}" class="inline-flex flex-shrink-0 items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-400 transition-all duration-200">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg> Add Account
        </a>
    </div>

    @if(session('success'))
        <div class="flex items-start gap-3 rounded-2xl border border-profit/30 bg-profit/10 px-5 py-4 backdrop-blur-md">
            <p class="text-sm font-bold tracking-wide text-profit">{{ session('success') }}</p>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-start gap-3 rounded-2xl border border-red-500/30 bg-red-500/10 px-5 py-4 backdrop-blur-md">
            <p class="text-sm font-bold tracking-wide text-red-400">{{ session('error') }}</p>
        </div>
    @endif

    @if($accounts->isEmpty())
        <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-gray-600/50 bg-gray-800/40 py-24 px-6 text-center backdrop-blur-md">
            <h3 class="text-lg font-bold text-white">No trading accounts yet</h3>
            <p class="mt-2 text-sm text-slate-400 font-medium">Connect your first broker account.</p>
            <a href="{{ route('trading-accounts.create') }}" class="mt-8 inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-400 transition-all duration-200">Add Your First Account</a>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach($accounts as $account)
            <div class="group relative flex flex-col rounded-2xl border {{ $account->is_active ? 'border-brand-500/50 bg-gray-800/60' : 'border-gray-700/60 bg-gray-800/40' }} backdrop-blur-md transition-all duration-300 overflow-hidden hover:border-gray-600">

                @if($account->is_active)
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-brand-500 via-brand-400 to-brand-500 opacity-80"></div>
                @endif

                <div class="p-6 pb-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl shadow-inner {{ $account->isSimulated() ? 'bg-amber-500/20 border border-amber-500/30' : 'bg-brand-500/20 border border-brand-500/30' }}">
                                <span class="text-lg">🏦</span>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-base font-bold text-white tracking-tight truncate">{{ $account->name }}</h3>
                                    @if($account->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-md bg-brand-500/20 px-2 py-0.5 text-[10px] font-bold text-brand-400 ring-1 ring-brand-500/30 uppercase tracking-widest">Active Target</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs font-medium text-slate-400">{{ $account->broker_display_name }}</p>
                            </div>
                        </div>

                        {{-- Dynamic Engine Status Badge --}}
                        <span x-text="state[{{ $account->id }}]?.status_label || '{{ $account->status->label() }}'"
                              :class="(state[{{ $account->id }}]?.status_class || '{{ $account->status->badgeClass() }}') + ' inline-flex flex-shrink-0 items-center rounded-md px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-widest ring-1 ring-inset shadow-inner'">
                        </span>
                    </div>

                    <div class="mt-5 flex items-center gap-3 flex-wrap">

                        {{-- 🟢 LIVE / DEMO INTERACTIVE TOGGLE 🟢 --}}
                        @if(!$account->isSimulated())
                            <form action="{{ route('trading-accounts.toggle-mode', $account->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded-lg p-0.5 bg-gray-900 border border-gray-700/60 shadow-inner hover:ring-1 hover:ring-brand-500/50 transition-all group">
                                    <span class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider rounded-md transition-colors {{ $account->account_type->value === 'demo' ? 'bg-amber-500/20 text-amber-400 ring-1 ring-amber-500/30 shadow-md' : 'text-slate-500 group-hover:text-slate-400' }}">
                                        Demo
                                    </span>
                                    <span class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider rounded-md transition-colors {{ $account->account_type->value === 'live' ? 'bg-red-500/20 text-red-400 ring-1 ring-red-500/30 shadow-md' : 'text-slate-500 group-hover:text-slate-400' }}">
                                        Live
                                    </span>
                                </button>
                            </form>
                        @else
                            <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest ring-1 ring-inset border border-brand-500/30 bg-brand-500/10 text-brand-400">Simulator</span>
                        @endif

                        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400 bg-gray-900/50 px-2.5 py-1 rounded-md ring-1 ring-gray-700/50 shadow-inner">
                            {{ $account->currency }}
                        </span>

                        {{-- Dynamic Setup Required Badge --}}
                        <span x-show="state[{{ $account->id }}]?.needs_setup" x-cloak class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-widest text-amber-400 bg-amber-400/10 px-2.5 py-1 rounded-md ring-1 ring-amber-400/20 shadow-inner">
                            Session Setup Required
                        </span>
                    </div>
                </div>

                <div class="mx-6 border-t border-gray-700/50"></div>

                {{-- Live Balance & Engine Sync Data bindings --}}
                <div class="grid grid-cols-2 gap-0 px-6 py-4 bg-gray-900/20">
                    <div class="pr-5 border-r border-gray-700/50">
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Live Balance</p>
                        <p class="mt-1 text-2xl font-bold font-mono text-white tracking-tight">
                            <span class="text-sm font-normal text-slate-500 mr-0.5">{{ $account->currency }}</span>
                            <span :class="(state[{{ $account->id }}]?.balance > 0 ? 'text-profit' : 'text-slate-300')"
                                  x-text="formatCurrency(state[{{ $account->id }}]?.balance || 0)">
                            </span>
                        </p>
                    </div>
                    <div class="pl-5 flex flex-col justify-center">
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Engine Sync</p>
                        <p class="mt-1 text-sm font-medium text-slate-300"
                           x-text="state[{{ $account->id }}]?.last_synced || 'Pending'">
                        </p>
                    </div>
                </div>

                <div class="mx-6 border-t border-gray-700/50"></div>

                {{-- Actions Footer --}}
                <div class="flex items-center justify-between gap-3 px-6 py-4 bg-gray-900/40">
                    @if(!$account->is_active)
                        <form action="{{ route('trading-accounts.set-active', $account->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-bold uppercase tracking-wider text-slate-300 ring-1 ring-gray-600/50 bg-gray-800 hover:bg-brand-500 hover:text-white hover:ring-brand-400 transition-all duration-200 shadow-md">
                                Set Active
                            </button>
                        </form>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-widest text-brand-400 bg-brand-500/10 px-3 py-2 rounded-lg ring-1 ring-brand-500/20">
                            Primary Ready
                        </span>
                    @endif

                    <div class="flex items-center gap-2.5">
                        <form action="{{ route('trading-accounts.sync', $account->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" title="Force Sync Balance" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-bold text-profit ring-1 ring-profit/30 shadow-md bg-profit/10 hover:bg-profit hover:text-white transition-all duration-200">
                                Sync
                            </button>
                        </form>

                        @if(!$account->isSimulated())
                            <form action="{{ route('trading-accounts.verify', $account->id) }}" method="POST" class="inline" x-show="state[{{ $account->id }}]?.needs_setup" x-cloak>
                                @csrf
                                <button type="submit" title="Open Secure Browser to Log In" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-bold text-amber-400 ring-1 ring-amber-500/30 shadow-md bg-amber-500/10 hover:bg-amber-500 hover:text-white transition-all duration-200">
                                    Connect Broker
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('trading-accounts.edit', $account->id) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-bold text-brand-300 ring-1 ring-brand-500/40 shadow-md bg-brand-600/10 hover:bg-brand-500 hover:text-white transition-all duration-200">
                            Edit
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>

@push('scripts')
<script>
    function tradingAccounts() {
        return {
            state: {},
            init() {
                @foreach($accounts as $account)
                    this.state[{{ $account->id }}] = {
                        balance: {{ (float) $account->balance }},
                        last_synced: '{{ $account->last_synced_at ? $account->last_synced_at->diffForHumans() : "Pending" }}',
                        needs_setup: {{ (!$account->hasCredentials() && !$account->isSimulated()) ? 'true' : 'false' }},
                        status_label: '{{ $account->status->label() }}',
                        status_class: '{{ $account->status->badgeClass() }}'
                    };
                @endforeach

                setInterval(() => {
                    fetch('{{ route("trading-accounts.status") }}', {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    })
                    .then(res => res.json())
                    .then(data => {
                        data.forEach(account => {
                            if (this.state[account.id]) {
                                this.state[account.id].balance = account.balance;
                                this.state[account.id].last_synced = account.last_synced;
                                this.state[account.id].needs_setup = account.needs_setup;
                                this.state[account.id].status_label = account.status_label;
                                this.state[account.id].status_class = account.status_class;
                            }
                        });
                    }).catch(() => {});
                }, 1000);
            },
            formatCurrency(value) {
                return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
            }
        };
    }
</script>
@endpush
@endsection
