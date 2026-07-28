{{-- resources/views/reports/index.blade.php --}}

@extends('layouts.app')

@section('title', 'Reports — Select Date Range')

@section('content')

{{-- ================================================================
     Page Header
     ================================================================ --}}
<div class="mb-8">
    <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-3">
        <span class="text-brand-400 drop-shadow-[0_0_10px_rgba(14,165,233,0.4)]">📊</span>
        Reports & Exports
    </h1>
    <p class="mt-2 text-sm text-gray-400 max-w-xl font-medium leading-relaxed">
        Select a date range to generate a performance summary. Export as
        <span class="text-profit font-bold">CSV</span> or print a
        <span class="text-brand-400 font-bold">PDF-ready report</span>.
    </p>
</div>

{{-- ================================================================
     Error display
     ================================================================ --}}
@if ($errors->any())
    <div class="mb-8 flex items-start gap-3 rounded-2xl border border-red-500/30 bg-red-500/10 px-5 py-4 backdrop-blur-md shadow-lg shadow-red-500/5 max-w-2xl mx-auto">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
        <div class="text-sm font-bold tracking-wide text-red-400">
            <p class="mb-1.5">Please correct the following:</p>
            <ul class="list-disc list-inside space-y-1 text-xs font-medium">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

{{-- ================================================================
     Date Range Selection Card
     ================================================================ --}}
