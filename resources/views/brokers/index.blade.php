{{--
    Broker Integrations — Index View
    Premium Dark Mode UI | AlpineJS interactions
--}}

@extends('layouts.app')
@section('page-title', 'Broker Integrations')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-12" x-data="brokerIndex()">

    {{-- ── Premium Security Notice Banner ──────────────────────────────────────── --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-900/50 via-purple-900/20 to-slate-900/50 border-l-4 border-l-indigo-500 border-t border-b border-r border-slate-800 shadow-2xl p-6 backdrop-blur-sm">
        <div class="absolute -right-10 -top-10 w-40 h-40 bg-indigo-500/10 blur-3xl rounded-full pointer-events-none"></div>
        <div class="flex items-start gap-5 relative z-10">
            <div class="flex-shrink-0 mt-1 bg-indigo-500/20 p-3 rounded-xl border border-indigo-500/30 shadow-inner">
                <svg class="h-6 w-6 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-white tracking-wide">Military-Grade Credential Security</h3>
                <p class="mt-1.5 text-sm text-indigo-200/80 leading-relaxed max-w-3xl">
                    Your API keys and login credentials are encrypted at rest using <span class="text-indigo-300 font-semibold">AES-256-CBC</span> before being stored in the database. They are never logged, exposed in stack traces, or transmitted in plaintext. 
                </p>
            </div>
        </div>
    </div>

    {{-- ── Live Broker Integrations Section ───────────────────────────── --}}
    @if($liveBrokers->isNotEmpty())
    <section>
        <div class="mb-6 flex items-center gap-4">
            <h2 class="text-2xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-white to-slate-400">Live Integrations</h2>
            <div class="h-px flex-1 bg-gradient-to-r from-slate-700/80 to-transparent"></div>
            <span class="px-3 py-1 text-xs font-semibold uppercase tracking-widest text-emerald-400 bg-emerald-400/10 border border-emerald-400/20 rounded-full shadow-sm shadow-emerald-900/20">Real Money</span>
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($liveBrokers as $broker)
                <x-broker-card :broker="$broker" />
            @endforeach
        </div>
    </section>
    @endif

    {{-- ── Simulator Section ────────────────────────────────────────────── --}}
    @if($simulators->isNotEmpty())
    <section>
        <div class="mb-6 flex items-center gap-4">
            <h2 class="text-2xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-white to-slate-400">Paper Trading</h2>
            <div class="h-px flex-1 bg-gradient-to-r from-slate-700/80 to-transparent"></div>
            <span class="px-3 py-1 text-xs font-semibold uppercase tracking-widest text-blue-400 bg-blue-400/10 border border-blue-400/20 rounded-full shadow-sm shadow-blue-900/20">Risk-Free</span>
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($simulators as $broker)
                <x-broker-card :broker="$broker" />
            @endforeach
        </div>
    </section>
    @endif

    {{-- ── How Broker Integration Works ─────────────────────────────────── --}}
    <section class="mt-8">
        <div class="mb-8 text-center">
            <h2 class="text-2xl font-extrabold text-white">How Integration Works</h2>
            <p class="text-sm text-slate-400 mt-2">Connect your accounts in three simple steps.</p>
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            {{-- Step 1 --}}
            <div class="group relative rounded-2xl bg-slate-900/50 border border-slate-800 p-6 hover:bg-slate-800 hover:border-indigo-500/50 transition-all duration-300 shadow-lg hover:shadow-indigo-500/10">
                <div class="absolute top-0 right-0 -mt-3 -mr-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/40 transform group-hover:scale-110 transition-transform duration-300">
                    <span class="text-xl font-extrabold text-white">1</span>
                </div>
                <h3 class="mt-2 text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">Select Broker</h3>
                <p class="mt-3 text-sm text-slate-400 leading-relaxed">
                    Choose from the available integrations above. Review capabilities, minimum deposits, and supported assets.
                </p>
            </div>

            {{-- Step 2 --}}
            <div class="group relative rounded-2xl bg-slate-900/50 border border-slate-800 p-6 hover:bg-slate-800 hover:border-indigo-500/50 transition-all duration-300 shadow-lg hover:shadow-indigo-500/10">
                <div class="absolute top-0 right-0 -mt-3 -mr-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/40 transform group-hover:scale-110 transition-transform duration-300">
                    <span class="text-xl font-extrabold text-white">2</span>
                </div>
                <h3 class="mt-2 text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">Configure Keys</h3>
                <p class="mt-3 text-sm text-slate-400 leading-relaxed">
                    Enter your API keys. They are instantly AES-256 encrypted. The platform will verify the connection status automatically.
                </p>
            </div>

            {{-- Step 3 --}}
            <div class="group relative rounded-2xl bg-slate-900/50 border border-slate-800 p-6 hover:bg-slate-800 hover:border-indigo-500/50 transition-all duration-300 shadow-lg hover:shadow-indigo-500/10">
                <div class="absolute top-0 right-0 -mt-3 -mr-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/40 transform group-hover:scale-110 transition-transform duration-300">
                    <span class="text-xl font-extrabold text-white">3</span>
                </div>
                <h3 class="mt-2 text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">Automate</h3>
                <p class="mt-3 text-sm text-slate-400 leading-relaxed">
                    Once linked, the Strategy Engine routes all trades seamlessly. Switching brokers requires zero changes to your strategies.
                </p>
            </div>
        </div>
    </section>

</div>

@push('scripts')
<script>
    function brokerIndex() { return { init() { /* Phase 6 Live Status Polling */ } }; }
</script>
@endpush
@endsection
