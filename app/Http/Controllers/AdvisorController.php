<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\StakeRecommendation;
use App\Models\Strategy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AdvisorController — Handles the Intelligent Stake Advisor (Phase D).
 *
 * Data Isolation: All queries strictly enforced by auth()->id().
 */
final class AdvisorController extends Controller
{
    /**
     * Display the active stake recommendation.
     */
    public function index(Request $request): View
    {
        // Get the latest unapplied recommendation for the user
        $recommendation = StakeRecommendation::where('user_id', auth()->id())
            ->where('is_applied', false)
            ->latest()
            ->first();

        // Get past applied insights for history (last 5)
        $history = StakeRecommendation::where('user_id', auth()->id())
            ->where('is_applied', true)
            ->latest()
            ->limit(5)
            ->get();

        return view('advisor.index', [
            'recommendation' => $recommendation,
            'history'        => $history,
        ]);
    }

    /**
     * Accept the AI's recommendation and apply it to all active strategies.
     */
    public function accept(Request $request, int $id): RedirectResponse
    {
        $recommendation = StakeRecommendation::where('user_id', auth()->id())
            ->where('is_applied', false)
            ->findOrFail($id);

        // Fetch all active strategies for this user
        $strategies = Strategy::where('user_id', auth()->id())
            ->where('is_active', true)
            ->get();

        $updatedCount = 0;

        // Apply the recommended stake to the Risk JSON parameters
        foreach ($strategies as $strategy) {
            $params = $strategy->parameters ?? [];
            $params['base_stake'] = $recommendation->recommended_stake;

            $strategy->update(['parameters' => $params]);
            $updatedCount++;
        }

        // Mark recommendation as applied
        $recommendation->update(['is_applied' => true]);

        return redirect()->route('advisor.index')->with('success',
            "Intelligence Applied! Base stake updated to $" . number_format($recommendation->recommended_stake, 2) . " across {$updatedCount} active strategies."
        );
    }

    /**
     * Reject the AI's recommendation (Dismisses it).
     */
    public function reject(Request $request, int $id): RedirectResponse
    {
        $recommendation = StakeRecommendation::where('user_id', auth()->id())
            ->where('is_applied', false)
            ->findOrFail($id);

        // Delete it from the queue so it no longer appears
        $recommendation->delete();

        return redirect()->route('advisor.index')->with('success', 'Recommendation dismissed. Your current risk parameters remain unchanged.');
    }
}