<div class="max-w-2xl mx-auto">
    <div class="relative rounded-2xl border border-gray-700/60
                bg-gray-800/40 backdrop-blur-md shadow-lg shadow-black/20 overflow-hidden">

        <div class="absolute inset-0 bg-gradient-to-br from-brand-500/5 to-transparent pointer-events-none opacity-50"></div>

        {{-- Card header --}}
        <div class="relative border-b border-gray-700/50 px-6 py-5 flex items-center gap-4 bg-gray-900/40">
            <div class="flex h-10 w-10 items-center justify-center
                        rounded-xl bg-brand-500/10 border border-brand-500/20 text-brand-400 shadow-inner">
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                     stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0
                             002-2V7a2 2 0 00-2-2H5a2 2 0 00-2
                             2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-white tracking-wide">Select Date Range</h2>
                <p class="text-xs font-medium text-gray-400 mt-0.5">
                    Only completed trades (Won, Lost, Tie) are included.
                </p>
            </div>
        </div>

        {{-- Form --}}
        <form method="GET"
              action="{{ route('reports.generate') }}"
              x-data="{ submitting: false }"
              @submit="submitting = true"
              class="relative px-6 py-6 space-y-6">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                {{-- Start Date --}}
                <div>
                    <label for="start_date"
                           class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-2">
                        Start Date <span class="text-brand-500">*</span>
                    </label>
                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        value="{{ old('start_date', $defaultStart) }}"
                        max="{{ today()->toDateString() }}"
                        required
                        class="w-full rounded-xl border border-gray-700/60 bg-gray-900
                               px-4 py-3 text-sm text-white font-mono font-bold
                               focus:border-brand-500 focus:outline-none
                               focus:ring-1 focus:ring-brand-500 shadow-inner transition-all
                               [color-scheme:dark]"
                    />
                </div>

                {{-- End Date --}}
                <div>
                    <label for="end_date"
                           class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-2">
                        End Date <span class="text-brand-500">*</span>
                    </label>
                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        value="{{ old('end_date', $defaultEnd) }}"
                        max="{{ today()->toDateString() }}"
                        required
                        class="w-full rounded-xl border border-gray-700/60 bg-gray-900
                               px-4 py-3 text-sm text-white font-mono font-bold
                               focus:border-brand-500 focus:outline-none
                               focus:ring-1 focus:ring-brand-500 shadow-inner transition-all
                               [color-scheme:dark]"
                    />
                </div>
            </div>

            {{-- Quick range presets --}}
            <div x-data="datePresets()" class="flex flex-wrap items-center gap-2.5 pt-2">
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mr-1">Quick Presets:</span>
                <template x-for="preset in presets" :key="preset.label">
                    <button
                        type="button"
                        @click="applyPreset(preset)"
                        class="rounded-lg border border-gray-700/60 bg-gray-900/50
                               px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-gray-400
                               hover:border-brand-500/50 hover:text-brand-400
                               hover:bg-brand-500/10 transition-colors shadow-inner"
                        x-text="preset.label">
                    </button>
                </template>
            </div>

            {{-- Submit --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 border-t border-gray-700/50">
                <p class="text-xs font-medium text-gray-500 flex items-center gap-1.5">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                    Results open as an HTML preview.
                </p>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="inline-flex items-center justify-center gap-2 rounded-xl
                           bg-brand-600 px-6 py-3 text-sm font-bold tracking-wide
                           text-white hover:bg-brand-500 disabled:opacity-60
                           disabled:cursor-not-allowed transition-all shadow-lg shadow-brand-500/20
                           focus:outline-none focus:ring-2 focus:ring-brand-500
                           focus:ring-offset-2 focus:ring-offset-gray-900"
                >
                    <svg x-show="submitting" class="h-4 w-4 animate-spin"
                         fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor"
                              d="M4 12a8 8 0 018-8v8H4z"/>
                    </svg>
                    <svg x-show="!submitting" class="h-4 w-4"
                         fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0
                                 01-2-2V5a2 2 0 012-2h5.586a1 1 0
                                 01.707.293l5.414 5.414a1 1 0
                                 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span x-text="submitting ? 'Generating…' : 'Generate Report'"></span>
                </button>
            </div>
        </form>
    </div>

    {{-- Info cards --}}
    <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-5">
        @foreach ([
            ['icon' => '📋', 'color' => 'brand',  'title' => 'HTML Preview',
             'desc' => 'View formatted stats and trade table in your browser.'],
            ['icon' => '📥', 'color' => 'profit', 'title' => 'CSV Export',
             'desc' => 'Download raw trade data as a spreadsheet-ready CSV file.'],
            ['icon' => '🖨️', 'color' => 'purple', 'title' => 'Print / PDF',
             'desc' => 'Open a printer-optimised page. Use browser Save as PDF.'],
        ] as $info)
            @php
                $colors = [
                    'brand'  => ['border' => 'border-brand-500/30',  'bg' => 'bg-brand-500/10',  'text' => 'text-brand-400',   'ring' => 'ring-brand-500/20',   'gradient' => 'from-brand-500/5'],
                    'profit' => ['border' => 'border-profit/30',     'bg' => 'bg-profit/10',     'text' => 'text-profit',      'ring' => 'ring-profit/20',      'gradient' => 'from-profit/5'],
                    'purple' => ['border' => 'border-fuchsia-500/30','bg' => 'bg-fuchsia-500/10','text' => 'text-fuchsia-400', 'ring' => 'ring-fuchsia-500/20', 'gradient' => 'from-fuchsia-500/5'],
                ];
                $c = $colors[$info['color']];
            @endphp
            <div class="relative rounded-2xl border {{ $c['border'] }}
                        bg-gray-800/40 px-5 py-5 flex flex-col items-start gap-4
                        backdrop-blur-md shadow-lg shadow-black/10 overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-br {{ $c['gradient'] }} to-transparent pointer-events-none opacity-50"></div>
                <div class="relative flex h-10 w-10 shrink-0 items-center justify-center
                             rounded-xl {{ $c['bg'] }} {{ $c['text'] }} text-xl shadow-inner ring-1 ring-inset {{ $c['ring'] }}">
                    {{ $info['icon'] }}
                </div>
                <div class="relative">
                    <p class="text-sm font-bold tracking-wide text-white">{{ $info['title'] }}</p>
                    <p class="text-xs font-medium text-gray-400 mt-1.5 leading-relaxed">{{ $info['desc'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- ================================================================
     AlpineJS: Quick date preset logic
     ================================================================ --}}
<script>
function datePresets() {
    const fmt = (d) => d.toISOString().split('T')[0];
    const today = new Date();

    const sub = (days) => {
        const d = new Date(today);
        d.setDate(d.getDate() - days);
        return d;
    };

    const startOfMonth = () => {
        const d = new Date(today.getFullYear(), today.getMonth(), 1);
        return d;
    };

    const startOfLastMonth = () => {
        const d = new Date(today.getFullYear(), today.getMonth() - 1, 1);
        return d;
    };

    const endOfLastMonth = () => {
        const d = new Date(today.getFullYear(), today.getMonth(), 0);
        return d;
    };

    return {
        presets: [
            { label: 'Today',       start: fmt(today),            end: fmt(today) },
            { label: 'Last 7 days', start: fmt(sub(6)),           end: fmt(today) },
            { label: 'Last 30 days',start: fmt(sub(29)),          end: fmt(today) },
            { label: 'This month',  start: fmt(startOfMonth()),   end: fmt(today) },
            { label: 'Last month',  start: fmt(startOfLastMonth()),end: fmt(endOfLastMonth()) },
        ],
        applyPreset(preset) {
            document.getElementById('start_date').value = preset.start;
            document.getElementById('end_date').value   = preset.end;
        },
    };
}
</script>

@endsection
