@extends('layouts.app')

@section('title', $strategy['display_name'] . ' — Strategy Detail')

@section('content')

{{-- Breadcrumb --}}
<div class="flex items-center gap-4 mb-6">
    <a href="{{ route('strategies.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-400 hover:text-white transition-colors duration-150">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        Live Integrations
    </a>
    <span class="text-slate-600">/</span>
    <h1 class="text-2xl font-bold text-white">{{ $strategy['display_name'] }}</h1>
    @if(isset($strategy['badge']) && $strategy['badge'])
        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $strategy['badge_class'] ?? 'text-indigo-400 ring-indigo-500/30' }}">
            {{ $strategy['badge'] }}
        </span>
    @endif
</div>

{{-- Success Flash Message --}}
@if(session('success'))
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3">
        <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-sm text-emerald-300">{{ session('success') }}</p>
    </div>
@endif

{{-- ── Overview ──────────────────────────────────────────────────────────── --}}
<div class="rounded-2xl border border-slate-700/60 bg-slate-800/50 p-6 space-y-6 mb-8 shadow-xl">
    <div>
        <h2 class="text-base font-semibold text-white">Overview</h2>
        <p class="mt-3 text-sm text-slate-400 leading-relaxed">{{ $strategy['description'] }}</p>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="rounded-xl bg-slate-900/50 border border-slate-700/30 p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wider">Author</p>
            <p class="mt-1.5 text-sm font-semibold text-white">{{ $strategy['author'] }}</p>
        </div>
        <div class="rounded-xl bg-slate-900/50 border border-slate-700/30 p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wider">Source Type</p>
            <p class="mt-1.5 text-sm font-semibold text-white capitalize">{{ $strategy['source_type'] }}</p>
        </div>
        <div class="rounded-xl bg-slate-900/50 border border-slate-700/30 p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wider">Est. Win Rate</p>
            @if(isset($dynamicStats) && $dynamicStats['accuracy'])
                <p class="mt-1.5 text-sm font-bold text-emerald-400">
                    {{ $dynamicStats['accuracy'] }}
                    <span class="text-[10px] text-slate-500 font-normal block mt-0.5">(Live from Node)</span>
                </p>
            @else
                <p class="mt-1.5 text-sm font-semibold text-emerald-400">{{ $strategy['win_rate_estimate'] ?? 'N/A' }}</p>
            @endif
        </div>
        <div class="rounded-xl bg-slate-900/50 border border-slate-700/30 p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wider">Frequency</p>
            <p class="mt-1.5 text-sm font-semibold text-white">{{ $strategy['signal_frequency'] ?? 'N/A' }}</p>
        </div>
    </div>
</div>

