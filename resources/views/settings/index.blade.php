@extends('layouts.app')

@section('title', 'Settings')
@section('page-title', 'Platform Settings')
@section('page-subtitle', 'Configure your trading platform preferences')

@section('content')
<div class="max-w-3xl mx-auto space-y-6" x-data="settingsManager()">

    {{-- ================================================================
         TAB NAVIGATION (Glassmorphism)
         ================================================================ --}}
    <div class="flex items-center gap-1 bg-[#1f2937]/40 backdrop-blur-md border border-[#374151]/60 rounded-xl p-1 w-fit shadow-lg">
        <button
            type="button"
            @click="activeTab = 'preferences'"
            :class="activeTab === 'preferences'
                ? 'bg-[#0ea5e9] text-white shadow-md'
                : 'text-[#0284c7] hover:text-[#0ea5e9] hover:bg-[#111827]/40'"
            class="px-4 py-2 rounded-lg text-sm font-bold transition-all duration-200"
        >
            Preferences
        </button>
        <button
            type="button"
            @click="activeTab = 'notifications'"
            :class="activeTab === 'notifications'
                ? 'bg-[#0ea5e9] text-white shadow-md'
                : 'text-[#0284c7] hover:text-[#0ea5e9] hover:bg-[#111827]/40'"
            class="px-4 py-2 rounded-lg text-sm font-bold transition-all duration-200"
        >
            Notifications
        </button>
    </div>

    {{-- ================================================================
         SINGLE FORM — wraps both tabs
         ================================================================ --}}
    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')

        {{-- ================================================================
             TAB: PREFERENCES
             ================================================================ --}}
        <div x-show="activeTab === 'preferences'" x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-cloak>

            <div class="space-y-6">

                {{-- Currency & Display Card --}}
                <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

                    <div class="border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
                        <h3 class="font-bold text-[#0284c7] text-lg">Currency & Display</h3>
                    </div>

                    <div class="p-6 space-y-6">

                        {{-- Currency Selector with Live Preview --}}
                        <div>
                            <label for="currency" class="block text-sm font-bold text-[#0284c7] mb-1.5">Display Currency</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <select id="currency" name="currency" x-model="selectedCurrency"
                                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 px-4 text-white focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('currency') border-red-500 @enderror">
                                    @foreach($currencyOptions ?? ['USD' => 'US Dollar'] as $code => $info)
                                        @php $label = is_array($info) ? ($info['name'] ?? $code) : $info; @endphp
                                        <option value="{{ $code }}" {{ old('currency', $setting?->currency ?? 'USD') === $code ? 'selected' : '' }}>
                                            {{ $code }} — {{ $label }}
                                        </option>
                                    @endforeach
                                </select>

                                {{-- Live currency preview --}}
                                <div class="flex items-center gap-4 px-4 py-3 bg-[#111827]/60 border border-[#374151]/60 rounded-xl shadow-inner">
                                    <div class="text-2xl font-mono font-bold text-[#0ea5e9]" x-text="currencySymbol"></div>
                                    <div>
                                        <p class="text-xs font-semibold text-[#0284c7]/80">Preview</p>
                                        <p class="text-sm font-mono font-bold text-white mt-0.5">
                                            <span x-text="currencySymbol"></span>1,250.00
                                        </p>
                                    </div>
                                </div>
                            </div>
                            @error('currency') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                            <p class="text-xs text-[#0284c7]/80 mt-1.5 font-medium">This currency is used for all balance and profit displays.</p>
                        </div>

                        {{-- Number Format --}}
                        <div>
                            <label class="block text-sm font-bold text-[#0284c7] mb-1.5">Number Format</label>
                            <div class="grid grid-cols-2 gap-4">
                                <label class="relative flex items-center gap-3 p-4 rounded-xl border cursor-pointer transition-colors
                                    {{ old('number_format', $setting?->number_format ?? 'comma') === 'comma'
                                        ? 'border-[#0ea5e9] bg-[#0ea5e9]/10 shadow-[0_0_15px_rgba(14,165,233,0.15)]'
                                        : 'border-[#374151]/60 bg-[#111827]/40 hover:border-[#0ea5e9]/50' }}">
                                    <input type="radio" name="number_format" value="comma" class="sr-only" {{ old('number_format', $setting?->number_format ?? 'comma') === 'comma' ? 'checked' : '' }}>
                                    <div>
                                        <p class="text-sm font-bold text-white">1,000.00</p>
                                        <p class="text-xs font-medium text-[#0284c7] mt-0.5">Comma separator</p>
                                    </div>
                                </label>
                                <label class="relative flex items-center gap-3 p-4 rounded-xl border cursor-pointer transition-colors
                                    {{ old('number_format', $setting?->number_format ?? 'comma') === 'dot'
                                        ? 'border-[#0ea5e9] bg-[#0ea5e9]/10 shadow-[0_0_15px_rgba(14,165,233,0.15)]'
                                        : 'border-[#374151]/60 bg-[#111827]/40 hover:border-[#0ea5e9]/50' }}">
                                    <input type="radio" name="number_format" value="dot" class="sr-only" {{ old('number_format', $setting?->number_format ?? 'comma') === 'dot' ? 'checked' : '' }}>
                                    <div>
                                        <p class="text-sm font-bold text-white">1.000,00</p>
                                        <p class="text-xs font-medium text-[#0284c7] mt-0.5">Dot separator</p>
                                    </div>
                                </label>
                            </div>
                            @error('number_format') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                    </div>
                </div>

                {{-- Date & Time Card --}}
                <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

                    <div class="border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
                        <h3 class="font-bold text-[#0284c7] text-lg">Date & Time</h3>
                    </div>

                    <div class="p-6 space-y-6">

                        {{-- Date Format --}}
                        <div>
                            <label for="date_format" class="block text-sm font-bold text-[#0284c7] mb-1.5">Date Format</label>
                            <select id="date_format" name="date_format"
                                class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 px-4 text-white focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('date_format') border-red-500 @enderror">
                                @foreach($dateFormats ?? ['Y-m-d' => 'YYYY-MM-DD'] as $format => $label)
                                    <option value="{{ $format }}" {{ old('date_format', $setting?->date_format ?? 'Y-m-d') === $format ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('date_format') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Time Format --}}
                        <div>
                            <label for="time_format" class="block text-sm font-bold text-[#0284c7] mb-1.5">Time Format</label>
                            <select id="time_format" name="time_format"
                                class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 px-4 text-white focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('time_format') border-red-500 @enderror">
                                @foreach($timeFormats ?? ['H:i' => '24-hour (14:30)'] as $format => $label)
                                    <option value="{{ $format }}" {{ old('time_format', $setting?->time_format ?? 'H:i') === $format ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('time_format') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                            <p class="text-xs text-[#0284c7]/80 mt-1.5 font-medium">
                                Your current timezone is
                                <strong class="text-[#0ea5e9]">{{ auth()->user()->profile?->timezone ?? 'UTC' }}</strong>.
                                Change it in your
                                <a href="{{ route('profile.show') }}" class="font-bold text-[#0ea5e9] hover:text-[#0284c7] hover:underline transition-colors">profile</a>.
                            </p>
                        </div>

                    </div>
                </div>

            </div>
        </div>

        {{-- ================================================================
             TAB: NOTIFICATIONS
             ================================================================ --}}
        <div x-show="activeTab === 'notifications'" x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-cloak>

            <div class="space-y-6">

                {{-- Notification Channels Card --}}
                <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

                    <div class="border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
                        <h3 class="font-bold text-[#0284c7] text-lg">Notification Channels</h3>
                    </div>

                    <div class="p-6">

                        {{-- Email Notifications --}}
                        <div class="flex items-center justify-between py-4 border-b border-[#374151]/60">
                            <div>
                                <p class="text-sm font-bold text-[#0284c7]">Email Notifications</p>
                                <p class="text-xs font-medium text-[#0284c7]/80 mt-0.5">Receive notifications to <span class="text-[#0ea5e9] font-bold">{{ auth()->user()->email }}</span></p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="email_notifications" value="1" class="sr-only peer" {{ old('email_notifications', $setting?->email_notifications ?? true) ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-[#1f2937] border border-[#374151]/60 rounded-full peer peer-checked:bg-[#0ea5e9] peer-checked:border-[#0ea5e9] transition-colors after:content-[''] after:absolute after:top-[1.5px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                            </label>
                        </div>

                        {{-- SMS Notifications --}}
                        <div class="flex items-center justify-between py-4">
                            <div>
                                <p class="text-sm font-bold text-[#0284c7]">SMS Notifications</p>
                                <p class="text-xs font-medium text-[#0284c7]/80 mt-0.5">
                                    @if(auth()->user()->profile?->phone)
                                        Send SMS to <span class="text-[#0ea5e9] font-bold">{{ auth()->user()->profile->phone }}</span>
                                    @else
                                        <a href="{{ route('profile.show') }}" class="font-bold text-[#0ea5e9] hover:text-[#0284c7] hover:underline transition-colors">Add a phone number</a> to enable SMS
                                    @endif
                                </p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="sms_notifications" value="1" class="sr-only peer" {{ old('sms_notifications', $setting?->sms_notifications ?? false) ? 'checked' : '' }} {{ !auth()->user()->profile?->phone ? 'disabled' : '' }}>
                                <div class="w-11 h-6 bg-[#1f2937] border border-[#374151]/60 rounded-full peer peer-checked:bg-[#0ea5e9] peer-checked:border-[#0ea5e9] transition-colors after:content-[''] after:absolute after:top-[1.5px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5 peer-disabled:opacity-50 peer-disabled:cursor-not-allowed"></div>
                            </label>
                        </div>

                    </div>
                </div>

                {{-- Event Notifications Card --}}
                <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

                    <div class="border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
                        <h3 class="font-bold text-[#0284c7] text-lg">Event Notifications</h3>
                    </div>

                    <div class="p-6">

                        @php
                        $notificationItems = [
                            ['key' => 'trade_notifications',   'label' => 'Trade Executed',     'desc' => 'Notify when a trade is placed or settled'],
                            ['key' => 'signal_notifications',  'label' => 'Signal Received',    'desc' => 'Notify when a new trading signal arrives'],
                            ['key' => 'risk_notifications',    'label' => 'Risk Alert',         'desc' => 'Notify when risk limits are approached or breached'],
                        ];
                        @endphp

                        @foreach($notificationItems as $item)
                        <div class="flex items-center justify-between py-4 {{ !$loop->last ? 'border-b border-[#374151]/60' : '' }}">
                            <div>
                                <p class="text-sm font-bold text-[#0284c7]">{{ $item['label'] }}</p>
                                <p class="text-xs font-medium text-[#0284c7]/80 mt-0.5">{{ $item['desc'] }}</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="{{ $item['key'] }}" value="1" class="sr-only peer" {{ old($item['key'], $setting?->{$item['key']} ?? true) ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-[#1f2937] border border-[#374151]/60 rounded-full peer peer-checked:bg-[#0ea5e9] peer-checked:border-[#0ea5e9] transition-colors after:content-[''] after:absolute after:top-[1.5px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                            </label>
                        </div>
                        @endforeach

                    </div>
                </div>

                {{-- Scheduled Reports Card --}}
                <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

                    <div class="border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
                        <h3 class="font-bold text-[#0284c7] text-lg">Scheduled Reports</h3>
                    </div>

                    <div class="p-6">

                        @php
                        $reportItems = [
                            ['key' => 'daily_report_email',  'label' => 'Daily Performance Report',  'desc' => 'Receive a daily summary of your trading performance'],
                            ['key' => 'weekly_report_email', 'label' => 'Weekly Performance Report', 'desc' => 'Receive a weekly summary every Monday morning'],
                        ];
                        @endphp

                        @foreach($reportItems as $item)
                        <div class="flex items-center justify-between py-4 {{ !$loop->last ? 'border-b border-[#374151]/60' : '' }}">
                            <div>
                                <p class="text-sm font-bold text-[#0284c7]">{{ $item['label'] }}</p>
                                <p class="text-xs font-medium text-[#0284c7]/80 mt-0.5">{{ $item['desc'] }}</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="{{ $item['key'] }}" value="1" class="sr-only peer" {{ old($item['key'], $setting?->{$item['key']} ?? false) ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-[#1f2937] border border-[#374151]/60 rounded-full peer peer-checked:bg-[#0ea5e9] peer-checked:border-[#0ea5e9] transition-colors after:content-[''] after:absolute after:top-[1.5px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                            </label>
                        </div>
                        @endforeach

                    </div>
                </div>

            </div>
        </div>

        {{-- Global Submit Button --}}
        <div class="flex justify-end mt-8">
            <button type="submit" class="relative group overflow-hidden rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] transition-colors duration-300">
                <div class="relative flex items-center justify-center py-3.5 px-8 text-sm font-semibold text-white shadow-[0_0_15px_rgba(14,165,233,0.3)] group-hover:shadow-[0_0_20px_rgba(14,165,233,0.5)] transition-all">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Save Settings
                </div>
            </button>
        </div>

    </form>
</div>

{{-- Safely parse the backend JSON data to JavaScript variables --}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('settingsManager', () => ({
            activeTab: 'preferences',
            selectedCurrency: '{{ old('currency', $setting?->currency ?? 'USD') }}',

            // Evaluates dynamically whenever selectedCurrency changes
            get currencySymbol() {
                // Common symbol mapping logic
                const map = {
                    'USD': '$', 'EUR': '€', 'GBP': '£', 'JPY': '¥', 'AUD': '¥', 'CAD': 'A$'
                };
                return map[this.selectedCurrency] || '$';
            }
        }));
    });
</script>
@endsection
