<?php

// app/Http/Controllers/MoneyManagementController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMoneyManagementRequest;
use App\Models\TradingAccount;
use App\Services\MoneyManagementService;
use App\Enums\StakingStrategy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class MoneyManagementController extends Controller
{
    public function __construct(
        private readonly MoneyManagementService $service,
    ) {}

    // =========================================================================
    // Index — list all settings + form for each trading account
    // =========================================================================

    public function index(): View
    {
        $settings = $this->service->getSettingsForCurrentUser();

        // Load trading accounts owned by the current user so the
        // "Add New" form can offer a proper <select> list.
        $tradingAccounts = TradingAccount::where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        $strategies = StakingStrategy::forSelect();

        return view('money-management.index', compact(
            'settings',
            'tradingAccounts',
            'strategies',
        ));
    }

    // =========================================================================
    // Save / Upsert settings
    // =========================================================================

    public function store(UpdateMoneyManagementRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->service->saveSettings(
            tradingAccountId: (int) $validated['trading_account_id'],
            validated:        $validated,
        );

        return redirect()
            ->route('money-management.index')
            ->with('success', 'Money management settings saved successfully.');
    }

    // =========================================================================
    // AJAX: Stake Preview / Simulation
    // =========================================================================

    /**
     * Returns a JSON array used by AlpineJS to render the preview table
     * without a full page reload.
     *
     * Route: GET /money-management/{id}/preview
     */
    public function preview(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'losses'           => ['sometimes', 'integer', 'min:1', 'max:20'],
            'starting_balance' => ['sometimes', 'numeric', 'min:1'],
        ]);

        try {
            $rows = $this->service->simulateStakingProgression(
                settingId:         $id,
                consecutiveLosses: (int) $request->input('losses', 5),
                startingBalance:   $request->filled('starting_balance')
                    ? (float) $request->input('starting_balance')
                    : null,
            );

            return response()->json([
                'success' => true,
                'rows'    => $rows,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