{{-- ── Strategy & Risk Configuration Form ───────────────────────────────── --}}
<div class="rounded-2xl border border-slate-700/60 bg-slate-800/50 p-6 shadow-xl mb-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-white">Base Configuration & Risk Engine</h2>
            <p class="text-sm text-slate-400">Securely link your broker account and set your trade parameters.</p>
        </div>
        @if($userStrategy?->is_active)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.8)]"></span>
                Smart Engine Active
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/10 px-3 py-1 text-xs font-medium text-amber-400 ring-1 ring-inset ring-amber-500/20">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                Configuration Required
            </span>
        @endif
    </div>

    <form action="{{ route('strategies.configure', $identifier) }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

            {{-- Broker Account Selection --}}
            <div class="space-y-4">
                <div>
                    <label for="trading_account_id" class="block text-sm font-medium text-slate-300 mb-2">
                        Execution Broker Account <span class="text-red-400">*</span>
                    </label>
                    <select name="trading_account_id" id="trading_account_id" required class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50 px-4 py-3 text-sm text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 appearance-none">
                        <option value="">-- Select Secure Trading Account --</option>
                        @foreach($tradingAccounts as $account)
                            <option value="{{ $account->id }}" {{ ($userStrategy?->trading_account_id == $account->id) ? 'selected' : '' }}>
                                {{ $account->name }} ({{ $account->broker_display_name }} - {{ ucfirst($account->account_type->value ?? $account->account_type) }})
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-2 text-[11px] text-slate-500 flex items-center gap-1">
                        <svg class="h-3 w-3 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        Bank-Grade Security Vault: Credentials are heavily encrypted.
                    </p>
                    @error('trading_account_id')
                        <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Telegram Setup (ONLY SHOW FOR TELEGRAM SOURCES) --}}
            @if(($strategy['source_type'] ?? '') === 'telegram')
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Signal Processing Node</label>
                        <div class="flex items-center gap-3 rounded-xl border border-blue-500/30 bg-blue-500/10 px-4 py-3">
                            <span class="relative flex h-3 w-3">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-blue-500"></span>
                            </span>
                            <span class="text-sm font-medium text-blue-300">Global Processing Node Linked</span>
                        </div>
                    </div>
                    <div>
                        <label for="channel_id" class="block text-sm font-medium text-slate-300 mb-2">Market Intelligence Target</label>
                        @if($identifier === 'lorenzo_vip')
                            <div class="block w-full rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-400 flex items-center gap-2 shadow-inner">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Automatically routed to Lorenzo VIP Signals
                            </div>
                            <input type="hidden" name="channel_id" value="-1003965484518">
                        @else
                            <input type="text" name="channel_id" id="channel_id" value="{{ old('channel_id', $telegramChannel?->channel_id) }}" required class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50 px-4 py-3 text-sm text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- ── Risk & Martingale Engine (Phase C) ── --}}
        @php
            $params = $userStrategy->parameters ?? [];
            $baseStake = old('parameters.base_stake', $params['base_stake'] ?? 10.00);
            $mgEnabled = old('parameters.martingale_enabled', $params['martingale_enabled'] ?? '0');
            $mgMultiplier = old('parameters.martingale_multiplier', $params['martingale_multiplier'] ?? 2.5);
            $mgSteps = old('parameters.martingale_steps', $params['martingale_steps'] ?? 2);
            $mgInterval = old('parameters.martingale_interval', $params['martingale_interval'] ?? 5);
        @endphp

        <div class="mt-8 border-t border-slate-700/50 pt-6" x-data="{ martingaleEnabled: {{ $mgEnabled === '1' || $mgEnabled === true || $mgEnabled === 1 ? 'true' : 'false' }} }">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-white">Risk Management</h3>
                    <p class="text-xs text-slate-400">Configure base stakes and loss-recovery mechanics.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Base Stake Amount ($)</label>
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                            <span class="text-slate-500 sm:text-sm">$</span>
                        </div>
                        <input type="number" step="0.01" min="0.1" name="parameters[base_stake]" value="{{ $baseStake }}" required class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50 py-3 pl-8 pr-4 text-sm text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Smart Recovery (Martingale)</label>
                    <select name="parameters[martingale_enabled]" x-model="martingaleEnabled" class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50 px-4 py-3 text-sm text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 appearance-none">
                        <option value="0" :selected="!martingaleEnabled">Disabled (Fixed Stake Only)</option>
                        <option value="1" :selected="martingaleEnabled">Enabled (Auto-Scale on Loss)</option>
                    </select>
                </div>
            </div>

            <div x-show="martingaleEnabled" x-collapse class="mt-6 rounded-xl border border-indigo-500/20 bg-indigo-500/5 p-5">
                <h4 class="mb-4 text-xs font-bold uppercase tracking-wider text-indigo-400 flex items-center gap-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                    </svg>
                    Recovery Parameters
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 mb-1.5 uppercase">Multiplier</label>
                        <input type="number" step="0.1" min="1.1" max="5.0" name="parameters[martingale_multiplier]" value="{{ $mgMultiplier }}" class="block w-full rounded-lg border border-slate-600/60 bg-slate-900/80 px-3 py-2 text-sm text-white focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 mb-1.5 uppercase">Max Steps</label>
                        <input type="number" step="1" min="1" max="10" name="parameters[martingale_steps]" value="{{ $mgSteps }}" class="block w-full rounded-lg border border-slate-600/60 bg-slate-900/80 px-3 py-2 text-sm text-white focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 mb-1.5 uppercase">Wait Interval (Mins)</label>
                        <input type="number" step="1" min="0" max="60" name="parameters[martingale_interval]" value="{{ $mgInterval }}" class="block w-full rounded-lg border border-slate-600/60 bg-slate-900/80 px-3 py-2 text-sm text-white focus:border-indigo-500">
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 flex justify-end pt-4 border-t border-slate-700/50">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 focus:ring-offset-slate-900 transition-colors duration-150">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Save & Activate Rules
            </button>
        </div>
    </form>
