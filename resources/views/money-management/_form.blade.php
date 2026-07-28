{{-- resources/views/money-management/_form.blade.php --}}
{{--
    Props (passed via @include):
        $formSetting     – MoneyManagementSetting|null  (null = create new)
        $strategies      – array<string, string>         (from StakingStrategy::forSelect())
        $tradingAccounts – Collection<TradingAccount>
--}}

<form
    method="POST"
    action="{{ route('money-management.store') }}"
    x-data="strategyForm('{{ $formSetting?->strategy_type?->value ?? 'FLAT' }}')"
>
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

        {{-- Trading Account --}}
        <div class="xl:col-span-1">
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Trading Account <span class="text-red-500">*</span>
            </label>
            <select
                name="trading_account_id"
                required
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white focus:border-indigo-500
                       focus:outline-none focus:ring-1 focus:ring-indigo-500"
            >
                <option value="">— Select account —</option>
                @foreach ($tradingAccounts as $account)
                    <option
                        value="{{ $account->id }}"
                        @selected($formSetting?->trading_account_id === $account->id)
                    >
                        {{ $account->name }}
                        @if ($account->broker_name)
                            ({{ $account->broker_name }})
                        @endif
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Strategy Type --}}
        <div class="xl:col-span-1">
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Staking Strategy <span class="text-red-500">*</span>
            </label>
            <select
                name="strategy_type"
                x-model="strategy"
                required
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white focus:border-indigo-500
                       focus:outline-none focus:ring-1 focus:ring-indigo-500"
            >
                @foreach ($strategies as $value => $label)
                    <option value="{{ $value }}"
                        @selected($formSetting?->strategy_type?->value === $value)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            {{-- Dynamic description --}}
            <p class="mt-1.5 text-xs text-gray-500"
               x-text="descriptions[strategy]"></p>
        </div>

        {{-- Base Stake --}}
        <div>
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Base Stake Amount ($) <span class="text-red-500">*</span>
            </label>
            <input
                type="number"
                name="base_stake_amount"
                value="{{ old('base_stake_amount', $formSetting?->base_stake_amount) }}"
                min="0.01"
                step="0.01"
                required
                placeholder="e.g. 10.00"
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white placeholder-gray-500
                       focus:border-indigo-500 focus:outline-none
                       focus:ring-1 focus:ring-indigo-500"
            />
        </div>

        {{-- Max Stake --}}
        <div>
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Maximum Stake Amount ($) <span class="text-red-500">*</span>
            </label>
            <input
                type="number"
                name="max_stake_amount"
                value="{{ old('max_stake_amount', $formSetting?->max_stake_amount) }}"
                min="0.01"
                step="0.01"
                required
                placeholder="e.g. 200.00"
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white placeholder-gray-500
                       focus:border-indigo-500 focus:outline-none
                       focus:ring-1 focus:ring-indigo-500"
            />
            <p class="mt-1 text-xs text-gray-500">Stake will never exceed this cap.</p>
        </div>

        {{-- Martingale Multiplier (conditional) --}}
        <div x-show="strategy === 'MARTINGALE'" x-transition>
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Martingale Multiplier <span class="text-red-500">*</span>
            </label>
            <input
                type="number"
                name="martingale_multiplier"
                value="{{ old('martingale_multiplier', $formSetting?->martingale_multiplier) }}"
                min="1.01"
                max="10"
                step="0.01"
                :required="strategy === 'MARTINGALE'"
                placeholder="e.g. 2.00"
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white placeholder-gray-500
                       focus:border-orange-500 focus:outline-none
                       focus:ring-1 focus:ring-orange-500"
            />
            <p class="mt-1 text-xs text-orange-400/70">
                ⚠ Values above 2× escalate risk rapidly.
            </p>
        </div>

        {{-- Compound Percentage (conditional) --}}
        <div x-show="strategy === 'COMPOUND'" x-transition>
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Compound Percentage (%) <span class="text-red-500">*</span>
            </label>
            <input
                type="number"
                name="compound_percentage"
                value="{{ old('compound_percentage', $formSetting?->compound_percentage) }}"
                min="0.01"
                max="100"
                step="0.01"
                :required="strategy === 'COMPOUND'"
                placeholder="e.g. 2.50"
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white placeholder-gray-500
                       focus:border-emerald-500 focus:outline-none
                       focus:ring-1 focus:ring-emerald-500"
            />
            <p class="mt-1 text-xs text-emerald-400/70">
                Stake = this % of your current balance.
            </p>
        </div>

    </div>

    {{-- Submit --}}
    <div class="mt-6 flex items-center gap-3">
        <button
            type="submit"
            class="inline-flex items-center gap-2 rounded-lg
                   bg-indigo-600 px-5 py-2 text-sm font-semibold
                   text-white hover:bg-indigo-500 focus:outline-none
                   focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2
                   focus:ring-offset-gray-900 transition-colors"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M5 13l4 4L19 7"/>
            </svg>
            {{ $formSetting ? 'Update Settings' : 'Save Settings' }}
        </button>

        @if ($formSetting)
            <span class="text-xs text-gray-500">
                Saving will immediately update Python's trade sizing.
            </span>
        @endif
    </div>
</form>

<script>
function strategyForm(initial) {
    return {
        strategy: initial,
        descriptions: {
            FLAT:       '{{ \App\Enums\StakingStrategy::FLAT->description() }}',
            MARTINGALE: '{{ \App\Enums\StakingStrategy::MARTINGALE->description() }}',
            COMPOUND:   '{{ \App\Enums\StakingStrategy::COMPOUND->description() }}',
        },
    };
}
</script>
