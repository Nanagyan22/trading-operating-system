{{--
    Telegram Integration — 3-Step Connection Wizard
    Dark Mode Tailwind UI | AlpineJS
    Phase 7: Phone → OTP Code → Connected + Channels

    Step determination (server-side):
    $currentStep = 1 → No session or error → Show phone form
    $currentStep = 2 → waiting_for_code   → Show OTP form
    $currentStep = 3 → connected          → Show account + channels

    Layout: @extends('layouts.app') — NO x-app-layout component.
--}}

@extends('layouts.app')

@section('title', 'Telegram Integration')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto space-y-8"
     x-data="telegramWizard({{ $currentStep }})">

    {{-- ── Page Header ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex items-center gap-3">
                {{-- Telegram Icon --}}
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600/20 border border-blue-500/30">
                    <svg class="h-5 w-5 text-blue-400" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.447 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.12L7.14 14.125l-2.95-.924c-.64-.203-.657-.64.135-.954l11.57-4.461c.537-.194 1.006.131.999.435z"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-white">Telegram Integration</h1>
            </div>
            <p class="mt-2 text-sm text-slate-400 max-w-xl">
                Connect your Telegram account so the Python automation service can monitor
                your VIP signal channels and automatically forward signals for execution.
            </p>
        </div>

        {{-- Connection Status Badge --}}
        @if($session)
            <div class="flex-shrink-0">
                <span class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset {{ $session->status->badgeClass() }}">
                    <span class="relative flex h-2 w-2">
                        @if($session->isConnected())
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $session->status->dotClass() }} opacity-75"></span>
                        @endif
                        <span class="relative inline-flex rounded-full h-2 w-2 {{ $session->status->dotClass() }}"></span>
                    </span>
                    {{ $session->status->label() }}
                </span>
            </div>
        @endif
    </div>

    {{-- ── Flash Messages ─────────────────────────────────────────────────────── --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="text-sm text-emerald-300">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <p class="text-sm text-red-300">{{ session('error') }}</p>
        </div>
    @endif

    {{-- ── Step Progress Indicator ────────────────────────────────────────────── --}}
    <div class="relative">
        <div class="flex items-center justify-between">
            @foreach([
                ['num' => 1, 'label' => 'Phone Number'],
                ['num' => 2, 'label' => 'Verify Code'],
                ['num' => 3, 'label' => 'Connected'],
            ] as $step)
            <div class="flex flex-1 flex-col items-center gap-2
                        {{ !$loop->last ? 'relative' : '' }}">
                {{-- Step Circle --}}
                <div class="relative z-10 flex h-9 w-9 items-center justify-center rounded-full border-2 transition-all duration-300
                    {{ $currentStep > $step['num']
                        ? 'border-indigo-500 bg-indigo-600'
                        : ($currentStep === $step['num']
                            ? 'border-indigo-500 bg-slate-900'
                            : 'border-slate-600 bg-slate-800') }}">
                    @if($currentStep > $step['num'])
                        <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    @else
                        <span class="text-xs font-bold
                            {{ $currentStep === $step['num'] ? 'text-indigo-400' : 'text-slate-500' }}">
                            {{ $step['num'] }}
                        </span>
                    @endif
                </div>
                {{-- Step Label --}}
                <span class="text-xs font-medium
                    {{ $currentStep === $step['num'] ? 'text-white' : 'text-slate-500' }}">
                    {{ $step['label'] }}
                </span>
                {{-- Connector Line --}}
                @if(!$loop->last)
                    <div class="absolute top-4 left-1/2 w-full h-0.5 -z-0
                                {{ $currentStep > $step['num'] ? 'bg-indigo-600' : 'bg-slate-700' }}">
                    </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- STEP 1: Enter Phone Number                                            --}}
    {{-- Shows when: no session exists, or session status is error/pending     --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    @if($currentStep === 1)
    <div class="rounded-2xl border border-slate-700/60 bg-slate-800/50 p-6 sm:p-8 space-y-6">

        <div>
            <h2 class="text-lg font-semibold text-white">Step 1 — Enter Your Phone Number</h2>
            <p class="mt-2 text-sm text-slate-400 leading-relaxed">
                Enter the phone number linked to your Telegram account.
                Telegram will send a verification code to your Telegram app (not SMS).
                Use the international format including your country code.
            </p>
        </div>

        {{-- Architecture Note Banner --}}
        <div class="rounded-xl border border-slate-700/30 bg-slate-900/50 px-4 py-3">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                </svg>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Your phone number is encrypted with AES-256 before storage.
                    The connection is handled securely by the Python Telethon automation service running on the VPS.
                    Laravel never connects to Telegram directly.
                </p>
            </div>
        </div>

        @if($session?->status->isError())
            <div class="rounded-xl border border-red-500/20 bg-red-500/10 px-4 py-3">
                <p class="text-sm font-semibold text-red-400">Previous connection failed</p>
                @if($session->last_error)
                    <p class="mt-1 text-xs text-red-400/80">{{ $session->last_error }}</p>
                @endif
                <p class="mt-2 text-xs text-slate-400">You can try again with the form below.</p>
            </div>
        @endif

        <form action="{{ route('telegram.request-code') }}"
              method="POST"
              x-data="{ loading: false }"
              @submit="loading = true"
              class="space-y-5">
            @csrf

            <div>
                <label for="phone_number" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Phone Number <span class="text-red-400">*</span>
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                        </svg>
                    </div>
                    <input
                        type="tel"
                        id="phone_number"
                        name="phone_number"
                        value="{{ old('phone_number') }}"
                        placeholder="+447911123456"
                        required
                        autocomplete="tel"
                        class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50
                               pl-11 pr-4 py-3 text-sm text-white placeholder-slate-500
                               focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500
                               focus:outline-none transition-colors duration-150
                               @error('phone_number') border-red-500/60 bg-red-500/5 @enderror"
                    />
                </div>
                @error('phone_number')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-slate-500">
                    Include your country code. Example: +44 for UK, +1 for USA, +27 for South Africa.
                </p>
            </div>

            <button
                type="submit"
                :disabled="loading"
                class="w-full inline-flex items-center justify-center gap-2 rounded-xl
                       bg-indigo-600 px-6 py-3 text-sm font-semibold text-white
                       hover:bg-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed
                       focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2
                       focus-visible:outline-indigo-600 transition-all duration-150">
                <svg x-show="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <svg x-show="!loading" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
                <span x-text="loading ? 'Requesting Code...' : 'Send Verification Code'"></span>
            </button>
        </form>
    </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- STEP 2: Enter OTP Code                                                --}}
    {{-- Shows when: status = waiting_for_code                                 --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    @if($currentStep === 2)
    <div class="rounded-2xl border border-yellow-500/20 bg-slate-800/50 p-6 sm:p-8 space-y-6">

        <div>
            <div class="flex items-center gap-3 mb-2">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-yellow-500/20 border border-yellow-500/30">
                    <svg class="h-4 w-4 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.864 4.243A7.5 7.5 0 0119.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 004.5 10.5a7.464 7.464 0 01-1.15 3.993m1.989 3.559A11.209 11.209 0 008.25 10.5a3.75 3.75 0 117.5 0c0 .527-.021 1.049-.064 1.565M12 10.5a14.94 14.94 0 01-3.6 9.75m6.633-4.596a18.666 18.666 0 01-2.485 5.33" />
                    </svg>
                </div>
                <h2 class="text-lg font-semibold text-white">Step 2 — Enter Verification Code</h2>
            </div>
            <p class="text-sm text-slate-400 leading-relaxed">
                Telegram has sent a verification code to your <strong class="text-white">Telegram app</strong>
                (not SMS). Open your Telegram app and check for a message from "Telegram".
                The code is typically 5 digits.
            </p>
        </div>

        {{-- Animated waiting indicator --}}
        <div class="flex items-center gap-3 rounded-xl border border-yellow-500/20 bg-yellow-500/5 px-4 py-3">
            <div class="flex h-8 w-8 items-center justify-center">
                <div class="relative">
                    <div class="h-6 w-6 rounded-full border-2 border-yellow-500/30"></div>
                    <div class="absolute inset-0 h-6 w-6 rounded-full border-2 border-yellow-400 border-t-transparent animate-spin"></div>
                </div>
            </div>
            <div>
                <p class="text-sm font-semibold text-yellow-400">Waiting for your code</p>
                <p class="text-xs text-slate-400">
                    Code requested
                    @if($session?->code_requested_at)
                        {{ $session->code_requested_at->diffForHumans() }}
                    @endif
                    — codes expire after 60 seconds.
                </p>
            </div>
        </div>

        <form action="{{ route('telegram.submit-code') }}"
              method="POST"
              x-data="{ loading: false, code: '' }"
              @submit="loading = true"
              class="space-y-5">
            @csrf

            <div>
                <label for="auth_code" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Authentication Code <span class="text-red-400">*</span>
                </label>
                <input
                    type="text"
                    id="auth_code"
                    name="auth_code"
                    x-model="code"
                    value="{{ old('auth_code') }}"
                    placeholder="12345"
                    required
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="10"
                    class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50
                           px-4 py-3 text-center text-2xl font-bold tracking-[0.5em] text-white
                           placeholder-slate-600 focus:border-yellow-500/60
                           focus:ring-1 focus:ring-yellow-500/40 focus:outline-none
                           transition-colors duration-150
                           @error('auth_code') border-red-500/60 bg-red-500/5 @enderror"
                />
                @error('auth_code')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <button
                    type="submit"
                    :disabled="loading || code.length < 4"
                    class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl
                           bg-yellow-500 px-6 py-3 text-sm font-bold text-slate-900
                           hover:bg-yellow-400 disabled:opacity-50 disabled:cursor-not-allowed
                           transition-all duration-150">
                    <svg x-show="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span x-text="loading ? 'Verifying...' : 'Verify Code'"></span>
                </button>

                {{-- Request a new code --}}
                <a href="{{ route('telegram.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3
                          text-sm font-semibold text-slate-400 ring-1 ring-slate-600/50
                          bg-slate-700/40 hover:bg-slate-700 hover:text-white
                          transition-colors duration-150">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    Request New Code
                </a>
            </div>
        </form>
    </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- STEP 3: Connected — Account Info + Channel Management                 --}}
    {{-- Shows when: status = connected                                        --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    @if($currentStep === 3 && $session)
    <div class="space-y-6">

        {{-- ── Connected Account Card ──────────────────────────────────────── --}}
        <div class="rounded-2xl border border-emerald-500/30 bg-slate-800/50 p-6">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-4">
                    {{-- Telegram Avatar Placeholder --}}
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl
                                bg-gradient-to-br from-blue-500 to-indigo-600 text-xl font-bold text-white shadow-lg">
                        {{ strtoupper(substr($session->telegram_first_name ?? 'T', 0, 1)) }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-white">
                                {{ $session->display_name }}
                            </h3>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/20 px-2 py-0.5 text-xs font-semibold text-emerald-400 ring-1 ring-inset ring-emerald-500/30">
                                <svg class="h-1.5 w-1.5 fill-emerald-400" viewBox="0 0 6 6"><circle cx="3" cy="3" r="3"/></svg>
                                Connected
                            </span>
                        </div>
                        @if($session->telegram_user_id)
                            <p class="mt-0.5 text-xs text-slate-400">
                                Telegram ID: {{ $session->telegram_user_id }}
                            </p>
                        @endif
                        @if($session->connected_at)
                            <p class="mt-0.5 text-xs text-slate-500">
                                Connected {{ $session->connected_at->diffForHumans() }}
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Disconnect Button --}}
                <form action="{{ route('telegram.disconnect') }}" method="POST"
                      x-data
                      @submit.prevent="if(confirm('Disconnect your Telegram account? This will stop all signal monitoring.')) $el.submit()">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold
                                   text-red-400 ring-1 ring-red-500/30 bg-red-500/10
                                   hover:bg-red-500/20 transition-colors duration-150">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        Disconnect
                    </button>
                </form>
            </div>
        </div>

        {{-- ── Signal Channels Section ─────────────────────────────────────── --}}
        <div>
            <div class="mb-5 flex items-center gap-3">
                <h2 class="text-lg font-semibold text-white">Signal Channels</h2>
                <div class="h-px flex-1 bg-slate-700/50"></div>
                <span class="text-xs text-slate-500">
                    {{ $channels->count() }} channel{{ $channels->count() !== 1 ? 's' : '' }} found
                </span>
            </div>

            @if($channels->isEmpty())
                {{-- No channels yet --}}
                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed
                            border-slate-600/50 bg-slate-800/20 py-14 px-6 text-center">
                    <svg class="h-10 w-10 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                    </svg>
                    <h3 class="mt-4 text-sm font-semibold text-slate-400">No channels discovered yet</h3>
                    <p class="mt-2 max-w-sm text-xs text-slate-500 leading-relaxed">
                        The Python service is scanning your Telegram channels.
                        This may take a moment. Channels will appear here once discovered.
                        Refresh this page to check the status.
                    </p>
                    <a href="{{ route('telegram.index') }}"
                       class="mt-4 inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-semibold
                              text-slate-300 ring-1 ring-slate-600/50 bg-slate-700/40
                              hover:bg-slate-700 transition-colors duration-150">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        Refresh
                    </a>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($channels as $channel)
                    <div class="group rounded-2xl border transition-all duration-200
                                {{ $channel->is_active
                                    ? 'border-indigo-500/40 bg-indigo-950/20'
                                    : 'border-slate-700/60 bg-slate-800/50' }}">
                        <div class="p-5">
                            <div class="flex items-start gap-4">

                                {{-- Channel Icon --}}
                                <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl
                                            {{ $channel->is_active
                                                ? 'bg-indigo-600/30 border border-indigo-500/40'
                                                : 'bg-slate-700/50 border border-slate-600/50' }}">
                                    @if($channel->channel_type === 'channel')
                                        <svg class="h-5 w-5 {{ $channel->is_active ? 'text-indigo-400' : 'text-slate-500' }}"
                                             viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.447 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.12L7.14 14.125l-2.95-.924c-.64-.203-.657-.64.135-.954l11.57-4.461c.537-.194 1.006.131.999.435z"/>
                                        </svg>
                                    @else
                                        <svg class="h-5 w-5 {{ $channel->is_active ? 'text-indigo-400' : 'text-slate-500' }}"
                                             fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                        </svg>
                                    @endif
                                </div>

                                {{-- Channel Info --}}
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-sm font-bold text-white truncate">
                                            {{ $channel->channel_title }}
                                        </h3>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs
                                                     bg-slate-700/50 text-slate-400 ring-1 ring-slate-600/40">
                                            {{ $channel->type_label }}
                                        </span>
                                        @if($channel->is_active)
                                            <span class="inline-flex items-center gap-1 rounded-full
                                                         bg-indigo-500/20 px-2 py-0.5 text-xs font-semibold
                                                         text-indigo-300 ring-1 ring-inset ring-indigo-500/30">
                                                <svg class="h-1.5 w-1.5 fill-indigo-400" viewBox="0 0 6 6"><circle cx="3" cy="3" r="3"/></svg>
                                                Monitoring
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-1 flex items-center gap-3 text-xs text-slate-500">
                                        @if($channel->channel_username)
                                            <a href="{{ $channel->public_url }}"
                                               target="_blank"
                                               class="hover:text-slate-300 transition-colors">
                                                @{{ $channel->channel_username }}
                                            </a>
                                        @endif
                                        @if($channel->member_count)
                                            <span>{{ number_format($channel->member_count) }} members</span>
                                        @endif
                                        @if($channel->signals_received_count > 0)
                                            <span class="text-indigo-400">
                                                {{ number_format($channel->signals_received_count) }} signals
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Strategy Selector --}}
                                    @if($channel->is_active)
                                    <div class="mt-3">
                                        <form action="{{ route('telegram.channels.strategy', $channel->id) }}"
                                              method="POST"
                                              class="flex items-center gap-2"
                                              x-data="{ changed: false }"
                                              @change="changed = true">
                                            @csrf
                                            @method('PUT')
                                            <label class="text-xs text-slate-500 flex-shrink-0">Strategy:</label>
                                            <select
                                                name="strategy_identifier"
                                                @change="$el.form.submit()"
                                                class="flex-1 rounded-lg border border-slate-600/50 bg-slate-900/80
                                                       px-3 py-1.5 text-xs text-white
                                                       focus:border-indigo-500 focus:outline-none
                                                       transition-colors duration-150"
                                            >
                                                <option value="">— Select signal strategy —</option>
                                                @foreach($strategies as $strategy)
                                                    <option value="{{ $strategy['identifier'] }}"
                                                            {{ $channel->strategy_identifier === $strategy['identifier'] ? 'selected' : '' }}>
                                                        {{ $strategy['display_name'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </div>
                                    @endif
                                </div>

                                {{-- Toggle Switch --}}
                                <form action="{{ route('telegram.channels.toggle', $channel->id) }}"
                                      method="POST"
                                      class="flex-shrink-0">
                                    @csrf
                                    <button
                                        type="submit"
                                        title="{{ $channel->is_active ? 'Stop monitoring' : 'Start monitoring' }}"
                                        class="relative inline-flex h-6 w-11 items-center rounded-full
                                               transition-colors duration-200 focus:outline-none
                                               {{ $channel->is_active ? 'bg-indigo-600' : 'bg-slate-600' }}"
                                    >
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white
                                                     shadow transition-transform duration-200
                                                     {{ $channel->is_active ? 'translate-x-6' : 'translate-x-1' }}">
                                        </span>
                                    </button>
                                </form>
                            </div>

                            {{-- Last message time --}}
                            @if($channel->last_message_at)
                                <p class="mt-3 text-xs text-slate-600">
                                    Last message: {{ $channel->last_message_at->diffForHumans() }}
                                </p>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Channel Summary --}}
                <div class="mt-4 rounded-xl border border-slate-700/30 bg-slate-900/30 px-4 py-3">
                    <div class="flex items-center justify-between text-xs text-slate-400">
                        <span>
                            <span class="font-semibold text-white">
                                {{ $channels->where('is_active', true)->count() }}
                            </span>
                            of {{ $channels->count() }} channels monitoring
                        </span>
                        <span>
                            Total signals received:
                            <span class="font-semibold text-indigo-400">
                                {{ number_format($channels->sum('signals_received_count')) }}
                            </span>
                        </span>
                    </div>
                </div>
            @endif
        </div>

        {{-- ── How It Works ─────────────────────────────────────────────────── --}}
        <div class="rounded-xl border border-slate-700/30 bg-slate-800/30 p-5">
            <h3 class="mb-4 text-sm font-semibold text-slate-300">How Signal Monitoring Works</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="flex items-start gap-3">
                    <div class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-lg bg-blue-600/20 border border-blue-500/20">
                        <span class="text-xs font-bold text-blue-400">1</span>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Python Telethon listens to your activated channels 24/7 on the VPS.
                    </p>
                </div>
                <div class="flex items-start gap-3">
                    <div class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-lg bg-indigo-600/20 border border-indigo-500/20">
                        <span class="text-xs font-bold text-indigo-400">2</span>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        When a signal arrives, Python parses it using the assigned strategy and writes to Redis.
                    </p>
                </div>
                <div class="flex items-start gap-3">
                    <div class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-lg bg-emerald-600/20 border border-emerald-500/20">
                        <span class="text-xs font-bold text-emerald-400">3</span>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Laravel dispatches the signal to the Playwright service which executes the trade on your broker.
                    </p>
                </div>
            </div>
        </div>
    </div>
    @endif

</div>

@push('scripts')
<script>
    function telegramWizard(currentStep) {
        return {
            step: currentStep,

            init() {
                // Phase 8: Add polling for status updates when in step 2
                // so the page auto-advances when Python confirms the connection
                if (this.step === 2) {
                    this.pollForStatusUpdate();
                }
            },

            pollForStatusUpdate() {
                // Poll every 5 seconds to check if Python has confirmed the auth
                // In Phase 8, this will call /api/telegram/status and auto-reload
                const interval = setInterval(() => {
                    // Future: fetch('/api/telegram/status')
                    //   .then(r => r.json())
                    //   .then(data => {
                    //       if (data.step !== 2) window.location.reload();
                    //   });
                }, 5000);

                // Stop polling after 2 minutes (OTP timeout)
                setTimeout(() => clearInterval(interval), 120_000);
            }
        };
    }
</script>
@endpush

@endsection