</div>

{{-- ── Sub-Second Live Channel Feed Wrapper (ONLY FOR TELEGRAM) ────────── --}}
@if(($strategy['source_type'] ?? '') === 'telegram' && $telegramChannel)
    <div x-data="livePoller()" x-init="init()" class="rounded-2xl border border-slate-700/60 bg-slate-800/50 shadow-xl relative overflow-hidden flex flex-col">

        {{-- Polling Indicator Bar --}}
        <div class="absolute top-0 left-0 w-full h-0.5 bg-slate-700 overflow-hidden z-10">
            <div x-show="isPolling" class="h-full bg-indigo-500 w-1/4 absolute animate-[slide_1s_ease-in-out_infinite]"></div>
        </div>

        {{-- Header Section --}}
        <div class="px-6 py-5 border-b border-slate-700/60 bg-slate-900/40 shrink-0">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-white flex items-center gap-2 tracking-wide">
                    <span class="text-indigo-400">📡</span> Live Market Node Stream
                </h2>
                <span class="text-[10px] font-bold text-indigo-400 tracking-widest uppercase flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full inline-block animate-pulse"></span>
                    Live Data (<800ms)
                </span>
            </div>
        </div>

        {{-- Scrollable Feed Content --}}
        <div id="signal-feed-content" class="overflow-y-auto custom-scrollbar bg-slate-800/20" style="max-height: 550px;">
            @if(isset($recentSignals) && $recentSignals->isEmpty())
                <div class="flex flex-col items-center justify-center py-24 text-center text-slate-500">
                    <div class="h-14 w-14 rounded-2xl bg-slate-800 border border-slate-700/50 flex items-center justify-center mb-4 shadow-inner">
                        <svg class="h-7 w-7 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0"/>
                        </svg>
                    </div>
                    <p class="text-sm font-medium tracking-wide">Node connected. Awaiting signals.</p>
                </div>
            @elseif(isset($recentSignals))
                <div class="space-y-0">
                    @foreach($recentSignals as $signal)
                        @php
                            // Command Center Markdown cleaner port
                            $rawText = $signal->raw_text ?? $signal->message ?? '';
                            $rawText = preg_replace('/\*\*/', '', $rawText);
                            $rawText = preg_replace('/\*/', '', $rawText);
                            $rawText = preg_replace('/__/', '', $rawText);
                            $rawText = preg_replace('/_/', '', $rawText);
                            $rawText = preg_replace('/\[.*?\]\(.*?\)/', '', $rawText);
                            $rawText = preg_replace('/💥\s*$/u', '', $rawText);
                            $rawText = preg_replace('/💰\s*$/u', '', $rawText);
                            $rawText = trim(preg_replace('/ {2,}/', ' ', $rawText));
                            $rawText = preg_replace("/(\r?\n){2,}/", "\n", $rawText);

                            // Badges logic
                            $dir = strtolower($signal->direction ?? '');
                            $isBuy = in_array($dir, ['buy', 'call']);
                            $isSell = in_array($dir, ['sell', 'put']);
                        @endphp

                        <div class="flex items-start gap-4 px-6 py-5 border-b border-slate-700/30 hover:bg-slate-700/20 transition-colors">

                            {{-- Direction Badge --}}
                            <div class="mt-1 shrink-0">
                                <span class="inline-flex items-center justify-center w-14 rounded-lg border text-xs font-bold py-1.5 uppercase tracking-wide shadow-inner {{ $isBuy ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : ($isSell ? 'bg-red-500/10 text-red-400 border-red-500/20' : 'bg-slate-700/40 text-slate-400 border-slate-600/30') }}">
                                    {{ $signal->direction ?? 'RAW' }}
                                </span>
                            </div>

                            {{-- Signal Details --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2 mb-2.5">
                                    <span class="font-mono font-bold text-base text-white tracking-tight truncate">{{ $signal->asset ?? 'UNKNOWN' }}</span>
                                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500 shrink-0">
                                        {{ \Carbon\Carbon::parse($signal->created_at)->diffForHumans() }}
                                    </span>
                                </div>

                                {{-- Cleaned Markdown Output --}}
                                <div class="bg-slate-900/80 rounded-xl border border-slate-700/50 p-4 shadow-inner">
                                    <p class="text-[13px] text-slate-300 font-medium leading-relaxed break-words whitespace-pre-line">{!! nl2br(e($rawText)) !!}</p>
                                </div>

                                {{-- Footer Metadata --}}
                                <div class="flex items-center justify-between mt-3 pt-3 border-t border-slate-700/30">
                                    <span class="text-[10px] text-indigo-400 font-bold tracking-widest uppercase flex items-center gap-1.5">
                                        <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/></svg>
                                        <span>{{ $signal->source ?? 'Telegram' }}</span>
                                    </span>
                                    <span class="text-[10px] rounded-md px-2 py-0.5 font-bold uppercase tracking-widest border shadow-inner {{ $signal->is_valid ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-slate-500/10 text-slate-400 border-slate-600/30' }}">
                                        {{ $signal->status ?? ($signal->is_valid ? 'Actionable' : 'Received') }}
                                    </span>
                                </div>

                                {{-- AI Confidence Bar (Optional if present) --}}
                                @if(isset($signal->confidence) && $signal->confidence !== null)
                                    <div class="mt-4 bg-slate-900/40 rounded-lg p-3 border border-slate-700/30">
                                        <div class="flex justify-between items-end mb-2">
                                            <span class="text-[10px] text-slate-500 font-bold uppercase tracking-widest">AI Confidence</span>
                                            <span class="text-xs text-indigo-400 font-mono font-bold">{{ $signal->confidence }}%</span>
                                        </div>
                                        <div class="w-full bg-slate-800 rounded-full h-1.5 border border-slate-700/50 overflow-hidden">
                                            <div class="h-full rounded-full bg-indigo-500 shadow-[0_0_10px_rgba(99,102,241,0.5)] transition-all duration-500"
                                                 style="width: {{ $signal->confidence }}%">
                                            </div>
                                        </div>
                                    </div>
                                @endif

                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif

@push('scripts')
<style>
    .custom-scrollbar::-webkit-scrollbar { width: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #334155; border-radius: 20px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background-color: #475569; }

    @keyframes slide {
        0% { left: -25%; }
        100% { left: 100%; }
    }
</style>
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('livePoller', () => ({
            isPolling: false,
            init() {
                this.isPolling = true;
                setInterval(() => {
                    fetch(window.location.href, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const newFeed = doc.getElementById('signal-feed-content');
                        const currentFeed = document.getElementById('signal-feed-content');

                        if (newFeed && currentFeed && newFeed.innerHTML !== currentFeed.innerHTML) {
                            // Only update innerHTML to prevent resetting the scroll bar drastically
                            currentFeed.innerHTML = newFeed.innerHTML;
                        }
                    })
                    .catch((err) => {
                        console.warn('Live feed polling error:', err);
                        this.isPolling = false;
                        setTimeout(() => { this.isPolling = true; }, 3000); // Retry logic
                    });
                }, 800);
            }
        }));
    });
</script>
@endpush

@endsection
