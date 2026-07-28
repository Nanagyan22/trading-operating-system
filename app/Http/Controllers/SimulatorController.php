<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ResetDemoBalanceRequest;
use App\Http\Requests\StoreSimulatorConfigRequest;
use App\Http\Requests\UpdateSimulatorRequest;
use App\Services\SimulatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * SimulatorController — Thin HTTP layer for the Broker Simulator module.
 *
 * Never queries the DB directly.
 * Never calls Redis directly.
 * Delegates everything to SimulatorService.
 *
 * Security: All routes protected by ['auth', 'verified'] middleware.
 * Data isolation enforced by SimulatorRepository (called via SimulatorService).
 */
final class SimulatorController extends Controller
{
    public function __construct(
        private readonly SimulatorService $service,
    ) {}

    /**
     * Display the simulator configuration dashboard.
     */
    public function index(Request $request): View
    {
        $configurations       = $this->service->getAllConfigurations();
        $unConfiguredAccounts = $this->service->getUnConfiguredAccounts();

        return view('simulator.index', [
            'configurations'       => $configurations,
            'unConfiguredAccounts' => $unConfiguredAccounts,
            'hasNoSimulatorAccounts' => $configurations->isEmpty()
                && $unConfiguredAccounts->isEmpty(),
        ]);
    }

    /**
     * Create a new simulator configuration for an account.
     */
    public function store(StoreSimulatorConfigRequest $request): RedirectResponse
    {
        try {
            $config = $this->service->createConfiguration($request->validated());

            return redirect()
                ->route('simulator.index')
                ->with('success',
                    "Simulator configuration created for \"{$config->tradingAccount->name}\"."
                );

        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Update an existing simulator configuration.
     */
    public function update(UpdateSimulatorRequest $request, int $id): RedirectResponse
    {
        try {
            $config = $this->service->updateConfiguration($id, $request->validated());

            return redirect()
                ->route('simulator.index')
                ->with('success',
                    "Configuration for \"{$config->tradingAccount->name}\" updated successfully."
                );

        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Delete a simulator configuration.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        try {
            $config = $this->service->getConfiguration($id);
            $name   = $config->tradingAccount?->name ?? "Config #{$id}";

            $this->service->deleteConfiguration($id);

            return redirect()
                ->route('simulator.index')
                ->with('success', "Configuration for \"{$name}\" has been removed.");

        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Reset the demo balance of a simulator trading account.
     */
    public function resetBalance(ResetDemoBalanceRequest $request, int $accountId): RedirectResponse
    {
        try {
            $account = $this->service->resetDemoBalance(
                $accountId,
                (float) $request->validated('new_balance')
            );

            return redirect()
                ->route('simulator.index')
                ->with('success',
                    "Demo balance for \"{$account->name}\" reset to "
                    . "\${$account->currency} " . number_format($account->balance, 2) . "."
                );

        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
