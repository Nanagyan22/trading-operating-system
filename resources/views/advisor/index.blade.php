{{--
    Intelligent Stake Advisor — Phase D
    Premium Dark Mode Tailwind UI | Alpine.js
--}}

@extends('layouts.app')

@section('title', 'Intelligent Stake Advisor')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto space-y-8" x-data="stakeAdvisor()">

    {{-- ── Page Header ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2">
                <svg class="h-6 w-6 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09l2.846.813-.813 2.846a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.428-1.428L13.5 18.75l1.183-.394a2.25 2.25 0 001.428-1.428l.394-1.183.394 1.183a2.25 2.25 0 001.428 1.428l1.183.394-1.183.394a2.25 2.25 0 00-1.428 1.428z" />
                </svg>
                Intelligent Stake Advisor
            </h1>
            <p class="mt-1 text-sm text-slate-400">
                The Smart Trading Engine continuously analyzes market conditions and your win rate to recommend optimal risk scaling.
            </p>
        </div>
        <div class="flex items-center gap-3 flex-shrink-0">
            <span class="inline-flex items-center gap-x-1.5 rounded-full bg-indigo-500/10 px-3 py-1.5 text-xs font-medium text-indigo-400 ring-1 ring-inset ring-indigo-500/20">
                <span class="relative flex h-1.5 w-1.5">
                    <span class="animate-ping
