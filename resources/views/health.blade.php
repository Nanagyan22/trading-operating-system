@extends('layouts.app')

@section('title', 'System Health')
@section('page-title', 'System Health')
@section('page-subtitle', 'Infrastructure diagnostics — checked at {{ $checkedAt }}')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 animate-fade-in">

    {{-- Overall Status Banner --}}
    <div class="card p-6 {{ $allHealthy ? 'border-emerald-500/30' : 'border-red-500/30' }}">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl {{ $allHealthy ? 'bg-emerald-500/10' : 'bg-red-500/10' }} flex items-center justify-center">
                @if($allHealthy)
                <svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                @else
                <svg class="w-6 h-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                @endif
            </div>
            <div>
                <h2 class="text-lg font-semibold {{ $allHealthy ? 'text-emerald-400' : 'text-red-400' }}">
                    {{ $allHealthy ? 'All Systems Operational' : 'System Degraded' }}
                </h2>
                <p class="text-sm text-gray-500">
                    Last checked: {{ $checkedAt }} &bull;
                    PHP {{ $phpVersion }} &bull;
                    Laravel {{ $laravelVersion }}
                </p>
            </div>
            <div class="ml-auto">
                <a href="{{ route('health') }}" class="btn-secondary btn-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Refresh
                </a>
            </div>
        </div>
    </div>

    {{-- Individual Checks --}}
    <div class="space-y-3">
        @foreach($checks as $name => $check)
        <div class="card p-5">
            <div class="flex items-center gap-4">
                {{-- Status indicator --}}
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 {{ $check['passing'] ? 'bg-emerald-500/10' : 'bg-red-500/10' }}">
                    @if($check['passing'])
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    @else
                    <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    @endif
                </div>

                {{-- Check info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-gray-200 capitalize">{{ str_replace('_', ' ', $name) }}</span>
                        @if($check['passing'])
                        <span class="badge-success">Passing</span>
                        @else
                        <span class="badge-danger">Failing</span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-500 mt-0.5">{{ $check['message'] }}</p>
                    @if(!$check['passing'] && $check['detail'])
                    <div class="mt-2 p-3 rounded-lg bg-red-500/5 border border-red-500/10">
                        <p class="text-xs text-red-400">{{ $check['detail'] }}</p>
                    </div>
                    @endif
                </div>

                {{-- Status badge --}}
                <div class="text-right flex-shrink-0">
                    <span class="text-xs font-mono {{ $check['passing'] ? 'text-emerald-500' : 'text-red-500' }}">
                        {{ $check['passing'] ? '✓ OK' : '✗ FAIL' }}
                    </span>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- JSON Endpoint Info --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-200">Machine-Readable Endpoint</h3>
        </div>
        <div class="card-body space-y-2">
            <p class="text-sm text-gray-500">Use this endpoint for automated monitoring:</p>
            <div class="flex items-center gap-2">
                <code class="flex-1 text-sm font-mono bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-brand-400">
                    GET {{ url('/health/json') }}
                </code>
                <div x-data="clipboardComponent('{{ url('/health/json') }}')" class="flex-shrink-0">
                    <button @click="copy()" class="btn-secondary btn-sm">
                        <span x-text="copied ? 'Copied!' : 'Copy'"></span>
                    </button>
                </div>
            </div>
            <p class="text-xs text-gray-600">
                Returns HTTP 200 when all systems are healthy. Returns HTTP 503 when any system is degraded.
            </p>
        </div>
    </div>

</div>
@endsection