<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\TelegramRequestCodeRequest;
use App\Http\Requests\TelegramSubmitCodeRequest;
use App\Http\Requests\UpdateChannelStrategyRequest;
use App\Services\TelegramAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * TelegramController — Thin HTTP layer for the Telegram integration module.
 *
 * Responsibilities:
 * - Receive HTTP requests and delegate to TelegramAuthService.
 * - Never query the DB directly.
 * - Never call Telegram APIs directly.
 * - Return Views or Redirects only.
 *
 * The 3-step UI wizard is driven by the session status from MySQL:
 * - Step 1 (pending/error)        → Show phone number form.
 * - Step 2 (waiting_for_code)     → Show OTP code form.
 * - Step 3 (connected)            → Show connected account + channel list.
 */
final class TelegramController extends Controller
{
    public function __construct(
        private readonly TelegramAuthService $service,
    ) {}

    /**
     * Display the Telegram integration page.
     * The view determines which step to show based on session status.
     */
    public function index(Request $request): View
    {
        $session  = $this->service->getSession();
        $channels = $session?->isConnected()
            ? $this->service->getChannels()
            : collect();

        $strategies = collect(config('strategies.map', []))
            ->map(fn($class, $id) => [
                'identifier'   => $id,
                'display_name' => config("strategies.integrations.{$id}.display_name", ucwords(str_replace('_', ' ', $id))),
            ])
            ->values();

        return view('telegram.index', [
            'session'          => $session,
            'channels'         => $channels,
            'strategies'       => $strategies,
            'currentStep'      => $session?->currentStep() ?? 1,
        ]);
    }

    /**
     * Step 1 — Submit phone number to request an OTP code.
     */
    public function requestCode(TelegramRequestCodeRequest $request): RedirectResponse
    {
        try {
            $this->service->requestAuthCode(
                $request->validated('phone_number')
            );

            return redirect()
                ->route('telegram.index')
                ->with('success',
                    'Code requested. Telegram is sending an authentication code to your Telegram app. '
                    . 'This may take up to 30 seconds.'
                );

        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Step 2 — Submit the OTP code received in Telegram.
     */
    public function submitCode(TelegramSubmitCodeRequest $request): RedirectResponse
    {
        try {
            $this->service->submitAuthCode(
                $request->validated('auth_code')
            );

            return redirect()
                ->route('telegram.index')
                ->with('success',
                    'Code submitted. Please wait while we verify your credentials. '
                    . 'The status will update automatically within 30 seconds.'
                );

        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Disconnect the user's Telegram session.
     */
    public function disconnect(Request $request): RedirectResponse
    {
        try {
            $this->service->disconnect();

            return redirect()
                ->route('telegram.index')
                ->with('success', 'Your Telegram account has been disconnected.');

        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Toggle monitoring on/off for a specific Telegram channel.
     */
    public function toggleChannel(Request $request, int $channelId): RedirectResponse
    {
        try {
            $channel = $this->service->toggleChannel($channelId);

            $state = $channel->is_active ? 'activated' : 'deactivated';

            return redirect()
                ->route('telegram.index')
                ->with('success', "\"{$channel->channel_title}\" has been {$state}.");

        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update the strategy assigned to a Telegram channel.
     */
    public function updateChannelStrategy(
        UpdateChannelStrategyRequest $request,
        int                          $channelId
    ): RedirectResponse {
        try {
            $channel = $this->service->updateChannelStrategy(
                $channelId,
                $request->validated('strategy_identifier')
            );

            return redirect()
                ->route('telegram.index')
                ->with('success', "Strategy updated for \"{$channel->channel_title}\".");

        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
