{{--
    Broker Card Component
    Usage: <x-broker-card :broker="$brokerArray" />
    Props: array $broker (from BrokerManager::getAvailableBrokers())
--}}

@props(['broker'])

@php
    $badgeColors = [
        'API'       => 'bg-blue-500/20 text-blue-400 ring-blue-500/30',
        'Automated' => 'bg-purple-500/20 text-purple-400 ring-purple-500/30',
        'Simulator' => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
    ];

    $badgeClass = $badgeColors[$broker['badge'] ?? ''] ?? 'bg-slate-500/20 text-slate-400 ring-slate-500/30';

    $capabilityIcons = [
        'martingale'      => ['icon' => 'M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5', 'label' => 'Martingale'],
        'demo_account'    => ['icon' => 'M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5', 'label' => 'Demo'],
        'websocket'       => ['icon' => 'M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z', 'label' => 'WebSocket'],
        'historical_data' => ['icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z', 'label' => 'History'],
        'auto_reconnect'  => ['icon' => 'M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99', 'label' => 'Auto-Reconnect'],
    ];
@endphp

<div
    x-data="{ hovered: false }"
    @mouseenter="hovered = true"
    @mouseleave="hovered = false"
    class="group relative flex flex-col rounded-2xl border border-slate-700/60 bg-slate-800/50 backdrop-blur-sm
           transition-all duration-300 hover:border-indigo-500/40 hover:bg-slate-800/80 hover:shadow-xl
           hover:shadow-indigo-500/5 overflow-hidden"
>
    {{-- Subtle gradient top border on hover --}}
    <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-indigo-500/0 to-transparent
                group-hover:via-indigo-500/60 transition-all duration-500"></div>

    {{-- Card Header --}}
    <div class="p-6 pb-4">
        <div class="flex items-start justify-between gap-4">

            {{-- Logo / Icon --}}
            <div class="flex-shrink-0">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl
                            {{ $broker['is_simulated'] ? 'bg-emerald-600/20 border border-emerald-500/30' : 'bg-indigo-600/20 border border-indigo-500/30' }}">
                    @if($broker['is_simulated'])
                        {{-- Simulator Icon --}}
                        <svg class="h-6 w-6 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3" />
                        </svg>
                    @else
                        {{-- Live Broker Icon --}}
                        <svg class="h-6 w-6 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75" />
                        </svg>
                    @endif
                </div>
            </div>

            {{-- Badge --}}
            @if($broker['badge'])
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $badgeClass }}">
                    {{ $broker['badge'] }}
                </span>
            @endif
        </div>

        {{-- Name & Status --}}
        <div class="mt-4">
            <h3 class="text-base font-bold text-white group-hover:text-indigo-300 transition-colors duration-200">
                {{ $broker['display_name'] }}
            </h3>

            <div class="mt-1 flex items-center gap-2">
                <span class="relative flex h-2 w-2">
                    @if($broker['is_simulated'])
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    @else
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-slate-500"></span>
                    @endif
                </span>
                <span class="text-xs text-slate-400">
                    {{ $broker['status_label'] }}
                    @if($broker['is_simulated'])
                        — No credentials required
                    @else
                        — Credentials required
                    @endif
                </span>
            </div>
        </div>

        {{-- Description --}}
        <p class="mt-3 text-xs text-slate-400 leading-relaxed line-clamp-3">
            {{ $broker['description'] }}
        </p>
    </div>

    {{-- Divider --}}
    <div class="mx-6 border-t border-slate-700/50"></div>

    {{-- Capabilities --}}
    <div class="px-6 py-4">
        <p class="mb-3 text-xs font-medium uppercase tracking-wider text-slate-500">Capabilities</p>
        <div class="flex flex-wrap gap-2">
            @foreach($broker['capabilities'] as $capability => $supported)
                @php $capInfo = $capabilityIcons[$capability] ?? null; @endphp
                <span
                    title="{{ $capInfo['label'] ?? ucfirst(str_replace('_', ' ', $capability)) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs ring-1 ring-inset
                           {{ $supported
                               ? 'bg-slate-700/50 text-slate-300 ring-slate-600/50'
                               : 'bg-slate-800/50 text-slate-600 ring-slate-700/30 line-through' }}"
                >
                    @if($capInfo)
                        <svg class="h-3 w-3 {{ $supported ? 'text-indigo-400' : 'text-slate-600' }}"
                             fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $capInfo['icon'] }}" />
                        </svg>
                        {{ $capInfo['label'] }}
                    @else
                        {{ ucfirst(str_replace('_', ' ', $capability)) }}
                    @endif
                </span>
            @endforeach
        </div>
    </div>

    {{-- Min Deposit --}}
    @if($broker['min_deposit'] !== null)
    <div class="px-6 pb-4">
        <p class="text-xs text-slate-500">
            Min. deposit:
            <span class="font-semibold text-slate-300">${{ number_format($broker['min_deposit'], 2) }}</span>
        </p>
    </div>
    @endif

    {{-- Spacer --}}
    <div class="flex-1"></div>

    {{-- Card Footer / Actions --}}
    <div class="border-t border-slate-700/50 bg-slate-900/30 px-6 py-4">
        <div class="flex items-center justify-between gap-3">

            {{-- Docs Link --}}
            @if($broker['docs_url'])
                <a
                    href="{{ $broker['docs_url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 text-xs text-slate-500 hover:text-slate-300 transition-colors duration-150"
                >
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                    Documentation
                </a>
            @else
                <span></span>
            @endif

            {{-- Configure Button --}}
            <a
                href="{{ route('brokers.show', $broker['identifier']) }}"
                class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition-all duration-200
                       {{ $broker['is_simulated']
                           ? 'bg-emerald-600/20 text-emerald-300 ring-1 ring-emerald-500/40 hover:bg-emerald-600/30 hover:ring-emerald-400/60'
                           : 'bg-indigo-600/20 text-indigo-300 ring-1 ring-indigo-500/40 hover:bg-indigo-600/30 hover:ring-indigo-400/60' }}"
            >
                @if($broker['is_simulated'])
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 010 1.972l-11.54 6.347a1.125 1.125 0 01-1.667-.986V5.653z" />
                    </svg>
                    Launch Simulator
                @else
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 010 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 010-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Configure
                @endif
            </a>
        </div>
    </div>
</div>
