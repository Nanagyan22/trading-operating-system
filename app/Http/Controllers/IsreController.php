<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreGoalRequest;
use App\Services\IsreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class IsreController extends Controller
{
    public function __construct(
        private readonly IsreService $service,
    ) {}

    public function index(): View
    {
        // Gather data via service
        $goalData              = $this->service->getActiveGoal();
        $latestRecommendation  = $this->service->getLatestStakeRecommendation();
        $activeRecommendations = $this->service->getActiveAiInsights();
        $history               = $this->service->getHistory(perPage: 10);

        return view('isre.index', compact(
            'goalData',
            'latestRecommendation',
            'activeRecommendations',
            'history',
        ));
    }

    public function storeGoal(StoreGoalRequest $request): RedirectResponse
    {
        $this->service->createGoal($request->validated());

        return redirect()
            ->route('isre.index')
            ->with('success', 'Financial goal saved successfully. AI tracking updated.');
    }

    public function acceptRecommendation(int $id): RedirectResponse
    {
        try {
            $recommendation = $this->service->acceptRecommendation($id);

            // Safely parse JSON for the success message
            $payload = $recommendation->metadata['action_payload'] ?? null;

            if (isset($payload['new_stake'])) {
                $stakeMsg = sprintf('New base stake updated to $%s.', number_format((float) $payload['new_stake'], 2));
            } else {
                $stakeMsg = 'Action acknowledged.';
            }

            return redirect()
                ->route('isre.index')
                ->with('success', sprintf('AI Insight processed. %s', $stakeMsg));

        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('isre.index')
                ->with('error', $e->getMessage());
        } catch (Throwable $e) {
            return redirect()
                ->route('isre.index')
                ->with('error', 'Failed to accept recommendation. Please try again.');
        }
    }
}
