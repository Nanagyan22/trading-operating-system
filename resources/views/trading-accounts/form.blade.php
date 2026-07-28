{{--
    Trading Accounts — Create / Edit Form
    Brand-Aligned Dark Mode UI | AlpineJS
--}}

@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto space-y-8"
     x-data="accountForm()">

    {{-- ── Breadcrumb / Header ─────────────────────────────────────────────── --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('trading-accounts.index') }}"
           class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-400 hover:text-brand-400 transition-colors">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Trading Accounts
        </a>
        <span class="text-gray-600">/</span>
        <h1 class="text-xl font-bold text-white tracking-tight">{{ $title }}</h1>
    </div>

    {{-- ── Validation Errors ───────────────────────────────────────────────── --}}
    @if($errors->any())
        <div class="rounded-xl border border-red-500/30 bg-red-500/10 p-4 backdrop-blur-md">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <div>
                    <p class="text-sm font-semibold text-red-300">Please correct the following errors:</p>
                    <ul class="mt-2 list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li class="text-xs text-red-400">{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 backdrop-blur-md">
            <p class="text-sm font-medium text-red-300">{{ session('error') }}</p>
        </div>
    @endif

    {{-- ── Form ───────────────────────────────────────────────────────────── --}}
    <form
        action="{{ $isCreate ? route('trading-accounts.store') : route('trading-accounts.update', $account->id) }}"
        method="POST"
        class="space-y-6"
    >
        @csrf
        @if(!$isCreate)
            @method('PUT')
        @endif

        {{-- ── Section 1: Basic Information ─────────────────────────────── --}}
        <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 p-6 space-y-5 backdrop-blur-md shadow-lg shadow-black/20">
            <div>
                <h2 class="text-base font-semibold text-white">Account Information</h2>
                <p class="mt-1 text-xs text-slate-400">Basic details for identifying this account within the Smart Trading Engine.</p>
            </div>

            {{-- Account Name --}}
            <div>
                <label for="name" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Account Name <span class="text-brand-400">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $account?->name) }}"
                    placeholder="e.g., Pocket Option Master"
                    required
                    maxlength="120"
                    class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50
                           px-4 py-2.5 text-sm text-white placeholder-slate-500
                           focus:border-brand-500 focus:ring-1 focus:ring-brand-500
                           focus:outline-none transition-colors duration-200
                           @error('name') border-red-500/60 bg-red-500/5 @enderror"
                />
                @error('name')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Broker Selection (create only) --}}
            @if($isCreate)
            <div>
                <label for="broker_identifier" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Broker <span class="text-brand-400">*</span>
                </label>
                <select
                    id="broker_identifier"
                    name="broker_identifier"
                    required
                    x-model="selectedBroker"
                    @change="onBrokerChange"
                    class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50
                           px-4 py-2.5 text-sm text-white
                           focus:border-brand-500 focus:ring-1 focus:ring-brand-500
                           focus:outline-none transition-colors duration-200
                           @error('broker_identifier') border-red-500/60 @enderror"
                >
                    <option value="">— Select a broker —</option>
                    @foreach($brokers as $broker)
                        <option
                            value="{{ $broker['identifier'] }}"
                            {{ old('broker_identifier') === $broker['identifier'] ? 'selected' : '' }}
                        >
                            {{ $broker['display_name'] }}
                            @if($broker['is_simulated']) (Simulator) @endif
                        </option>
                    @endforeach
                </select>
                @error('broker_identifier')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-slate-500">
                    The broker cannot be changed after account creation.
                </p>
            </div>
            @else
            {{-- Show broker as read-only on edit --}}
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Broker</label>
                <div class="flex items-center gap-3 rounded-xl border border-gray-700/50 bg-gray-900/40 px-4 py-2.5">
                    <span class="text-sm font-medium text-white">{{ $account->broker_display_name }}</span>
                    <span class="inline-flex items-center rounded-md px-2 py-1 text-[10px] font-semibold uppercase tracking-wider
                                 bg-gray-800 text-slate-400 ring-1 ring-gray-600/50">
                        {{ $account->broker_identifier }}
                    </span>
                    <span class="ml-auto text-xs text-slate-500 flex items-center gap-1">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" /></svg>
                        Locked
                    </span>
                </div>
                <input type="hidden" name="broker_identifier" value="{{ $account->broker_identifier }}">
            </div>
            @endif

            {{-- Account Type --}}
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">
                    Account Type <span class="text-brand-400">*</span>
                </label>
                <div class="grid grid-cols-2 gap-4">
                    @foreach(\App\Enums\AccountType::cases() as $type)
                    <label
                        class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition-all duration-200
                               {{ old('account_type', $account?->account_type->value) === $type->value
                                   ? ($type->value === 'live'
                                       ? 'border-red-500/50 bg-red-500/10 shadow-[inset_0_0_15px_rgba(239,68,68,0.1)]'
                                       : 'border-brand-500/50 bg-brand-500/10 shadow-[inset_0_0_15px_rgba(14,165,233,0.1)]')
                                   : 'border-gray-600/50 bg-gray-900/30 hover:border-gray-500/70 hover:bg-gray-800/50' }}"
                    >
                        <input
                            type="radio"
                            name="account_type"
                            value="{{ $type->value }}"
                            {{ old('account_type', $account?->account_type->value) === $type->value ? 'checked' : '' }}
                            class="mt-0.5 h-4 w-4 border-gray-600 text-brand-500 focus:ring-brand-500 bg-gray-800"
                        >
                        <div>
                            <p class="text-sm font-bold text-white">{{ $type->label() }}</p>
                            <p class="mt-1 text-xs text-slate-400 leading-relaxed">{{ $type->warningMessage() }}</p>
                        </div>
                    </label>
                    @endforeach
                </div>
                @error('account_type')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Currency --}}
            <div>
                <label for="currency" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Account Currency <span class="text-brand-400">*</span>
                </label>
                <select
                    id="currency"
                    name="currency"
                    class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50
                           px-4 py-2.5 text-sm text-white
                           focus:border-brand-500 focus:ring-1 focus:ring-brand-500
                           focus:outline-none transition-colors duration-200
                           @error('currency') border-red-500/60 @enderror"
                >
                    @foreach(['USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)', 'GBP' => 'British Pound (GBP)', 'BTC' => 'Bitcoin (BTC)', 'ETH' => 'Ethereum (ETH)'] as $code => $label)
                        <option value="{{ $code }}" {{ old('currency', $account?->currency ?? 'USD') === $code ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('currency')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Notes --}}
            <div>
                <label for="notes" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Notes <span class="text-slate-500 font-normal text-xs">(optional)</span>
                </label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    maxlength="500"
                    placeholder="Strategy notes or descriptions for this account..."
                    class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50
                           px-4 py-2.5 text-sm text-white placeholder-slate-500 resize-none
                           focus:border-brand-500 focus:ring-1 focus:ring-brand-500
                           focus:outline-none transition-colors duration-200"
                >{{ old('notes', $account?->notes) }}</textarea>
            </div>
        </div>

        {{-- ── Section 2: Credentials ─────────────────────────────────────── --}}
        <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 p-6 space-y-5 backdrop-blur-md shadow-lg shadow-black/20">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-white">Broker Credentials</h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Encrypted with AES-256 before secure storage.
                        @if(!$isCreate)
                            Leave fields blank to keep your current credentials active.
                        @endif
                    </p>
                </div>
                <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-brand-500/10 border border-brand-500/30">
                    <svg class="h-5 w-5 text-brand-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                </div>
            </div>

            {{-- Simulator — no credentials needed --}}
            <div x-show="isSimulator" x-cloak
                 class="rounded-xl border border-profit/30 bg-profit/10 p-4">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 text-profit" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-sm font-medium text-profit">
                        The Training Simulator requires no credentials. The Smart Trading Engine will activate it instantly.
                    </p>
                </div>
            </div>

            {{-- Real broker credential fields --}}
            <div x-show="!isSimulator" class="space-y-5">

                {{-- Email & Password --}}
                <div x-show="showEmailPassword" class="space-y-4">
                    <div>
                        <label for="cred_email" class="block text-sm font-medium text-slate-300 mb-1.5">
                            Broker Login Email
                        </label>
                        <input
                            type="email"
                            id="cred_email"
                            name="credentials[email]"
                            value="{{ old('credentials.email') }}"
                            placeholder="trading@email.com"
                            autocomplete="off"
                            class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50
                                   px-4 py-2.5 text-sm text-white placeholder-slate-500
                                   focus:border-brand-500 focus:ring-1 focus:ring-brand-500
                                   focus:outline-none transition-colors duration-200
                                   @error('credentials.email') border-red-500/60 @enderror"
                        />
                        @error('credentials.email')
                            <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ showPassword: false }">
                        <label for="cred_password" class="block text-sm font-medium text-slate-300 mb-1.5">
                            Broker Login Password
                            @if(!$isCreate)
                                <span class="text-brand-400/80 font-normal text-xs ml-1">(Leave blank to keep unchanged)</span>
                            @endif
                        </label>
                        <div class="relative">
                            <input
                                :type="showPassword ? 'text' : 'password'"
                                id="cred_password"
                                name="credentials[password]"
                                placeholder="{{ $isCreate ? 'Enter secure password' : '••••••••••••' }}"
                                autocomplete="new-password"
                                class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50
                                       px-4 py-2.5 pr-12 text-sm text-white placeholder-slate-500
                                       focus:border-brand-500 focus:ring-1 focus:ring-brand-500
                                       focus:outline-none transition-colors duration-200
                                       @error('credentials.password') border-red-500/60 @enderror"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white transition-colors">
                                <svg x-show="!showPassword" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                        @error('credentials.password')
                            <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Optional: Session Token / SSID --}}
                <div x-show="showSsid">
                    <label for="cred_ssid" class="block text-sm font-medium text-slate-300 mb-1.5">
                        Session Token / SSID
                        <span class="text-brand-400/70 font-normal text-xs ml-1">(Advanced / Optional)</span>
                    </label>
                    <textarea
                        id="cred_ssid"
                        name="credentials[ssid]"
                        rows="2"
                        placeholder="Paste your API session token here if utilizing direct socket bypass..."
                        class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50
                               px-4 py-2.5 text-sm text-white placeholder-slate-500 resize-none
                               focus:border-brand-500 focus:ring-1 focus:ring-brand-500
                               focus:outline-none transition-colors duration-200"
                    >{{ old('credentials.ssid') }}</textarea>
                    <p class="mt-1.5 text-xs text-slate-500">
                        If provided, the Smart Engine will bypass traditional email login and connect instantly.
                    </p>
                </div>

                {{-- Verification Notice --}}
                <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4">
                    <div class="flex items-start gap-3">
                        <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-amber-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                        <div>
                            <p class="text-sm font-semibold text-amber-300">Background Engine Verification</p>
                            <p class="mt-1 text-xs text-amber-400/80 leading-relaxed">
                                After saving, the Smart Trading Engine will securely authenticate and verify the connection.
                                Account status and balances will automatically sync to your dashboard shortly after.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Section 3: Live Account Warning ───────────────────────────── --}}
        <div class="rounded-2xl border border-red-500/30 bg-red-900/30 p-5 backdrop-blur-md"
             x-show="isLiveAccount" x-cloak>
            <div class="flex items-start gap-4">
                <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-red-500/20 border border-red-500/30">
                    <svg class="h-5 w-5 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="pt-1">
                    <p class="text-sm font-bold text-red-400">Live Account Mode Enabled</p>
                    <p class="mt-1 text-xs text-red-300/80 leading-relaxed">
                        The Engine will execute trades using <strong>real capital</strong>. Market losses are irreversible.
                        Ensure your selected AI strategy has been rigorously backtested before proceeding.
                    </p>
                </div>
            </div>
        </div>

        {{-- ── Form Actions ────────────────────────────────────────────────── --}}
        <div class="flex items-center justify-between gap-4 pt-2">
            <a href="{{ route('trading-accounts.index') }}"
               class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold
                      text-slate-300 ring-1 ring-gray-600/50 bg-gray-700/40
                      hover:bg-gray-600 hover:text-white transition-all duration-200 backdrop-blur-sm">
                Cancel
            </a>

            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5
                       text-sm font-semibold text-white shadow-md shadow-brand-500/20 hover:bg-brand-400
                       focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2
                       focus-visible:outline-brand-500 hover:scale-105 transition-all duration-200">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.75V16.5L12 14.25 7.5 16.5V3.75m9 0H18A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6A2.25 2.25 0 016 3.75h1.5m9 0h-9" />
                </svg>
                {{ $isCreate ? 'Authorize & Create' : 'Save Secure Configuration' }}
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    function accountForm() {
        return {
            brokerConfig: {!! json_encode(
                collect(config('brokers.integrations', []))
                    ->map(fn($b, $k) => array_merge($b, ['identifier' => $k]))
                    ->keyBy('identifier')
                    ->toArray()
            ) !!},

            selectedBroker: '{{ old('broker_identifier', $account?->broker_identifier ?? '') }}',

            get isSimulator() {
                return this.selectedBroker === 'simulator';
            },

            get isLiveAccount() {
                const type = document.querySelector('input[name="account_type"]:checked')?.value;
                return type === 'live' && !this.isSimulator;
            },

            get showEmailPassword() {
                if (!this.selectedBroker) return false;
                return ['pocket_option', 'quotex'].includes(this.selectedBroker);
            },

            get showSsid() {
                return ['pocket_option', 'quotex'].includes(this.selectedBroker);
            },

            get showAccountId() {
                return this.selectedBroker && !this.isSimulator;
            },

            onBrokerChange() {
                this.$nextTick(() => {
                    if(this.isSimulator) {
                        const demoRadio = document.querySelector('input[value="demo"]');
                        if(demoRadio) demoRadio.checked = true;
                    }
                });
            },

            init() {
                document.querySelectorAll('input[name="account_type"]').forEach(el => {
                    el.addEventListener('change', () => this.$nextTick(() => {}));
                });
            }
        };
    }
</script>
@endpush

@endsection
