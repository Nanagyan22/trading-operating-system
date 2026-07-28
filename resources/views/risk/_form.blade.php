{{-- resources/views/risk/_form.blade.php --}}
{{--
    Props:
        $accountId       – int|null       (null = creating new)
        $summary         – array|null     (current settings summary, null = new)
        $tradingAccounts – Collection<TradingAccount>
--}}

<form
    method="POST"
    action="{{ route('risk.store') }}"
>
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">

        {{-- Trading Account --}}
        <div class="xl:col-span-1">
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Trading Account <span class="text-red-500">*</span>
            </label>
            <select
                name="trading_account_id"
                required
                @if ($accountId !== null) disabled @endif
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white focus:border-indigo-500
                       focus:outline-none focus:ring-1 focus:ring-indigo-500
                       disabled:opacity-60 disabled:cursor-not-allowed"
            >
                <option value="">— Select account —</option>
                @foreach ($tradingAccounts as $account)
                    <option
                        value="{{ $account->id }}"
                        @selected($accountId === $account->id)
                    >
                        {{ $account->name }}
                        @if ($account->broker_name)
                            ({{ $account->broker_name }})
                        @endif
                    </option>
                @endforeach
            </select>

            {{-- Hidden field to submit the account ID when select is disabled --}}
            @if ($accountId !== null)
                <input type="hidden" name="trading_account_id" value="{{ $accountId }}"/>
            @endif
        </div>

        {{-- Max Daily Loss --}}
        <div>
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Max Daily Loss ($)
                <span class="text-gray-600 font-normal">(0 = disabled)</span>
            </label>
            <input
                type="number"
                name="max_daily_loss"
                value="{{ old('max_daily_loss', $summary['max_daily_loss'] ?? 0) }}"
                min="0"
                step="0.01"
                required
                placeholder="e.g. 100.00"
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white placeholder-gray-500
                       focus:border-red-500 focus:outline-none
                       focus:ring-1 focus:ring-red-500"
            />
            <p class="mt-1 text-xs text-gray-500">
                Python halts trading when today's losses reach this amount.
            </p>
        </div>

        {{-- Max Daily Trades --}}
        <div>
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Max Daily Trades
                <span class="text-gray-600 font-normal">(0 = disabled)</span>
            </label>
            <input
                type="number"
                name="max_daily_trades"
                value="{{ old('max_daily_trades', $summary['max_daily_trades'] ?? 0) }}"
                min="0"
                step="1"
                required
                placeholder="e.g. 10"
                class="w-full rounded-lg border border-gray-600 bg-gray-700/50
                       px-3 py-2 text-sm text-white placeholder-gray-500
                       focus:border-yellow-500 focus:outline-none
                       focus:ring-1 focus:ring-yellow-500"
            />
            <p class="mt-1 text-xs text-gray-500">
                No new trades are opened once this count is reached today.
            </p>
        </div>

        {{-- Stop on Breach Toggle --}}
        <div class="flex flex-col justify-start">
            <label class="block text-xs font-medium text-gray-400 mb-1.5">
                Halt Trading on Breach
            </label>
            <label class="relative inline-flex items-center cursor-pointer mt-1">
                <input
                    type="checkbox"
                    name="stop_trading_on_breach"
                    value="1"
                    class="sr-only peer"
                    @checked(old('stop_trading_on_breach',
                        $summary['stop_on_breach'] ?? true))
                />
                <div class="w-11 h-6 bg-gray-600 peer-focus:ring-2
                            peer-focus:ring-indigo-500 rounded-full peer
                            peer-checked:after:translate-x-full
                            peer-checked:after:border-white
                            after:content-[''] after:absolute after:top-[2px]
                            after:left-[2px] after:bg-white after:rounded-full
                            after:h-5 after:w-5 after:transition-all
                            peer-checked:bg-indigo-600">
                </div>
                <span class="ml-3 text-sm text-gray-300">
                    Auto-halt
                </span>
            </label>
            <p class="mt-1.5 text-xs text-gray-500">
                When OFF, breaches are logged but trading continues.
            </p>
        </div>
    </div>

    {{-- Submit --}}
    <div class="mt-6 flex items-center gap-3">
        <button
            type="submit"
            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600
                   px-5 py-2 text-sm font-semibold text-white
                   hover:bg-indigo-500 focus:outline-none focus:ring-2
                   focus:ring-indigo-500 focus:ring-offset-2
                   focus:ring-offset-gray-900 transition-colors"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0
                         0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02
                         12.02 0 003 9c0 5.591 3.824 10.29 9 11.622
                         5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            {{ $accountId ? 'Update Risk Settings' : 'Save Risk Settings' }}
        </button>

        <span class="text-xs text-gray-500">
            Changes take effect on Python's next trade evaluation cycle.
        </span>
    </div>
</form>
