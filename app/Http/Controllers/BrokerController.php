<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Brokers\BrokerManager;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * BrokerController — Handles the Broker Integrations UI.
 *
 * Responsibilities:
 * - List all available broker integrations with their metadata.
 * - Show connection status (Phase 6 will add per-user credential status).
 *
 * Security: Auth middleware is applied at the route level.
 * This controller never queries the DB directly — delegates to BrokerManager.
 */
final class BrokerController extends Controller
{
    public function __construct(
        private readonly BrokerManager $brokerManager,
    ) {}

    /**
     * Display the broker integrations listing page.
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        /** @var Collection<int, array<string, mixed>> $brokers */
        $brokers = $this->brokerManager->getAvailableBrokers();

        // Partition into live brokers and simulator
        $liveBrokers = $brokers->filter(fn(array $b): bool => !$b['is_simulated']);
        $simulators  = $brokers->filter(fn(array $b): bool =>  $b['is_simulated']);

        return view('brokers.index', [
            'brokers'     => $brokers,
            'liveBrokers' => $liveBrokers,
            'simulators'  => $simulators,
            'totalCount'  => $brokers->count(),
            'liveCount'   => $liveBrokers->count(),
        ]);
    }

    /**
     * Show the detail/configuration page for a specific broker.
     * Phase 6 will add credential forms here.
     *
     * @param  Request  $request
     * @param  string   $identifier
     * @return View
     */
    public function show(Request $request, string $identifier): View
    {
        abort_unless(
            $this->brokerManager->has($identifier),
            404,
            "Broker [{$identifier}] not found."
        );

        $brokers = $this->brokerManager->getAvailableBrokers();
        $broker  = $brokers->firstWhere('identifier', $identifier);

        return view('brokers.show', [
            'broker' => $broker,
        ]);
    }
}
