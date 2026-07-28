{{--
    Live Market Signals & Manual Dispatch
    Custom Brand Tailwind UI | AlpineJS Real-Time Integration
--}}

@extends('layouts.app')

@section('title', 'Live Market Signals')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8"
     x-data="signalFeed()">

    {{-- ── Page Header ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2">
                <span class="text-brand-400">📡</span> Live Market Signals
            </h1>
            <p class="mt-1 text-sm text-slate-400 font-medium">
                Live and manual trading signals. Pending signals are queued for instantaneous automated execution by the Smart Trading Engine.
            </p>
        </div>

        {{-- Dispatch Console Button --}}
        <button @click="showManualModal = true"
                class="inline-flex flex-shrink-0 items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5
                       text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-400
                       focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2
                       focus-visible:outline-brand-500 hover:-translate-y-0.5 transition-all duration-200">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Dispatch Trades
        </button>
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

    {{-- Validation error summary (multi-trade errors) --}}
    @if($errors->any())
        <div class="flex items-start gap-3 rounded-2xl border border-red-500/30 bg-red-500/10 px-5 py-4 backdrop-blur-md shadow-lg shadow-red-500/5">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <div class="text-sm text-red-300 space-y-1">
                @foreach($errors->all() as $error)
                    <p class="font-medium">{{ $error }}</p>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ── Filters Bar ─────────────────────────────────────────────────────── --}}
    <form method="GET" action="{{ route('signals.index') }}" class="flex flex-wrap items-center gap-3" x-data>
        <select name="status" @change="$el.form.submit()"
                class="rounded-xl border border-gray-600/60 bg-gray-900/50 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors duration-200">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\SignalStatus::cases() as $statusCase)
                <option value="{{ $statusCase->value }}" {{ ($filters['status'] ?? '') === $statusCase->value ? 'selected' : '' }}>
                    {{ $statusCase->label() }}
                </option>
            @endforeach
        </select>

        <select name="asset" @change="$el.form.submit()"
                class="rounded-xl border border-gray-600/60 bg-gray-900/50 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors duration-200">
            <option value="">All Assets</option>
            @foreach($assets as $asset)
                <option value="{{ $asset }}" {{ ($filters['asset'] ?? '') === $asset ? 'selected' : '' }}>
                    {{ $asset }}
                </option>
            @endforeach
        </select>

        <select name="direction" @change="$el.form.submit()"
                class="rounded-xl border border-gray-600/60 bg-gray-900/50 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors duration-200">
            <option value="">Both Directions</option>
            <option value="buy" {{ ($filters['direction'] ?? '') === 'buy' ? 'selected' : '' }}>Buy / Call</option>
            <option value="sell" {{ ($filters['direction'] ?? '') === 'sell' ? 'selected' : '' }}>Sell / Put</option>
        </select>

        <select name="strategy_identifier" @change="$el.form.submit()"
                class="rounded-xl border border-gray-600/60 bg-gray-900/50 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors duration-200">
            <option value="">All Strategies</option>
            @foreach($strategies as $strategy)
                <option value="{{ $strategy['identifier'] }}" {{ ($filters['strategy_identifier'] ?? '') === $strategy['identifier'] ? 'selected' : '' }}>
                    {{ $strategy['display_name'] }}
                </option>
            @endforeach
        </select>

        @if(array_filter($filters))
            <a href="{{ route('signals.index') }}"
               class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-300 ring-1 ring-gray-600/50 bg-gray-700/40 hover:bg-gray-600 hover:text-white transition-colors duration-200">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
                Clear
            </a>
        @endif

        <span class="ml-auto inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-widest text-slate-500">
            <span class="relative flex h-2 w-2">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-profit opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2 w-2 bg-profit"></span>
            </span>
            Live Feed (<800ms)
        </span>
    </form>

    {{-- ========================================================================= --}}
    {{-- LIVE REGION — everything inside is refreshed by the <800ms poller          --}}
    {{-- ========================================================================= --}}
    <div id="signal-feed-live" class="space-y-8">

        {{-- ── Status Stats Row ──────────────────────────────────────────── --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach(\App\Enums\SignalStatus::cases() as $statusCase)
                <div class="relative rounded-2xl border border-gray-700/60 bg-gray-800/40 p-4 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">
                    <div class="absolute inset-0 bg-gradient-to-br from-gray-700/10 to-transparent pointer-events-none"></div>
                    <div class="flex items-center justify-between gap-2 relative z-10">
                        <span class="text-[10px] text-slate-400 uppercase tracking-widest font-bold truncate">
                            {{ $statusCase->label() }}
                        </span>
                        <span class="relative flex h-2 w-2 flex-shrink-0">
                            <span class="relative inline-flex rounded-full h-2 w-2 {{ $statusCase->dotClass() }}"></span>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold font-mono text-white tracking-tight relative z-10">
                        {{ number_format($statusCounts[$statusCase->value] ?? 0) }}
                    </p>
                </div>
            @endforeach
        </div>

        {{-- ── Signal Feed Table ─────────────────────────────────────────── --}}
        @if($signals->isEmpty())
            <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-gray-600/50 bg-gray-800/40 py-24 px-6 text-center backdrop-blur-md shadow-lg shadow-black/10">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-900/50 border border-gray-700/50 shadow-inner mb-6">
                    <svg class="h-8 w-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-white">No signals yet</h3>
                <p class="mt-2 max-w-sm text-sm text-slate-400 font-medium leading-relaxed">
                    Activate a signal strategy to receive automated market intelligence, or dispatch your own trades using the console above.
                </p>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-gray-700/60 bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-700/50">
                        <thead>
                            <tr class="bg-gray-900/50">
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Signal</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Direction</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Duration</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Confidence</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Strategy</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Status</th>
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-widest text-slate-400">Received</th>
                                <th class="px-6 py-4 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/30">
                            @foreach($signals as $signal)
                                <tr class="group transition-colors duration-200 hover:bg-gray-700/30 {{ $signal->status->isActionable() ? 'bg-gray-800/50' : '' }}">
                                    {{-- Asset --}}
                                    <td class="px-6 py-5 align-top">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl shadow-inner
                                                        {{ $signal->isManual() ? 'bg-gray-700/60 border border-gray-600/50' : 'bg-brand-500/20 border border-brand-500/30' }}">
                                                @if($signal->isManual())
                                                    <svg class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                                    </svg>
                                                @else
                                                    <svg class="h-5 w-5 text-brand-400" viewBox="0 0 24 24" fill="currentColor">
                                                        <path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.447 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.12L7.14 14.125l-2.95-.924c-.64-.203-.657-.64.135-.954l11.57-4.461c.537-.194 1.006.131.999.435z"/>
                                                    </svg>
                                                @endif
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-white tracking-tight">{{ $signal->asset }}</p>
                                                <p class="text-[11px] font-medium text-slate-500 mt-0.5">
                                                    {{ $signal->isManual() ? 'Manual' : 'Live Signal' }}
                                                    @if($signal->entry_price) &middot; @ {{ number_format($signal->entry_price, 5) }} @endif
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Direction --}}
                                    <td class="px-6 py-5 align-top">
                                        @php
                                            $dirVal = $signal->direction instanceof \App\Enums\TradeDirection
                                                ? $signal->direction->value
                                                : strtolower($signal->direction ?? '');
                                        @endphp
                                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-bold uppercase tracking-widest ring-1 ring-inset shadow-inner
                                                     {{ ($dirVal === 'buy' || $dirVal === 'call') ? 'bg-profit/10 text-profit ring-profit/20' : 'bg-red-500/10 text-red-400 ring-red-500/20' }}">
                                            @if($dirVal === 'buy' || $dirVal === 'call')
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                                </svg>
                                            @else
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" />
                                                </svg>
                                            @endif
                                            {{ $signal->direction instanceof \BackedEnum ? $signal->direction->label() : strtoupper($dirVal) }}
                                        </span>
                                    </td>

                                    {{-- Duration --}}
                                    <td class="px-6 py-5 align-top">
                                        <span class="text-sm font-semibold text-slate-300">{{ $signal->duration_label }}</span>
                                    </td>

                                    {{-- Confidence --}}
                                    <td class="px-6 py-5 align-top">
                                        <div class="flex items-center gap-3">
                                            <div class="h-1.5 w-16 overflow-hidden rounded-full bg-gray-700 shadow-inner">
                                                <div class="h-full rounded-full transition-all duration-500 {{ $signal->confidence_score >= 0.8 ? 'bg-profit' : ($signal->confidence_score >= 0.6 ? 'bg-amber-400' : 'bg-red-500') }}"
                                                     style="width: {{ round($signal->confidence_score * 100) }}%">
                                                </div>
                                            </div>
                                            <span class="text-xs font-medium text-slate-400">{{ $signal->confidence_percent }}</span>
                                        </div>
                                    </td>

                                    {{-- Strategy --}}
                                    <td class="px-6 py-5 align-top">
                                        <span class="inline-flex items-center rounded-md bg-gray-900/50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 ring-1 ring-inset ring-gray-700/50 shadow-inner">
                                            {{ $signal->strategy_display_name }}
                                        </span>
                                    </td>

                                    {{-- Status --}}
                                    <td class="px-6 py-5 align-top">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest ring-1 ring-inset shadow-inner {{ $signal->status->badgeClass() }}">
                                            <span class="relative flex h-1.5 w-1.5">
                                                @if($signal->status === \App\Enums\SignalStatus::PENDING)
                                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $signal->status->dotClass() }} opacity-75"></span>
                                                @endif
                                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 {{ $signal->status->dotClass() }}"></span>
                                            </span>
                                            {{ $signal->status->label() }}
                                        </span>
                                    </td>

                                    {{-- Received At --}}
                                    <td class="px-6 py-5 align-top">
                                        <p class="text-[11px] font-semibold text-slate-400">{{ $signal->signal_issued_at->diffForHumans() }}</p>
                                        @if($signal->isExpired() && $signal->status->isActionable())
                                            <p class="text-[10px] font-bold uppercase tracking-widest text-amber-500 mt-1">Expired</p>
                                        @endif
                                    </td>

                                    {{-- Actions --}}
                                    <td class="px-6 py-5 align-top">
                                        <div class="flex items-center justify-end gap-2">
                                            @if($signal->status->isActionable() && !$signal->isExpired())
                                                <form action="{{ route('signals.queue', $signal->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" title="Queue for execution"
                                                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-profit ring-1 ring-profit/30 bg-profit/10 hover:bg-profit hover:text-white transition-all duration-200 shadow-md">
                                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 010 1.972l-11.54 6.347a1.125 1.125 0 01-1.667-.986V5.653z" />
                                                        </svg>
                                                        Execute
                                                    </button>
                                                </form>

                                                <form action="{{ route('signals.ignore', $signal->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" title="Dismiss signal"
                                                            class="inline-flex items-center rounded-lg p-1.5 text-slate-400 hover:text-white hover:bg-red-500 hover:ring-1 hover:ring-red-500/50 transition-all duration-200">
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-[11px] font-bold text-slate-600">—</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                {{-- 🔥 PHP MARKDOWN CLEANER FOR PARSED SIGNALS 🔥 --}}
                                @if($signal->rawSignal && $signal->rawSignal->raw_text)
                                    @php
                                        $rawText = $signal->rawSignal->raw_text;
                                        // 1. Remove Markdown Bold/Italic (* and _)
                                        $rawText = str_replace(['*', '_', '`'], '', $rawText);
                                        // 2. Remove URLs and Markdown Links
                                        $rawText = preg_replace('/\[.*?\]\(.*?\)/', '', $rawText);
                                        $rawText = preg_replace('/http[s]?:\/\/\S+/', '', $rawText);
                                        // 3. Chop off the promotional footer starting with 💥 or 💰
                                        $rawText = preg_replace('/(💥|💰).*/su', '', $rawText);
                                        // 4. Clean up multiple empty lines
                                        $cleanPreview = trim(preg_replace("/\n\s*\n/", "\n", $rawText));
                                    @endphp
                                    <tr class="bg-gray-900/40 border-0">
                                        <td colspan="8" class="px-6 py-4 pb-6 border-b border-gray-700/50">
                                            <div class="rounded-xl bg-gray-950/50 p-4 border border-gray-800/80 shadow-inner">
                                                <p class="text-[13px] text-slate-300 font-medium leading-relaxed whitespace-pre-line">{{ $cleanPreview }}</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if($signals->hasPages())
                    <div class="border-t border-gray-700/50 bg-gray-900/50 px-6 py-4">
                        {{ $signals->appends($filters)->links() }}
                    </div>
                @endif
            </div>
        @endif

        {{-- ── Recent Raw Signals Panel (UPDATED FOR FULL MULTI-LINE SUPPORT) ── --}}
        @if($recentRaw->isNotEmpty())
            <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 p-6 backdrop-blur-md shadow-lg shadow-black/20">
                <h3 class="mb-5 text-sm font-bold text-white flex items-center gap-2">
                    <svg class="h-4 w-4 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                    </svg>
                    Recent Market Node Messages
                    <span class="ml-auto text-[10px] font-bold uppercase tracking-widest text-slate-500">Last 5 received</span>
                </h3>
                <div class="space-y-3">
                    @foreach($recentRaw as $raw)
                        {{-- 🔥 PHP MARKDOWN CLEANER FOR RAW SIGNALS 🔥 --}}
                        @php
                            $rawText = $raw->raw_text ?? '';
                            $rawText = str_replace(['*', '_', '`'], '', $rawText);
                            $rawText = preg_replace('/\[.*?\]\(.*?\)/', '', $rawText);
                            $rawText = preg_replace('/http[s]?:\/\/\S+/', '', $rawText);
                            $rawText = preg_replace('/(💥|💰).*/su', '', $rawText);
                            $cleanRawPreview = trim(preg_replace("/\n\s*\n/", "\n", $rawText));
                        @endphp

                        <div class="flex items-start gap-4 rounded-xl border border-gray-700/40 bg-gray-900/40 p-4 shadow-inner hover:bg-gray-800/50 transition-colors">
                            {{-- Checkmark or X Icon --}}
                            <span class="inline-flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full shadow-md {{ $raw->was_parsed ? 'bg-profit/20 border border-profit/30' : 'bg-gray-700/50 border border-gray-600/50' }}">
                                @if($raw->was_parsed)
                                    <svg class="h-3.5 w-3.5 text-profit" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                @else
                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                {{-- CLEANED TEXT --}}
                                <p class="text-[13px] text-slate-300 font-medium leading-relaxed whitespace-pre-line">{{ $cleanRawPreview }}</p>
                                <p class="mt-3 text-[10px] uppercase font-bold tracking-widest text-slate-500">
                                    {{ $raw->received_at->diffForHumans() }}
                                    @if(!$raw->was_parsed && $raw->parse_failure_reason)
                                        &middot; <span class="text-red-400">{{ $raw->parse_failure_reason }}</span>
                                    @endif
                                </p>
                            </div>
                            <span class="flex-shrink-0 text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 rounded-md shadow-inner {{ $raw->was_parsed ? 'bg-profit/10 text-profit ring-1 ring-profit/20' : 'bg-gray-800 text-slate-400 ring-1 ring-gray-700/50' }}">
                                {{ $raw->was_parsed ? 'Ready to trade' : 'Skipped' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
    {{-- ========================================================================= --}}
    {{-- END LIVE REGION                                                           --}}
    {{-- ========================================================================= --}}

    {{-- ========================================================================= --}}
    {{-- MULTI-TRADE DISPATCH CONSOLE (MODAL)                                      --}}
    {{-- ========================================================================= --}}
    <div x-show="showManualModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-gray-950/80 backdrop-blur-sm transition-opacity" @click="showManualModal = false"></div>

        {{-- Modal Panel --}}
        <div class="relative z-10 w-full max-w-3xl mx-4 rounded-3xl border border-gray-700/60 bg-gray-800 shadow-2xl shadow-black/50 overflow-hidden"
             x-show="showManualModal"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             @click.stop>

            {{-- Modal Header --}}
            <div class="flex items-center justify-between border-b border-gray-700/50 bg-gray-900/40 px-6 py-5">
                <div class="flex items-center gap-4">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500/20 border border-brand-500/30 shadow-inner">
                        <svg class="h-5 w-5 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white tracking-tight">Multi-Trade Dispatch Console</h2>
                        <p class="text-xs font-medium text-slate-400 mt-0.5">Queue up to 10 trades — instant, scheduled, or auto-spaced.</p>
                    </div>
                </div>
                <button @click="showManualModal = false" class="rounded-xl p-2 text-slate-400 hover:text-white hover:bg-gray-700/50 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <form action="{{ route('signals.store') }}" method="POST" @submit="loading = true" class="p-6 space-y-6 max-h-[75vh] overflow-y-auto">
                @csrf

                {{-- ── TRADE QUEUE (Dynamic Rows) ── --}}
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-bold text-white tracking-tight">
                            Trade Queue
                            <span class="ml-2 text-xs font-semibold text-brand-400 bg-brand-500/10 px-2 py-0.5 rounded border border-brand-500/20" x-text="trades.length + ' / 10'"></span>
                        </label>
                        <button type="button" @click="addTrade()" x-show="trades.length < 10"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500/15 px-4 py-2 text-[11px] font-bold uppercase tracking-widest text-brand-300 ring-1 ring-brand-500/40 hover:bg-brand-500/25 transition-all duration-200">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Add Trade
                        </button>
                    </div>

                    <template x-for="(trade, index) in trades" :key="trade.uid">
                        <div class="rounded-2xl border border-gray-700/60 bg-gray-900/40 p-5 relative shadow-inner">
                            {{-- Row header --}}
                            <div class="flex items-center justify-between mb-4">
                                <span class="text-[10px] font-bold uppercase tracking-widest text-brand-400" x-text="'Trade #' + (index + 1)"></span>
                                <button type="button" @click="removeTrade(index)" x-show="trades.length > 1"
                                        class="rounded-lg p-1.5 text-slate-500 hover:text-red-400 hover:bg-red-500/10 transition-colors" title="Remove trade">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                    </svg>
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                {{-- Asset --}}
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Asset</label>
                                    <select :name="'trades[' + index + '][asset]'" x-model="trade.asset" required
                                            class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">
                                        <option value="">Select</option>
                                        <template x-for="a in assets" :key="a">
                                            <option :value="a" x-text="a"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Direction --}}
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Direction</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border py-2.5 text-xs font-bold uppercase tracking-wider transition-all duration-200"
                                               :class="trade.direction === 'buy' ? 'border-profit/50 bg-profit/10 text-profit shadow-[inset_0_0_10px_rgba(16,185,129,0.1)]' : 'border-gray-600/50 bg-gray-800/50 text-slate-400 hover:border-gray-500'">
                                            <input type="radio" :name="'trades[' + index + '][direction]'" value="buy" x-model="trade.direction" class="sr-only" required />
                                            ▲ Buy
                                        </label>
                                        <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border py-2.5 text-xs font-bold uppercase tracking-wider transition-all duration-200"
                                               :class="trade.direction === 'sell' ? 'border-red-500/50 bg-red-500/10 text-red-400 shadow-[inset_0_0_10px_rgba(239,68,68,0.1)]' : 'border-gray-600/50 bg-gray-800/50 text-slate-400 hover:border-gray-500'">
                                            <input type="radio" :name="'trades[' + index + '][direction]'" value="sell" x-model="trade.direction" class="sr-only" />
                                            ▼ Sell
                                        </label>
                                    </div>
                                </div>

                                {{-- Duration --}}
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Duration</label>
                                    <select :name="'trades[' + index + '][duration_seconds]'" x-model="trade.duration_seconds" required
                                            class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">
                                        <template x-for="(label, secs) in durations" :key="secs">
                                            <option :value="secs" x-text="label"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Scheduled Time --}}
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Execute At</label>
                                    <input type="datetime-local" :name="'trades[' + index + '][scheduled_at]'" x-model="trade.scheduled_at"
                                           class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">
                                    <p class="mt-1.5 text-[10px] font-medium text-slate-500">Blank = instant / interval</p>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- ── SHARED EXECUTION SETTINGS ── --}}
                <div class="rounded-2xl border border-gray-700/60 bg-gray-900/40 p-5 space-y-5 shadow-inner">
                    <h3 class="text-xs font-bold uppercase tracking-widest text-slate-300 flex items-center gap-2">
                        <svg class="h-4 w-4 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                        </svg>
                        Shared Execution Settings
                    </h3>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-5">
                        {{-- Auto-Interval --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Auto-Interval (Mins)</label>
                            <input type="number" name="interval_minutes" min="0" max="120" value="{{ old('interval_minutes', 0) }}"
                                   class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">
                            <p class="mt-1.5 text-[10px] font-medium text-slate-500">Spaces unscheduled trades apart</p>
                        </div>

                        {{-- Stake --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Stake / Trade ($)</label>
                            <input type="number" name="suggested_stake" step="0.01" min="1" placeholder="Uses strategy risk rules" value="{{ old('suggested_stake') }}"
                                   class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white placeholder-slate-600 focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">
                            <p class="mt-1.5 text-[10px] font-medium text-slate-500">Blank = your saved Risk Engine stake</p>
                        </div>

                        {{-- Entry Price --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Entry Price (Opt)</label>
                            <input type="number" name="entry_price" step="0.00001" min="0" placeholder="1.08500" value="{{ old('entry_price') }}"
                                   class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white placeholder-slate-600 focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">
                        </div>

                        {{-- Strategy --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Strategy Rules</label>
                            <select name="strategy_identifier"
                                    class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">
                                <option value="manual">Manual</option>
                                @foreach($strategies as $strategy)
                                    <option value="{{ $strategy['identifier'] }}" {{ old('strategy_identifier') === $strategy['identifier'] ? 'selected' : '' }}>
                                        {{ $strategy['display_name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-[10px] font-medium text-slate-500">Applies that strategy's Martingale rules</p>
                        </div>

                        {{-- Broker --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Target Broker</label>
                            <select name="broker_identifier"
                                    class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">
                                <option value="">Active Account</option>
                                @foreach($brokers as $broker)
                                    <option value="{{ $broker['identifier'] }}" {{ old('broker_identifier') === $broker['identifier'] ? 'selected' : '' }}>
                                        {{ $broker['display_name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Confidence --}}
                        <div x-data="{ score: {{ old('confidence_score', 0.65) }} }">
                            <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">
                                Confidence: <span class="text-brand-400 font-bold" x-text="Math.round(score * 100) + '%'"></span>
                            </label>
                            <input type="range" name="confidence_score" x-model="score" step="0.05" min="0" max="1"
                                   class="w-full h-2 mt-3 rounded-full appearance-none cursor-pointer bg-gray-700 accent-brand-500 shadow-inner" />
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-widest">Notes (Optional)</label>
                        <textarea name="notes" rows="2" maxlength="500" placeholder="Reason for this dispatch..."
                                  class="block w-full rounded-xl border border-gray-600/60 bg-gray-800/80 px-4 py-2.5 text-sm text-white placeholder-slate-600 resize-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors">{{ old('notes') }}</textarea>
                    </div>
                </div>

                {{-- Warning --}}
                <div class="rounded-xl border border-amber-500/20 bg-amber-500/10 px-5 py-4 shadow-inner">
                    <div class="flex items-start gap-3">
                        <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-amber-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                        <p class="text-xs font-medium text-amber-400/90 leading-relaxed">
                            Trades without a scheduled time execute immediately (or on the auto-interval). If Smart Recovery (Martingale) is enabled on the selected strategy, losing trades will automatically scale per your saved Risk Engine rules.
                        </p>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showManualModal = false"
                            class="rounded-xl px-5 py-2.5 text-sm font-bold text-slate-300 ring-1 ring-gray-600/50 bg-gray-700/40 hover:bg-gray-600 hover:text-white transition-colors duration-200 backdrop-blur-sm">
                        Cancel
                    </button>
                    <button type="submit" :disabled="loading"
                            class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-400 disabled:opacity-60 disabled:cursor-not-allowed transition-all duration-200 hover:-translate-y-0.5">
                        <svg x-show="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <svg x-show="!loading" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                        </svg>
                        <span x-text="loading ? 'Dispatching...' : 'Dispatch ' + trades.length + ' Trade(s)'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function signalFeed() {
        return {
            showManualModal: {{ $errors->any() ? 'true' : 'false' }},
            loading: false,

            // Data injected from Laravel
            assets: @json($assets),
            durations: @json($durations),

            // The dynamic trade queue
            trades: [],
            uidCounter: 0,

            init() {
                // Always start with one empty trade row
                this.addTrade();

                // ── Sub-Second Live Feed Polling (<800ms) ──
                setInterval(() => {
                    // Pause polling while the dispatch console is open (protects form focus)
                    if (this.showManualModal) return;

                    fetch(window.location.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(res => res.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const fresh = doc.getElementById('signal-feed-live');
                        const current = document.getElementById('signal-feed-live');

                        if (fresh && current && fresh.innerHTML !== current.innerHTML) {
                            current.innerHTML = fresh.innerHTML;
                        }
                    })
                    .catch(() => {});
                }, 800);
            },

            addTrade() {
                if (this.trades.length >= 10) return;
                this.trades.push({
                    uid: ++this.uidCounter,
                    asset: '',
                    direction: 'buy',
                    duration_seconds: '300',
                    scheduled_at: '',
                });
            },

            removeTrade(index) {
                if (this.trades.length <= 1) return;
                this.trades.splice(index, 1);
            },
        };
    }
</script>
@endpush
@endsection
