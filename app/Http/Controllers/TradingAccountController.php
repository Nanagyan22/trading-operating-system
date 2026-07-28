<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTradingAccountRequest;
use App\Http\Requests\UpdateTradingAccountRequest;
use App\Models\RiskSetting;
use App\Models\TradingAccount;
use App\Services\TradingAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;
use RuntimeException;

final class TradingAccountController extends Controller
{
    public function __construct(
        private readonly TradingAccountService $service,
    ) {}

    /**
     * Display all trading accounts for the authenticated user.
     */
    public function index(Request $request): View
    {
        $accounts      = $this->service->getAccountsForUser();
        $activeAccount = $this->service->getActiveAccount();
        $brokers       = config('brokers.integrations', []);

        return view('trading-accounts.index', [
            'accounts'      => $accounts,
            'activeAccount' => $activeAccount,
            'brokers'       => $brokers,
            'totalCount'    => $accounts->count(),
            'activeCount'   => $accounts->where('is_active', true)->count(),
        ]);
    }

    /**
     * Show the form to create a new trading account.
     */
    public function create(Request $request): View
    {
        $brokers = collect(config('brokers.integrations', []))
            ->map(fn(array $b, string $key): array => array_merge($b, ['identifier' => $key]))
            ->values();

        return view('trading-accounts.form', [
            'account'      => null,
            'brokers'      => $brokers,
            'isCreate'     => true,
            'title'        => 'Add Trading Account',
            'riskSetting'  => null,
        ]);
    }

    /**
     * Store a new trading account.
     */
    public function store(StoreTradingAccountRequest $request): RedirectResponse
    {
        try {
            $account = $this->service->createAccount($request->validated());

            // Save Risk Settings for this new account
            $this->saveRiskSettings($account, $request);

            // 🔥 NEW: Trigger Python Daemon to open VNC UI for manual login
            if (!$account->isSimulated()) {
                Redis::publish('trading.commands', json_encode([
                    'command'     => 'verify_account',
                    'account_id'  => $account->id,
                    'credentials' => $request->input('credentials', []),
                ]));
            }

            return redirect()
                ->route('trading-accounts.index')
                ->with('success', "Trading account \"{$account->name}\" created successfully. "
                    . ($account->isSimulated()
                        ? 'Simulator is ready to use.'
                        : 'Verification environment launched! Check your Server/VNC screen to log in.'));

        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Show the form to edit an existing trading account.
     */
    public function edit(Request $request, int $id): View
    {
        $account = $this->service->getAccount($id);
        $brokers = collect(config('brokers.integrations', []))
            ->map(fn(array $b, string $key): array => array_merge($b, ['identifier' => $key]))
            ->values();

        // Load existing risk settings for this account
        $riskSetting = RiskSetting::where('user_id', $request->user()->id)
            ->where('trading_account_id', $account->id)
            ->first();

        return view('trading-accounts.form', [
            'account'      => $account,
            'brokers'      => $brokers,
            'isCreate'     => false,
            'title'        => "Edit: {$account->name}",
            'riskSetting'  => $riskSetting,
        ]);
    }

    /**
     * Update an existing trading account.
     */
    public function update(UpdateTradingAccountRequest $request, int $id): RedirectResponse
    {
        try {
            $account = $this->service->updateAccount($id, $request->validated());

            // Save/Update Risk Settings for this account
            $this->saveRiskSettings($account, $request);

            // 🔥 NEW: If they submitted new credentials, pop the window again to verify
            if (!$account->isSimulated() && $request->filled('credentials.email')) {
                Redis::publish('trading.commands', json_encode([
                    'command'     => 'verify_account',
                    'account_id'  => $account->id,
                    'credentials' => $request->input('credentials', []),
                ]));

                $msg = "Account updated! Please complete verification on your Server/VNC screen.";
            } else {
                $msg = "Account \"{$account->name}\" updated successfully.";
            }

            return redirect()
                ->route('trading-accounts.index')
                ->with('success', $msg);

        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Delete a trading account (soft delete).
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        try {
            $account = $this->service->getAccount($id);
            $name    = $account->name;

            $this->service->deleteAccount($id);

            return redirect()
                ->route('trading-accounts.index')
                ->with('success', "Account \"{$name}\" has been removed.");

        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Set a trading account as active.
     */
    public function setActive(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;

        TradingAccount::where('user_id', $userId)->update(['is_active' => false]);

        TradingAccount::where('id', $id)
            ->where('user_id', $userId)
            ->update(['is_active' => true]);

        return back()->with('success', 'Primary trading engine target updated successfully.');
    }

    /**
     * Dispatch a Redis command to sync the live balance from the broker.
     */
    public function sync(Request $request, int $id): RedirectResponse
    {
        try {
            $account = $this->service->getAccount($id);

            Redis::publish('trading.commands', json_encode([
                'command'    => 'sync_account',
                'account_id' => $account->id,
            ]));

            return back()->with('success', "Sync command dispatched! Your balance will update in a few seconds.");

        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * 🔥 NEW: Dispatch a Redis command to pop open the VNC window and Re-Verify Session Cookies
     */
    public function verify(Request $request, int $id): RedirectResponse
    {
        try {
            $account = $this->service->getAccount($id);

            if ($account->isSimulated()) {
                return back()->with('error', 'Simulator accounts do not require verification.');
            }

            Redis::publish('trading.commands', json_encode([
                'command'     => 'verify_account',
                'account_id'  => $account->id,
                'credentials' => [], // Empty because user will type it manually in VNC UI
            ]));

            return back()->with('success', "Verification environment launched! Check your Server/VNC screen to log in.");

        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Live status endpoint for AJAX polling.
     */
    public function liveStatus(Request $request): \Illuminate\Http\JsonResponse
    {
        $accounts = $this->service->getAccountsForUser();

        return response()->json(
            $accounts->map(function ($account) {
                return [
                    'id'        => $account->id,
                    'balance'   => (float) $account->balance,
                    'is_active' => $account->is_active,
                    'status'    => $account->status->value,
                ];
            })
        );
    }

    // =========================================================================
    // Private Helpers
    // =========================================================================

    /**
     * Save or update Risk Settings for a trading account.
     */
    private function saveRiskSettings(TradingAccount $account, Request $request): void
    {
        $maxLoss   = $request->input('risk_max_daily_loss', 0);
        $maxTrades = $request->input('risk_max_daily_trades', 0);
        $stopOn    = filter_var($request->input('risk_stop_on_breach', false), FILTER_VALIDATE_BOOLEAN);

        RiskSetting::updateOrCreate(
            [
                'user_id'            => $request->user()->id,
                'trading_account_id' => $account->id,
            ],
            [
                'max_daily_loss'         => $maxLoss ? (float) $maxLoss : 0.00,
                'max_daily_trades'       => $maxTrades ? (int) $maxTrades : 0,
                'stop_trading_on_breach' => $stopOn,
                'is_circuit_broken'      => false,
                'circuit_broken_at'      => null,
            ]
        );
    }
}
