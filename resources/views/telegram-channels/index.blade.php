@extends('layouts.app')

@section('title', 'Telegram Channels')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8" x-data="{ open: false, channelId: null, channelName: '' }">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">Telegram Channels</h1>
            <p class="mt-1 text-sm text-slate-400">Add channels for the AI to monitor for trading signals.</p>
        </div>
        <a href="{{ route('telegram-channels.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Add Channel
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('success') }}</div>
    @endif

    @if($channels->isEmpty())
        <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-600/50 bg-slate-800/20 py-20 px-6 text-center">
            <svg class="h-10 w-10 text-slate-500 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
            <h3 class="text-base font-semibold text-white">No channels yet</h3>
            <p class="mt-1 text-sm text-slate-400">Add a Telegram group or channel link to start receiving signals.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            @foreach($channels as $channel)
                <div class="relative flex flex-col rounded-2xl border {{ $channel->is_active ? 'border-blue-500/50 bg-slate-800/80 shadow-lg shadow-blue-500/5' : 'border-slate-700/60 bg-slate-800/40' }} p-5 transition-all">

                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-500/20 text-blue-400">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-white">{{ $channel->channel_title }}</h3>
                                <p class="text-xs text-slate-400">{{ $channel->channel_id }}</p>
                            </div>
                        </div>
                        <form action="{{ route('telegram-channels.toggle', $channel->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="relative inline-flex h-5 w-9 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $channel->is_active ? 'bg-blue-500' : 'bg-slate-600' }}">
                                <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out {{ $channel->is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                            </button>
                        </form>
                    </div>

                    <div class="grid grid-cols-2 gap-4 border-t border-slate-700/50 pt-4 mt-auto">
                        <div>
                            <p class="text-xs text-slate-500 uppercase">Signals Received</p>
                            <p class="text-lg font-bold text-white">{{ $channel->signals_received_count }}</p>
                        </div>
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('telegram-channels.edit', $channel->id) }}" class="p-2 text-slate-400 hover:text-white bg-slate-700/50 rounded-lg"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></a>
                            <form action="{{ route('telegram-channels.destroy', $channel->id) }}" method="POST" onsubmit="return confirm('Remove this channel?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-2 text-red-400 hover:text-red-300 bg-red-500/10 rounded-lg"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
