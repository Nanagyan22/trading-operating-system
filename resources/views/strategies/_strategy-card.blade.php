{{--
    Strategy Card — Partial
    Brand-Aligned Dark Mode SaaS Polish | Glassmorphism
--}}

@php
    $sourceIcons = [
        'telegram'  => 'M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z',
        'simulator' => 'M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5',
        'manual'    => 'M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 000-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 8.25h3m-3 3.75h3',
    ];

    $iconPath = $sourceIcons[$strategy['source_type'] ?? 'manual'] ?? $sourceIcons['manual'];

    // Map logic accurately to your exact custom hex codes
    $iconBgClass = match($strategy['source_type'] ?? '') {
        'telegram'  => 'bg-[#0ea5e9]/10 border-[#0ea5e9]/30', // Primary Brand Blue
        'simulator' => 'bg-[#10b981]/10 border-[#10b981]/30', // Profit Green
        default     => 'bg-[#374151]/40 border-[#374151]/50', // Default Gray
    };

    $iconColorClass = match($strategy['source_type'] ?? '') {
        'telegram'  => 'text-[#0ea5e9]',
        'simulator' => 'text-[#10b981]',
        default     => 'text-slate-400',
    };

    $durationLabels = collect($strategy['supported_durations'] ?? [])
        ->map(fn(int $s): string => ($s < 60) ? "{$s}s" : ($s / 60) . 'm')
        ->implode(', ');
@endphp

<div class="group relative flex flex-col rounded-2xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md
            transition-all duration-300 hover:border-[#0ea5e9]/50 hover:bg-[#1f2937]/60
            hover:shadow-[0_0_25px_rgba(14,165,233,0.15)] overflow-hidden">

    {{-- Top gradient border on hover --}}
    <div class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-transparent via-[#0ea5e9]/0 to-transparent
                group-hover:via-[#0ea5e9]/80 transition-all duration-500"></div>

    {{-- Card Header --}}
    <div class="p-6 pb-4">
        <div class="flex items-start justify-between gap-4">

            {{-- Source Icon --}}
            <div class="flex-shrink-0">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl border {{ $iconBgClass }} shadow-inner">
                    <svg class="h-6 w-6 {{ $iconColorClass }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                    </svg>
                </div>
            </div>

            {{-- Badge --}}
            @if($strategy['badge'])
                <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest ring-1 ring-inset {{ $strategy['badge_class'] ?? 'bg-[#0ea5e9]/10 text-[#0ea5e9] ring-[#0ea5e9]/30' }}">
                    {{ $strategy['badge'] }}
                </span>
            @endif
        </div>

        {{-- Name & Status --}}
        <div class="mt-4">
            <h3 class="text-base font-bold text-white group-hover:text-[#0ea5e9] transition-colors duration-200">
                {{ $strategy['display_name'] }}
            </h3>
            <div class="mt-1 flex items-center gap-2">
                <span class="relative flex h-2 w-2">
                    @if($strategy['is_active'])
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10b981] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#10b981] shadow-[0_0_8px_rgba(16,185,129,0.8)]"></span>
                    @else
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#374151]"></span>
                    @endif
                </span>
                <span class="text-xs font-semibold text-slate-400">
                    {{ $strategy['is_active'] ? 'Live & Monitored' : 'Engine on Standby' }}
                    @if($strategy['requires_configuration'])
                        <span class="text-amber-400 font-bold">— Setup Required</span>
                    @endif
                </span>
            </div>
        </div>

        {{-- Author --}}
        <div class="mt-3">
            <span class="inline-flex items-center gap-1.5 rounded-md bg-[#111827]/50 px-2.5 py-1 text-[11px] font-medium tracking-wide text-slate-400 ring-1 ring-inset ring-[#374151]/50 shadow-inner">
                Provider: <span class="text-white font-bold">{{ $strategy['author'] }}</span>
            </span>
        </div>

        {{-- Description --}}
        <p class="mt-4 text-xs text-slate-400 font-normal leading-relaxed line-clamp-3">
            {{ $strategy['description'] }}
        </p>
    </div>

    {{-- Divider --}}
    <div class="mx-6 border-t border-[#374151]/60"></div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-2 gap-0 px-6 py-4 bg-[#111827]/20">
        <div class="pr-4 border-r border-[#374151]/60">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Est. Win Rate</p>
            <p class="mt-1 text-sm font-extrabold text-[#10b981] drop-shadow-[0_0_5px_rgba(16,185,129,0.2)]">
                {{ $strategy['win_rate_estimate'] ?? 'N/A' }}
            </p>
        </div>
        <div class="pl-4">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Signal Freq.</p>
            <p class="mt-1 text-sm font-extrabold text-white">
                {{ $strategy['signal_frequency'] ?? 'N/A' }}
            </p>
        </div>
    </div>

    {{-- Supported Assets --}}
    @if(!empty($strategy['supported_assets']))
    <div class="px-6 pb-4 pt-1 bg-[#111827]/20">
        <p class="mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Supported Markets</p>
        <div class="flex flex-wrap gap-1.5">
            @foreach($strategy['supported_assets'] as $asset)
                <span class="inline-flex items-center rounded-md bg-[#111827] px-2 py-0.5 text-[11px] font-bold text-[#0ea5e9] ring-1 ring-inset ring-[#374151]/60 shadow-inner">
                    {{ $asset }}
                </span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Spacer --}}
    <div class="flex-1 bg-[#111827]/20"></div>

    {{-- Card Footer --}}
    <div class="border-t border-[#374151]/60 bg-[#111827]/60 px-6 py-4">
        <div class="flex items-center justify-between gap-3">

            {{-- Config status chip --}}
            @if($strategy['requires_configuration'])
                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-400 bg-amber-500/10 px-2.5 py-1.5 rounded-lg ring-1 ring-amber-500/20">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    Action Required
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#10b981] bg-[#10b981]/10 px-2.5 py-1.5 rounded-lg ring-1 ring-[#10b981]/20">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Ready for Execution
                </span>
            @endif

            {{-- Configure Button --}}
            <a href="{{ route('strategies.show', $strategy['identifier']) }}"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition-all duration-300 bg-[#0ea5e9]/10 text-[#0ea5e9] ring-1 ring-[#0ea5e9]/30 hover:bg-[#0ea5e9] hover:text-white hover:ring-[#0ea5e9] shadow-[0_0_10px_rgba(14,165,233,0.1)] hover:shadow-[0_0_15px_rgba(14,165,233,0.3)]">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 010 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 010-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Configure
            </a>
        </div>
    </div>
</div>
