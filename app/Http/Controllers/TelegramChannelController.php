<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTelegramChannelRequest;
use App\Http\Requests\UpdateTelegramChannelRequest;
use App\Models\TelegramChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class TelegramChannelController extends Controller
{
    public function index(): View
    {
        $channels = TelegramChannel::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->get();

        return view('telegram-channels.index', [
            'channels'    => $channels,
            'totalCount'  => $channels->count(),
            'activeCount' => $channels->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('telegram-channels.form', [
            'channel'  => null,
            'isCreate' => true,
            'title'    => 'Add Telegram Channel',
        ]);
    }

    public function store(StoreTelegramChannelRequest $request): RedirectResponse
    {
        TelegramChannel::create([
            'user_id'       => auth()->id(),
            'channel_title' => $request->validated('channel_title'),
            'channel_id'    => $request->validated('channel_id'),
            'is_active'     => true,
        ]);

        return redirect()->route('telegram-channels.index')
            ->with('success', 'Telegram channel added successfully.');
    }

    public function edit(int $id): View
    {
        $channel = TelegramChannel::where('user_id', auth()->id())->findOrFail($id);

        return view('telegram-channels.form', [
            'channel'  => $channel,
            'isCreate' => false,
            'title'    => 'Edit Channel',
        ]);
    }

    public function update(UpdateTelegramChannelRequest $request, int $id): RedirectResponse
    {
        $channel = TelegramChannel::where('user_id', auth()->id())->findOrFail($id);

        $channel->update([
            'channel_title' => $request->validated('channel_title'),
            'channel_id'    => $request->validated('channel_id'),
        ]);

        return redirect()->route('telegram-channels.index')
            ->with('success', 'Telegram channel updated.');
    }

    public function toggleActive(int $id): RedirectResponse
    {
        $channel = TelegramChannel::where('user_id', auth()->id())->findOrFail($id);
        $channel->update(['is_active' => !$channel->is_active]);

        $status = $channel->is_active ? 'activated' : 'paused';
        return back()->with('success', "Channel monitoring {$status}.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $channel = TelegramChannel::where('user_id', auth()->id())->findOrFail($id);
        $channel->delete();

        return redirect()->route('telegram-channels.index')
            ->with('success', 'Telegram channel removed.');
    }
}
