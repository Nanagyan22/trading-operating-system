{{--
    Broker Detail View
    Premium Dashboard Data Layout
--}}

@extends('layouts.app')
@section('page-title', 'Broker Management')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto space-y-8">

    {{-- Breadcrumb & Title --}}
    <div class="flex items-center justify-between mb-4">
        <div>
            <a href="{{ route('brokers.index') }}" class="text-sm font-medium text-indigo-400 hover:text-indigo-300 transition-colors flex items-center gap-2 mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                Back to Brokers
            </a>
            <h1 class="text-3xl font-extrabold text-white tracking-tight">{{ $broker['name'] ?? 'Broker Details' }}</h1>
        </div>
        <div class="px-4 py-1.5 rounded-full border {{ $broker['type'] === 'live' ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-400' : 'border-blue-500/30 bg-blue-500/10 text-blue-400' }} text-sm font-bold uppercase tracking-widest shadow-lg">
            {{ $broker['status_label'] }}
        </div>
    </div>

    {{-- Overview Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- Description Panel --}}
        <div class="lg:col-span-2 rounded-2xl border border-slate-700/60 bg-slate-900/60 p-8 backdrop-blur-md shadow-xl">
            <h2 class="text-lg font-bold text-white border-b border-slate-800 pb-3 mb-4">Platform Overview</h2>
            <p class="text-sm text-slate-300 leading-relaxed">
                {{ $broker['description'] }}
            </p>
            
            <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-800/50 border border-slate-700/50 p-5 shadow-inner">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest">Environment</p>
                    <p class="mt-2 text-lg font-bold text-white">{{ ucfirst($broker['type']) }}</p>
                </div>
                <div class="rounded-xl bg-slate-800/50 border border-slate-700/50 p-5 shadow-inner">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest">Min Deposit</p>
                    <p class="mt-2 text-lg font-bold text-white">{{ $broker['min_deposit'] ? '$' . number_format($broker['min_deposit'], 2) : 'N/A' }}</p>
                </div>
                <div class="rounded-xl bg-slate-800/50 border border-slate-700/50 p-5 shadow-inner">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest">Auth Type</p>
                    <p class="mt-2 text-sm font-bold {{ $broker['requires_credentials'] ? 'text-amber-400' : 'text-emerald-400' }}">
                        {{ $broker['requires_credentials'] ? 'API / Login Required' : 'Pre-configured' }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Capabilities Panel --}}
        <div class="rounded-2xl border border-slate-700/60 bg-slate-900/60 p-8 backdrop-blur-md shadow-xl flex flex-col">
            <h2 class="text-lg font-bold text-white border-b border-slate-800 pb-3 mb-4">System Capabilities</h2>
            <div class="flex-1 space-y-3">
                @foreach($broker['capabilities'] as $capability => $supported)
                    <div class="flex items-center justify-between p-3 rounded-xl border {{ $supported ? 'border-emerald-500/20 bg-emerald-500/5' : 'border-slate-800 bg-slate-800/30' }} transition-colors">
                        <span class="text-sm font-medium {{ $supported ? 'text-slate-200' : 'text-slate-500' }}">
                            {{ ucwords(str_replace('_', ' ', $capability)) }}
                        </span>
                        @if($supported)
                            <div class="h-6 w-6 rounded-full bg-emerald-500/20 flex items-center justify-center">
                                <svg class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                            </div>
                        @else
                            <div class="h-6 w-6 rounded-full bg-slate-800 flex items-center justify-center">
                                <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Credential Configuration — Locked State for Phase 4 --}}
    <div class="relative rounded-2xl border border-slate-700 bg-slate-900 overflow-hidden shadow-2xl mt-6">
        <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjEiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4wNykiLz48L3N2Zz4=')] opacity-50"></div>
        <div class="relative z-10 p-10 flex flex-col items-center text-center">
            <div class="w-16 h-16 bg-slate-800 rounded-full flex items-center justify-center mb-5 border border-slate-700 shadow-inner">
                <svg class="h-8 w-8 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </div>
            <h3 class="text-xl font-bold text-white mb-2">Credential Configuration Vault</h3>
            <p class="text-sm text-slate-400 max-w-xl mx-auto leading-relaxed">
                Encrypted credential storage will be unlocked in <strong>Phase 6 (Trading Accounts)</strong>. This secure vault will allow you to inject your API keys or login details directly into the broker engine.
            </p>
            <div class="mt-6 px-4 py-2 bg-slate-800/80 rounded-lg border border-slate-700 text-xs font-mono text-slate-500">
                SYSTEM_LOCK: PENDING_PHASE_6
            </div>
        </div>
    </div>

</div>
@endsection
