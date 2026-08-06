{{--
    Trading Accounts — Create / Edit Form
    Brand-Aligned Dark Mode UI | AlpineJS
    * Refactored for CDP Direct Login (No local credentials stored)
--}}

@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto space-y-8" x-data="accountForm()">

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('trading-accounts.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-400 hover:text-brand-400 transition-colors">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" /></svg>
            Trading Accounts
        </a>
        <span class="text-gray-600">/</span>
        <h1 class="text-xl font-bold text-white tracking-tight">{{ $title }}</h1>
    </div>

    {{-- Validation Errors --}}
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

    {{-- Main Update Form --}}
    <form action="{{ $isCreate ? route('trading-accounts.store') : route('trading-accounts.update', $account->id) }}" method="POST" class="space-y-6">
        @csrf
        @if(!$isCreate) @method('PUT') @endif

        <div class="rounded-2xl border border-gray-700/60 bg-gray-800/40 p-6 space-y-5 backdrop-blur-md shadow-lg shadow-black/20">
            <div>
                <h2 class="text-base font-semibold text-white">Account Information</h2>
                <p class="mt-1 text-xs text-slate-400">Basic details for identifying this account within the Smart Trading Engine.</p>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-slate-300 mb-1.5">Account Name <span class="text-brand-400">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $account?->name) }}" required class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors duration-200" />
            </div>

            @if($isCreate)
            <div>
                <label for="broker_identifier" class="block text-sm font-medium text-slate-300 mb-1.5">Broker <span class="text-brand-400">*</span></label>
                <select id="broker_identifier" name="broker_identifier" required x-model="selectedBroker" @change="onBrokerChange" class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors duration-200">
                    <option value="">— Select a broker —</option>
                    @foreach($brokers as $broker)
                        <option value="{{ $broker['identifier'] }}" {{ old('broker_identifier') === $broker['identifier'] ? 'selected' : '' }}>
                            {{ $broker['display_name'] }} @if($broker['is_simulated']) (Simulator) @endif
                        </option>
                    @endforeach
                </select>
            </div>
            @else
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Broker</label>
                <div class="flex items-center gap-3 rounded-xl border border-gray-700/50 bg-gray-900/40 px-4 py-2.5">
                    <span class="text-sm font-medium text-white">{{ $account->broker_display_name }}</span>
                    <span class="inline-flex items-center rounded-md px-2 py-1 text-[10px] font-semibold uppercase tracking-wider bg-gray-800 text-slate-400 ring-1 ring-gray-600/50">{{ $account->broker_identifier }}</span>
                    <span class="ml-auto text-xs text-slate-500 flex items-center gap-1">Locked</span>
                </div>
                <input type="hidden" name="broker_identifier" value="{{ $account->broker_identifier }}">
            </div>
            @endif

            @if($isCreate)
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Account Type <span class="text-brand-400">*</span></label>
                <div class="grid grid-cols-2 gap-4">
                    @foreach(\App\Enums\AccountType::cases() as $type)
                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition-all duration-200 {{ old('account_type', $account?->account_type->value) === $type->value ? ($type->value === 'live' ? 'border-red-500/50 bg-red-500/10' : 'border-brand-500/50 bg-brand-500/10') : 'border-gray-600/50 bg-gray-900/30' }}">
                        <input type="radio" name="account_type" value="{{ $type->value }}" {{ old('account_type', $account?->account_type->value) === $type->value ? 'checked' : '' }} class="mt-0.5 h-4 w-4 border-gray-600 text-brand-500 focus:ring-brand-500 bg-gray-800">
                        <div>
                            <p class="text-sm font-bold text-white">{{ $type->label() }}</p>
                            <p class="mt-1 text-xs text-slate-400 leading-relaxed">{{ $type->warningMessage() }}</p>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>
            @else
            <input type="hidden" name="account_type" value="{{ $account->account_type->value }}">
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4">
                <p class="text-xs text-brand-300">💡 Tip: Switch between Demo and Live instantly from the Trading Accounts dashboard.</p>
            </div>
            @endif

            <div>
                <label for="currency" class="block text-sm font-medium text-slate-300 mb-1.5">Account Currency <span class="text-brand-400">*</span></label>
                <select id="currency" name="currency" class="block w-full rounded-xl border border-gray-600/60 bg-gray-900/50 px-4 py-2.5 text-sm text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none transition-colors duration-200">
                    @foreach(['USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)', 'GBP' => 'British Pound (GBP)'] as $code => $label)
                        <option value="{{ $code }}" {{ old('currency', $account?->currency ?? 'USD') === $code ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Form Actions (With Delete button on left, Save on right) --}}
        <div class="flex items-center justify-between pt-2">

            {{-- Left side: Delete Button (Only visible on Edit) --}}
            <div>
                @if(!$isCreate)
                    <button type="button" onclick="if(confirm('Are you absolutely sure you want to delete this trading account? This action cannot be undone.')) document.getElementById('delete-account-form').submit();"
                            class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-red-400 ring-1 ring-red-500/30 bg-red-500/10 hover:bg-red-500 hover:text-white transition-all duration-200">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                        Delete Account
                    </button>
                @endif
            </div>

            {{-- Right side: Cancel and Save Buttons --}}
            <div class="flex items-center gap-3">
                <a href="{{ route('trading-accounts.index') }}" class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-300 ring-1 ring-gray-600/50 bg-gray-700/40 hover:bg-gray-600 hover:text-white transition-all duration-200">Cancel</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-sm font-semibold text-white shadow-md hover:bg-brand-400 transition-all duration-200">
                    <span x-text="isSimulator ? 'Save Simulator Settings' : 'Save Details'"></span>
                </button>
            </div>
        </div>
    </form>

    {{-- Hidden Delete Form (For secure deletion outside the main form) --}}
    @if(!$isCreate)
        <form id="delete-account-form" action="{{ route('trading-accounts.destroy', $account->id) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif

</div>

@push('scripts')
<script>
    function accountForm() {
        return {
            selectedBroker: '{{ old('broker_identifier', $account?->broker_identifier ?? '') }}',
            get isSimulator() { return this.selectedBroker === 'simulator'; },
            get isLiveAccount() { return document.querySelector('input[name="account_type"]:checked')?.value === 'live' && !this.isSimulator; },
            onBrokerChange() {
                this.$nextTick(() => {
                    if(this.isSimulator) {
                        const demoRadio = document.querySelector('input[value="demo"]');
                        if(demoRadio) demoRadio.checked = true;
                    }
                });
            }
        };
    }
</script>
@endpush
@endsection
