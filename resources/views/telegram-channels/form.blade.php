@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-2xl mx-auto space-y-8">

    <div class="flex items-center gap-3">
        <a href="{{ route('telegram-channels.index') }}" class="text-sm text-slate-400 hover:text-white">&larr; Back to Channels</a>
    </div>

    <form action="{{ $isCreate ? route('telegram-channels.store') : route('telegram-channels.update', $channel->id) }}" method="POST" class="rounded-2xl border border-slate-700/60 bg-slate-800/50 p-6 space-y-6">
        @csrf
        @if(!$isCreate) @method('PUT') @endif

        <h2 class="text-lg font-bold text-white">{{ $title }}</h2>

        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Channel Display Name <span class="text-red-400">*</span></label>
            <input type="text" name="channel_title" value="{{ old('channel_title', $channel?->channel_title) }}" required class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50 px-4 py-2.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500" placeholder="e.g. VIP Forex Signals">
            @error('channel_title') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Telegram Username or Link <span class="text-red-400">*</span></label>
            <input type="text" name="channel_id" value="{{ old('channel_id', $channel?->channel_id) }}" required class="block w-full rounded-xl border border-slate-600/60 bg-slate-900/50 px-4 py-2.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500" placeholder="e.g. @forex_signals or https://t.me/forex_signals">
            @error('channel_id') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        </div>

        <div class="flex justify-end gap-3 pt-4">
            <a href="{{ route('telegram-channels.index') }}" class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-300 bg-slate-700/40 hover:bg-slate-700">Cancel</a>
            <button type="submit" class="rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-blue-500">Save Channel</button>
        </div>
    </form>
</div>
@endsection
