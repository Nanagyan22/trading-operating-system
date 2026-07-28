<?php

// app/Http/Controllers/CommandCenterController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CommandCenterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;
use Carbon\Carbon;
use Throwable;

class CommandCenterController extends Controller
{
    public function __construct(
        private readonly CommandCenterService $service,
    ) {}

    // =========================================================================
    // Helper: Fetch Live Bot Status directly from Redis (Bypassing Prefix)
    // =========================================================================

    /**
     * Python Daemon saves its status to exactly 'bot_status:global'.
     * We use connection()->client() to bypass Laravel's automatic prefixing.
     */
    private function injectLiveBotStatus(array $payload): array
    {
        try {
            // Get raw Redis client to bypass Laravel prefix (e.g., 'laravel_database_')
            $redis = Redis::connection()->client();
            $raw = $redis->get('bot_status:global');

            if ($raw) {
                $data = json_decode($raw, true);

                // Check if the heartbeat is stale (older than 90 seconds)
                $isStale = false;
                if (isset($data['heartbeat_at'])) {
                    $heartbeatAge = now()->diffInSeconds(Carbon::parse($data['heartbeat_at']));
                    $isStale = $heartbeatAge > 90;
                }

                $payload['bot_status'] = [
                    'online'         => !$isStale,
                    'status'         => $isStale ? 'offline' : ($data['status'] ?? 'unknown'),
                    'pid'            => $data['pid'] ?? null,
                    'version'        => $data['version'] ?? null,
                    'last_signal_at' => $data['last_signal_at'] ?? null,
                    'heartbeat_at'   => $data['heartbeat_at'] ?? null,
                ];
            } else {
                // Key missing or expired
                $payload['bot_status'] = [
                    'online'         => false,
                    'status'         => 'offline',
                    'pid'            => null,
                    'version'        => null,
                    'last_signal_at' => null,
                    'heartbeat_at'   => null,
                ];
            }
        } catch (Throwable $e) {
            // Fallback if Redis is down completely
            $payload['bot_status'] = [
                'online'         => false,
                'status'         => 'error',
                'pid'            => null,
                'version'        => null,
                'last_signal_at' => null,
                'heartbeat_at'   => null,
            ];
        }

        return $payload;
    }

    // =========================================================================
    // Main view
    // =========================================================================

    public function index(Request $request): View
    {
        $accountId = $request->query('account_id')
            ? (int) $request->query('account_id')
            : null;

        $initialPayload = $this->service->getDashboardPayload(
            userId:    auth()->id(),
            accountId: $accountId,
        );

        // Override the Service's bot_status with our raw Redis fetch
        $initialPayload = $this->injectLiveBotStatus($initialPayload);

        return view('command-center.index', [
            'initialPayload' => $initialPayload,
            'accountId'      => $accountId,
            'allowedCommands' => CommandCenterService::ALLOWED_COMMANDS,
        ]);
    }

    // =========================================================================
    // AJAX poll endpoint — called every 1 second by AlpineJS
    // =========================================================================

    public function poll(Request $request): JsonResponse
    {
        $accountId = $request->query('account_id')
            ? (int) $request->query('account_id')
            : null;

        try {
            $payload = $this->service->getDashboardPayload(
                userId:    auth()->id(),
                accountId: $accountId,
            );

            // Override on every poll with our raw Redis fetch
            $payload = $this->injectLiveBotStatus($payload);

            return response()->json([
                'success' => true,
                'data'    => $payload,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch dashboard data.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================================
    // Command dispatch — publishes to trading.commands Redis channel
    // =========================================================================

    public function sendCommand(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action'     => [
                'required',
                'string',
                'in:' . implode(',', CommandCenterService::ALLOWED_COMMANDS),
            ],
            'account_id' => [
                'nullable',
                'integer',
                // Ensure the account belongs to the authenticated user
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value === null) return;

                    $exists = \App\Models\TradingAccount::where('id', $value)
                        ->where('user_id', auth()->id())
                        ->exists();

                    if (! $exists) {
                        $fail('The selected trading account does not belong to your account.');
                    }
                },
            ],
        ]);

        try {
            $recipients = $this->service->publishCommand(
                action:    $validated['action'],
                userId:    auth()->id(),
                accountId: isset($validated['account_id'])
                    ? (int) $validated['account_id']
                    : null,
            );

            $labels = [
                'pause'          => 'Trading paused',
                'resume'         => 'Trading resumed',
                'emergency_stop' => '🚨 Emergency stop issued',
            ];

            return response()->json([
                'success'    => true,
                'message'    => $labels[$validated['action']]
                    ?? "Command [{$validated['action']}] sent.",
                'recipients' => $recipients,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to publish command.',
            ], 500);
        }
    }
}
