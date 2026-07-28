<?php

// app/Http/Controllers/RiskController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRiskSettingsRequest;
use App\Models\TradingAccount;
use App\Services\RiskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class RiskController extends Controller
{
    public function __construct(
        private readonly RiskService $service,
    ) {}

    // =========================================================================
    // Index — dashboard of all risk configurations
    // =========================================================================

    public function index(): View
    {
        $summaries = $this->service->allDashboardSummaries();

        $tradingAccounts = TradingAccount::where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        return view('risk.index', compact('summaries', 'tradingAccounts'));
    }

    // =========================================================================
    // Save / Upsert settings
    // =========================================================================

    public function store(UpdateRiskSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->service->saveSettings(
            tradingAccountId: (int) $validated['trading_account_id'],
            validated:        $validated,
        );

        return redirect()
            ->route('risk.index')
            ->with('success', 'Risk settings saved successfully.');
    }

    // =========================================================================
    // AJAX: Live risk status for a single account
    // =========================================================================

    /**
     * GET /risk/{accountId}/status
     * Returns real-time risk data for a single account as JSON.
     * Used by AlpineJS polling to keep the dashboard fresh.
     */
    public function status(int $accountId): JsonResponse
    {
        try {
            $status = $this->service->checkRiskStatus($accountId);

            return response()->json([
                'success' => true,
                'data'    => $status,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve risk status.',
            ], 500);
        }
    }

    // =========================================================================
    // Manual circuit breaker reset
    // =========================================================================

    /**
     * POST /risk/{accountId}/reset
     * Manually clears the circuit breaker and publishes a resume command to Redis.
     */
    public function reset(Request $request, int $accountId): JsonResponse
    {
        try {
            $this->service->resetCircuitBreaker($accountId);

            return response()->json([
                'success' => true,
                'message' => "Trading resumed for account #{$accountId}.",
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reset circuit breaker: ' . $e->getMessage(),
            ], 500);
        }
    }
}
