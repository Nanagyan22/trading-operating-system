{{-- resources/views/notifications/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Notifications & Preferences')

@section('content')

{{-- ================================================================
     Alpine.js Root Component — manages tab state
     ================================================================ --}}
<div
    x-data="notificationCenter('{{ request('tab', 'inbox') }}')"
    class="space-y-5"
>

{{-- ================================================================
     Page Header
     ================================================================ --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <!-- Header uses White for strong contrast -->
        <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
            🔔 Notifications
            @if ($unreadCount > 0)
                <span class="inline-flex items-center justify-center h-6 w-6
                             rounded-full bg-[#0ea5e9] text-white text-xs
                             font-bold animate-pulse shadow-[0_0_10px_rgba(14,165,233,0.5)]">
                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
            @endif
        </h1>
        <!-- Subtitle uses Slate-400 -->
        <p class="mt-1 text-sm text-slate-400 font-medium">
            Platform inbox and delivery preferences.
        </p>
    </div>

    {{-- Tab switcher with glassmorphism --}}
    <div class="flex items-center rounded-xl border border-[#374151]/60
                bg-[#1f2937]/40 backdrop-blur-md p-1 gap-1">
        <button
            @click="activeTab = 'inbox'"
            :class="activeTab === 'inbox'
                ? 'bg-[#0ea5e9] text-white shadow-md'
                : 'text-slate-400 hover:text-[#0ea5e9]'"
            class="px-4 py-1.5 rounded-lg text-sm font-bold transition-all duration-200"
        >
            📥 Inbox
            @if ($unreadCount > 0)
                <span class="ml-1.5 inline-flex items-center justify-center
                             h-4 w-4 rounded-full bg-red-500 text-white
                             text-xs font-bold">
                    {{ min($unreadCount, 9) }}{{ $unreadCount > 9 ? '+' : '' }}
                </span>
            @endif
        </button>
        <button
            @click="activeTab = 'preferences'"
            :class="activeTab === 'preferences'
                ? 'bg-[#0ea5e9] text-white shadow-md'
                : 'text-slate-400 hover:text-[#0ea5e9]'"
            class="px-4 py-1.5 rounded-lg text-sm font-bold transition-all duration-200"
        >
            ⚙️ Preferences
        </button>
    </div>
</div>

{{-- Flash Messages (Profit Green #10b981) --}}
@if (session('success'))
    <div x-data="{ show: true }"
         x-show="show"
         x-init="setTimeout(() => show = false, 5000)"
         x-transition:leave="transition ease-in duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="rounded-lg border border-[#10b981]/30 bg-[#10b981]/10
                px-4 py-3 text-[#10b981] font-medium text-sm flex items-center gap-2">
        <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0
                     00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414
                     1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

{{-- ================================================================
     TAB 1: INBOX
     ================================================================ --}}
<div x-show="activeTab === 'inbox'"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-1"
     x-transition:enter-end="opacity-100 translate-y-0">

    {{-- Inbox toolbar --}}
    <div class="flex items-center justify-between mb-4">
        <!-- Main count text uses Slate-400, numbers pop in Primary Blue -->
        <p class="text-sm font-medium text-slate-400">
            <span class="font-bold text-[#0ea5e9]">{{ $notifications->total() }}</span>
            notification{{ $notifications->total() !== 1 ? 's' : '' }}
            @if ($unreadCount > 0)
                &nbsp;·&nbsp;
                <span class="text-[#0ea5e9] font-bold">
                    {{ $unreadCount }} unread
                </span>
            @endif
        </p>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.markAllAsRead') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-lg
                               border border-[#0ea5e9]/30 bg-[#0ea5e9]/10
                               px-3 py-1.5 text-xs font-bold text-[#0ea5e9]
                               hover:bg-[#0ea5e9]/20 transition-colors">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Mark all as read
                </button>
            </form>
        @endif
    </div>

    {{-- Notification list (Glassmorphism Wrapper) --}}
    <div class="rounded-xl border border-[#374151]/60
                bg-[#1f2937]/40 backdrop-blur-md overflow-hidden shadow-xl">

        @if ($notifications->isEmpty())
            <div class="flex flex-col items-center justify-center py-20 text-center">
                <div class="flex h-16 w-16 items-center justify-center
                            rounded-full bg-[#111827]/60 mb-4 text-3xl">
                    📭
                </div>
                <p class="text-sm font-bold text-slate-300">
                    Your inbox is empty
                </p>
                <p class="text-xs text-slate-400 mt-1.5 font-medium max-w-xs">
                    Platform alerts will appear here as they are triggered.
                </p>
            </div>
        @else
            <ul class="divide-y divide-[#374151]/60"
                x-data="{ removing: [] }">

                @foreach ($notifications as $notification)
                    @php
                        $data      = $notification->data;
                        $isUnread  = $notification->read_at === null;
                        $color     = $data['color']   ?? 'indigo';
                        $icon      = $data['icon']    ?? '🔔';
                        $title     = $data['title']   ?? 'Notification';
                        $message   = $data['message'] ?? '';

                        // Semantic matching to your requested colors
                        $colorMap = [
                            'emerald' => ['bg' => 'bg-[#10b981]/20', 'text' => 'text-[#10b981]'], // Profit Green
                            'red'     => ['bg' => 'bg-red-500/20',     'text' => 'text-red-400'],
                            'yellow'  => ['bg' => 'bg-yellow-500/20',  'text' => 'text-yellow-400'],
                            'indigo'  => ['bg' => 'bg-[#0ea5e9]/20',   'text' => 'text-[#0ea5e9]'], // Primary Brand
                        ];
                        $c = $colorMap[$color] ?? $colorMap['indigo'];
                    @endphp

                    <li
                        x-show="!removing.includes('{{ $notification->id }}')"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100 max-h-40"
                        x-transition:leave-end="opacity-0 max-h-0"
                        class="group relative flex items-start gap-4 px-5 py-4
                               transition-colors duration-150
                               {{ $isUnread
                                   ? 'bg-[#0ea5e9]/10 hover:bg-[#0ea5e9]/20'
                                   : 'hover:bg-[#111827]/40' }}"
                    >
                        {{-- Unread indicator dot (Primary #0ea5e9) --}}
                        @if ($isUnread)
                            <span class="absolute left-2 top-1/2 -translate-y-1/2
                                         flex h-2 w-2">
                                <span class="absolute inline-flex h-full w-full
                                             rounded-full bg-[#38bdf8] opacity-75
                                             animate-ping"></span>
                                <span class="relative inline-flex rounded-full
                                             h-2 w-2 bg-[#0ea5e9]"></span>
                            </span>
                        @endif

                        {{-- Icon --}}
                        <div class="shrink-0 flex h-10 w-10 items-center justify-center
                                    rounded-xl {{ $c['bg'] }} {{ $c['text'] }} text-xl mt-0.5">
                            {{ $icon }}
                        </div>

                        {{-- Content --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <!-- Read titles are Slate-300, Unread titles are Primary Blue -->
                                <p class="text-sm font-bold {{ $isUnread ? 'text-[#0ea5e9]' : 'text-slate-300' }}">
                                    {{ $title }}
                                </p>
                                <span class="text-xs text-[#0ea5e9] font-bold font-mono shrink-0 mt-0.5">
                                    {{ $notification->created_at->diffForHumans() }}
                                </span>
                            </div>
                            <!-- Message text uses Slate-400 -->
                            <p class="mt-0.5 text-xs text-slate-400 font-medium leading-relaxed">
                                {{ $message }}
                            </p>
                        </div>

                        {{-- Mark as read action --}}
                        @if ($isUnread)
                            <form method="POST"
                                  action="{{ route('notifications.markAsRead', $notification->id) }}"
                                  @submit.prevent="
                                      removing.push('{{ $notification->id }}');
                                      $nextTick(() => $el.submit());
                                  "
                                  class="shrink-0 self-center opacity-0
                                         group-hover:opacity-100 transition-opacity">
                                @csrf
                                <button type="submit"
                                        title="Mark as read"
                                        class="flex h-8 w-8 items-center justify-center
                                               rounded-lg border border-[#0ea5e9]/30
                                               bg-[#0ea5e9]/10 text-[#0ea5e9]
                                               hover:bg-[#0ea5e9] hover:text-white transition-colors">
                                    <svg class="h-4 w-4" fill="none"
                                         stroke="currentColor" stroke-width="2"
                                         viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </form>
                        @else
                            {{-- Read indicator icon uses Slate-500 --}}
                            <div class="shrink-0 self-center flex h-8 w-8 items-center
                                        justify-center rounded-lg text-slate-500">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                          d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293
                                             a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1
                                             0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                          clip-rule="evenodd"/>
                                </svg>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>

            {{-- Pagination --}}
            @if ($notifications->hasPages())
                <div class="border-t border-[#374151]/60 px-5 py-4">
                    {{ $notifications->appends(['tab' => 'inbox'])->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

{{-- ================================================================
     TAB 2: PREFERENCES
     ================================================================ --}}
<div x-show="activeTab === 'preferences'"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-1"
     x-transition:enter-end="opacity-100 translate-y-0">

    <form method="POST"
          action="{{ route('notifications.settings.update') }}"
          x-data="{ submitting: false }"
          @submit="submitting = true">
        @csrf

        <div class="space-y-4">

            @foreach ($settings as $setting)
                @php
                    $type  = $setting->alert_type;
                    $label = $alertLabels[$type]        ?? $type;
                    $desc  = $alertDescriptions[$type]  ?? '';
                    $icon  = $alertIcons[$type]         ?? '🔔';
                @endphp

                <!-- Glassmorphism Card Wrapper -->
                <div class="rounded-xl border border-[#374151]/60
                            bg-[#1f2937]/40 backdrop-blur-md overflow-hidden shadow-xl">

                    {{-- Alert type header --}}
                    <div class="flex items-center gap-3 border-b border-[#374151]/60 px-5 py-4 bg-[#111827]/20">
                        <span class="flex h-9 w-9 items-center justify-center
                                     rounded-lg bg-[#111827] border border-[#374151]/60 text-lg shrink-0">
                            {{ $icon }}
                        </span>
                        <div>
                            <!-- Header Text uses White -->
                            <p class="text-sm font-bold text-white">{{ $label }}</p>
                            <!-- Desc Text uses Slate-400 -->
                            <p class="text-xs text-slate-400 mt-0.5 font-medium">{{ $desc }}</p>
                        </div>
                    </div>

                    {{-- Channel toggles --}}
                    <div class="px-5 py-4">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">

                            @php
                                $channels = [
                                    'via_web'      => ['label' => 'Web Inbox',  'icon' => '🌐'],
                                    'via_email'    => ['label' => 'Email',      'icon' => '📧'],
                                    'via_telegram' => ['label' => 'Telegram',   'icon' => '✈️'],
                                    'via_sms'      => ['label' => 'SMS',        'icon' => '📱'],
                                ];
                            @endphp

                            @foreach ($channels as $fieldName => $channel)
                                @php
                                    $inputName    = "settings[{$type}][{$fieldName}]";
                                    $isChecked    = (bool) $setting->$fieldName;
                                    $toggleId     = "toggle_{$type}_{$fieldName}";
                                @endphp

                                <label for="{{ $toggleId }}"
                                       class="flex items-center justify-between
                                              rounded-lg border border-[#374151]/40
                                              bg-[#111827]/60 px-3 py-3 cursor-pointer
                                              hover:border-[#0ea5e9]/50 transition-colors group">

                                    <div class="flex items-center gap-2">
                                        <span class="text-base">{{ $channel['icon'] }}</span>
                                        <!-- Labels use Slate-300, hover to Primary Blue -->
                                        <span class="text-xs font-bold text-slate-300
                                                     group-hover:text-[#0ea5e9] transition-colors">
                                            {{ $channel['label'] }}
                                        </span>
                                    </div>

                                    {{-- iOS-style toggle switch using Primary #0ea5e9 --}}
                                    <div class="relative shrink-0">
                                        <input
                                            type="checkbox"
                                            id="{{ $toggleId }}"
                                            name="{{ $inputName }}"
                                            value="1"
                                            @checked($isChecked)
                                            class="sr-only peer"
                                        />
                                        <div class="w-10 h-5 bg-[#1f2937] border border-[#374151]/60 rounded-full
                                                    peer-focus:ring-2 peer-focus:ring-offset-1
                                                    peer-focus:ring-[#0ea5e9]/50
                                                    peer-focus:ring-offset-[#111827]
                                                    peer-checked:bg-[#0ea5e9] peer-checked:border-[#0ea5e9]
                                                    after:content-['']
                                                    after:absolute
                                                    after:top-[1.5px]
                                                    after:left-[2px]
                                                    after:bg-white
                                                    after:rounded-full
                                                    after:h-4
                                                    after:w-4
                                                    after:transition-all
                                                    after:duration-200
                                                    peer-checked:after:translate-x-5
                                                    transition-colors duration-200">
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach

        </div>

        {{-- Save button --}}
        <div class="mt-6 flex items-center gap-4">
            <!-- Solid #0ea5e9 Button (Hover is your Dark Accent #0284c7) -->
            <button
                type="submit"
                :disabled="submitting"
                class="inline-flex items-center gap-2 relative group overflow-hidden rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] transition-colors duration-300
                       px-6 py-3 text-sm font-semibold text-white shadow-[0_0_15px_rgba(14,165,233,0.3)] hover:shadow-[0_0_20px_rgba(14,165,233,0.5)]
                       disabled:opacity-60 disabled:cursor-not-allowed
                       focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] focus:ring-offset-2 focus:ring-offset-[#111827]"
            >
                <svg x-show="submitting" class="h-4 w-4 animate-spin"
                     fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor"
                          d="M4 12a8 8 0 018-8v8H4z"/>
                </svg>
                <svg x-show="!submitting" class="h-4 w-4" fill="none"
                     stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M5 13l4 4L19 7"/>
                </svg>
                <span x-text="submitting ? 'Saving…' : 'Save Preferences'"></span>
            </button>
            <p class="text-xs font-medium text-slate-400">
                Changes apply immediately to all future notifications.
            </p>
        </div>
    </form>
</div>

</div>{{-- end x-data notificationCenter --}}

{{-- ================================================================
     AlpineJS Component
     ================================================================ --}}
<script>
function notificationCenter(initialTab) {
    return {
        activeTab: initialTab,
    };
}
</script>

@endsection
