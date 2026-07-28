{{--
    Strategy Engine — Index View
    Brand-Aligned Dark Mode UI | Glassmorphism | AlpineJS
    Upgraded: Locked strictly to Lorenzo VIP & Manual for V1.
--}}

@extends('layouts.app')

@section('title', 'Strategy Engine')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-10" x-data="strategyIndex()">

    {{-- ── Page Header ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-3">
                {{-- Added Icon Here --}}
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-brand-500/10 border border-brand-500/20 shadow-[0_0_15px_rgba(14,165,233,0.2)]">
                    <svg class="h-5 w-5 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z" />
                    </svg>
                </div>
                Live Market Signals
            </h1>
            <p class="mt-2 text-sm text-slate-400 max-w-2xl leading-relaxed">
                Connect bank-grade execution to premium market intelligence. Your selected strategy will be automatically monitored and executed by the Smart Trading Engine.
            </p>
        </div>

        <div class="flex items-center gap-3 flex-shrink-0">
            <span class="inline-flex items-center gap-x-1.5 rounded-full bg-gray-800/80 px-3 py-1.5 text-xs font-medium text-slate-300 ring-1 ring-inset ring-gray-600/50 backdrop-blur-md shadow-sm">
                <svg class="h-1.5 w-1.5 fill-profit" viewBox="0 0 6 6">
                    <circle cx="3" cy="3" r="3"/>
                </svg>
                System Active
            </span>
        </div>
    </div>

    {{-- ── Signal Pipeline Visualization ────────────────────────────────────── --}}
    <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 p-6 backdrop-blur-md shadow-lg shadow-black/20">
        <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-6 flex items-center gap-2">
            <svg class="h-4 w-4 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
            </svg>
            Execution Architecture
        </h2>
        <div class="flex items-center gap-0 overflow-x-auto pb-2">

            {{-- Step 1: Source --}}
            <div class="flex flex-col items-center flex-shrink-0 w-28 group cursor-default">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-500/10 border border-blue-500/30 group-hover:bg-blue-500/20 transition-colors">
                    <svg class="h-6 w-6 text-blue-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                    </svg>
                </div>
                <p class="mt-2 text-xs font-bold text-white text-center">Live Signals</p>
                <p class="text-[10px] uppercase tracking-wider text-slate-500 text-center mt-0.5">Telegram Node</p>
            </div>

            {{-- Arrow --}}
            <div class="flex-1 min-w-8 flex items-center justify-center">
                <div class="h-px w-full bg-gradient-to-r from-blue-500/40 to-brand-500/40 relative">
                    <svg class="absolute right-0 top-1/2 -translate-y-1/2 h-3 w-3 text-brand-400" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z"/>
                    </svg>
                </div>
            </div>

            {{-- Step 2: Strategy --}}
            <div class="flex flex-col items-center flex-shrink-0 w-28 group cursor-default">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-500/10 border border-brand-500/30 group-hover:bg-brand-500/20 transition-colors">
                    <svg class="h-6 w-6 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                </div>
                <p class="mt-2 text-xs font-bold text-white text-center">AI Engine</p>
                <p class="text-[10px] uppercase tracking-wider text-slate-500 text-center mt-0.5">Parse & Filter</p>
            </div>

            {{-- Arrow --}}
            <div class="flex-1 min-w-8 flex items-center justify-center">
                <div class="h-px w-full bg-gradient-to-r from-brand-500/40 to-purple-500/40 relative">
                    <svg class="absolute right-0 top-1/2 -translate-y-1/2 h-3 w-3 text-purple-400" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z"/>
                    </svg>
                </div>
            </div>

            {{-- Step 3: Vault --}}
            <div class="flex flex-col items-center flex-shrink-0 w-28 group cursor-default">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-purple-500/10 border border-purple-500/30 group-hover:bg-purple-500/20 transition-colors">
                    <svg class="h-6 w-6 text-purple-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                </div>
                <p class="mt-2 text-xs font-bold text-white text-center">Security Vault</p>
                <p class="text-[10px] uppercase tracking-wider text-slate-500 text-center mt-0.5">AES-256 Auth</p>
            </div>

            {{-- Arrow --}}
            <div class="flex-1 min-w-8 flex items-center justify-center">
                <div class="h-px w-full bg-gradient-to-r from-purple-500/40 to-amber-500/40 relative">
                    <svg class="absolute right-0 top-1/2 -translate-y-1/2 h-3 w-3 text-amber-400" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z"/>
                    </svg>
                </div>
            </div>

            {{-- Step 4: Engine --}}
            <div class="flex flex-col items-center flex-shrink-0 w-28 group cursor-default">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-500/10 border border-amber-500/30 group-hover:bg-amber-500/20 transition-colors">
                    <svg class="h-6 w-6 text-amber-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                </div>
                <p class="mt-2 text-xs font-bold text-white text-center">Smart Engine</p>
                <p class="text-[10px] uppercase tracking-wider text-slate-500 text-center mt-0.5">Instant Dispatch</p>
            </div>

            {{-- Arrow --}}
            <div class="flex-1 min-w-8 flex items-center justify-center">
                <div class="h-px w-full bg-gradient-to-r from-amber-500/40 to-profit/40 relative">
                    <svg class="absolute right-0 top-1/2 -translate-y-1/2 h-3 w-3 text-profit" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z"/>
                    </svg>
                </div>
            </div>

            {{-- Step 5: Broker --}}
            <div class="flex flex-col items-center flex-shrink-0 w-28 group cursor-default">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-profit/10 border border-profit/30 group-hover:bg-profit/20 transition-colors">
                    <svg class="h-6 w-6 text-profit" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75" />
                    </svg>
                </div>
                <p class="mt-2 text-xs font-bold text-white text-center">Broker</p>
                <p class="text-[10px] uppercase tracking-wider text-slate-500 text-center mt-0.5">Trade Executed</p>
            </div>
        </div>
    </div>

    {{-- ── Live Strategies & Manual Execution ─────────────────────────────── --}}
    @if($liveStrategies->isNotEmpty())
    <section>
        <div class="mb-5 flex items-center gap-3">
            <h2 class="text-lg font-semibold text-white">Available Integrations</h2>
            <div class="h-px flex-1 bg-gray-700/50"></div>
            <span class="text-xs text-slate-500 font-medium">Real-time signals & automated execution</span>
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($liveStrategies as $strategy)
                {{-- Show Lorenzo VIP and Manual. Hide Simulator. --}}
                @if(in_array($strategy['identifier'] ?? '', ['lorenzo_vip', 'manual']))
                    @include('strategies._strategy-card', ['strategy' => $strategy])
                @endif
            @endforeach
        </div>
    </section>
    @endif
</div>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('strategyIndex', () => ({
            init() {}
        }));
    });
</script>
@endpush
@endsection
