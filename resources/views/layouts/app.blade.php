<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Trading Operations Platform — Professional Automated Trading Management">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>

    {{-- Favicon --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    {{-- Preconnect for performance --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    {{-- Google Fonts: Inter (UI) + JetBrains Mono (financial data) --}}
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    {{-- Vite compiled CSS and JS --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Page-specific head content --}}
    @stack('head')
</head>
<body
    class="bg-gray-950 text-gray-100 antialiased"
    x-data="{ sidebarOpen: true, sidebarMini: false }"
>

{{-- ============================================================
     NOTIFICATION TOASTS
     Global Alpine-powered toast notification system
     ============================================================ --}}
<div
    x-data
    class="fixed top-4 right-4 z-50 space-y-2 w-80"
    aria-live="polite"
>
    <template x-for="notification in $store.notifications.items" :key="notification.id">
        <div
            x-show="true"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-x-4"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-4"
            :class="{
                'border-emerald-500/30 bg-emerald-500/10': notification.type === 'success',
                'border-red-500/30 bg-red-500/10':         notification.type === 'error',
                'border-amber-500/30 bg-amber-500/10':     notification.type === 'warning',
                'border-blue-500/30 bg-blue-500/10':       notification.type === 'info',
            }"
            class="flex items-start gap-3 p-4 rounded-xl border backdrop-blur-sm shadow-lg"
        >
            {{-- Icon --}}
            <div class="flex-shrink-0 mt-0.5">
                <template x-if="notification.type === 'success'">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </template>
                <template x-if="notification.type === 'error'">
                    <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </template>
                <template x-if="notification.type === 'warning'">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </template>
                <template x-if="notification.type === 'info'">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </template>
            </div>

            {{-- Message --}}
            <p class="flex-1 text-sm text-gray-200" x-text="notification.message"></p>

            {{-- Dismiss --}}
            <button
                @click="$store.notifications.remove(notification.id)"
                class="flex-shrink-0 text-gray-500 hover:text-gray-300 transition-colors"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </template>
</div>

{{-- ============================================================
     APPLICATION SHELL
     Sidebar + Main content area
     ============================================================ --}}
<div class="flex h-screen overflow-hidden">

    {{-- ========================================================
         SIDEBAR NAVIGATION
         ======================================================== --}}
    <aside
        :class="sidebarOpen ? (sidebarMini ? 'w-16' : 'w-64') : 'w-0'"
        class="flex-shrink-0 bg-gray-900 border-r border-gray-800 transition-all duration-300 overflow-hidden flex flex-col"
    >
        {{-- Logo / Brand --}}
        <div class="flex items-center h-16 px-4 border-b border-gray-800 flex-shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                {{-- Logo Icon --}}
                <div class="w-8 h-8 rounded-lg bg-brand-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
                {{-- Brand Name (hide when mini) --}}
                <span
                    class="font-semibold text-gray-100 text-sm whitespace-nowrap transition-opacity duration-200"
                    :class="sidebarMini ? 'opacity-0' : 'opacity-100'"
                >
                    Trading Platform
                </span>
            </div>
        </div>

        {{-- Navigation Links --}}
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 scrollbar-hidden">

            {{-- Main Navigation Group --}}
            <div class="space-y-0.5">
                <a href="{{ route('dashboard.index') }}"
                   class="{{ request()->routeIs('dashboard.index') ? 'nav-item-active' : 'nav-item' }}"
                   title="Dashboard">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2 2v0"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8 5a2 2 0 012-2h4a2 2 0 012 2v2H8V5z"/>
                    </svg>
                    <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                        Dashboard
                    </span>
                </a>

                <a href="{{ route('command-center') }}"
                   class="{{ request()->routeIs('command-center') ? 'nav-item-active' : 'nav-item' }}"
                   title="Command Center">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                        Command Center
                    </span>
                </a>
            </div>

            {{-- Trading Section --}}
            <div class="pt-4">
                <p class="px-3 mb-1 text-xs font-semibold text-gray-600 uppercase tracking-wider"
                   :class="sidebarMini ? 'opacity-0' : 'opacity-100'"
                   style="transition: opacity 0.2s">
                    Trading
                </p>
                <div class="space-y-0.5">
                    <a href="{{ route('trading-accounts.index') }}"
                       class="{{ request()->routeIs('trading-accounts.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Trading Accounts">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Accounts
                        </span>
                    </a>

                    <a href="{{ route('signals.index') }}"
                       class="{{ request()->routeIs('signals.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Signals">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Signals
                        </span>
                    </a>

                    <a href="{{ route('trades.index') }}"
                       class="{{ request()->routeIs('trades.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Trades">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Trades
                        </span>
                    </a>
                </div>
            </div>

            {{-- Automation Section --}}
            <div class="pt-4">
                <p class="px-3 mb-1 text-xs font-semibold text-gray-600 uppercase tracking-wider"
                   :class="sidebarMini ? 'opacity-0' : 'opacity-100'"
                   style="transition: opacity 0.2s">
                    Automation
                </p>
                <div class="space-y-0.5">
                    <a href="{{ route('strategies.index') }}"
                       class="{{ request()->routeIs('strategies.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Strategies">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Strategies
                        </span>
                    </a>

                    <a href="{{ route('replay.index') }}"
                       class="{{ request()->routeIs('replay.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Replay">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Replay
                        </span>
                    </a>
                </div>
            </div>

            {{-- Finance Section --}}
            <div class="pt-4">
                <p class="px-3 mb-1 text-xs font-semibold text-gray-600 uppercase tracking-wider"
                   :class="sidebarMini ? 'opacity-0' : 'opacity-100'"
                   style="transition: opacity 0.2s">
                    Finance
                </p>
                <div class="space-y-0.5">
                    <a href="{{ route('money-management.index') }}"
                       class="{{ request()->routeIs('money-management.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Money Management">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Money Mgmt
                        </span>
                    </a>

                    <a href="{{ route('analytics.index') }}"
                       class="{{ request()->routeIs('analytics.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Analytics">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Analytics
                        </span>
                    </a>

                    <a href="{{ route('isre.index') }}"
                       class="{{ request()->routeIs('isre.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="AI Recommendations">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            AI Engine
                        </span>
                    </a>

                    <a href="{{ route('reports.index') }}"
                       class="{{ request()->routeIs('reports.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Reports">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Reports
                        </span>
                    </a>
                </div>
            </div>

            {{-- Account Section --}}
            <div class="pt-4">
                <p class="px-3 mb-1 text-xs font-semibold text-gray-600 uppercase tracking-wider"
                   :class="sidebarMini ? 'opacity-0' : 'opacity-100'"
                   style="transition: opacity 0.2s">
                    Account
                </p>
                <div class="space-y-0.5">
                    <a href="{{ route('profile.show') }}"
                       class="{{ request()->routeIs('profile.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Profile">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Profile
                        </span>
                    </a>

                    <a href="{{ route('settings.index') }}"
                       class="{{ request()->routeIs('settings.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Settings">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Settings
                        </span>
                    </a>

                    <a href="{{ route('audit-logs.index') }}"
                       class="{{ request()->routeIs('audit-logs.*') ? 'nav-item-active' : 'nav-item' }}"
                       title="Audit Logs">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                        <span class="transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                            Audit Logs
                        </span>
                    </a>
                </div>
            </div>

        </nav>

        {{-- Sidebar Footer — Mini Toggle + User Info --}}
        <div class="flex-shrink-0 border-t border-gray-800 p-3 space-y-2">
            {{-- Mini Toggle Button --}}
            <button
                @click="sidebarMini = !sidebarMini"
                class="w-full flex items-center justify-center p-2 rounded-lg text-gray-500 hover:text-gray-300 hover:bg-gray-800 transition-colors"
                :title="sidebarMini ? 'Expand sidebar' : 'Collapse sidebar'"
            >
                <svg class="w-4 h-4 transition-transform duration-200" :class="sidebarMini ? 'rotate-180' : ''"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                </svg>
            </button>

            @auth
            {{-- User Profile Quick Access --}}
            <a href="{{ route('profile.show') }}"
               class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-gray-800 transition-colors group">
                <div class="w-7 h-7 rounded-full bg-brand-600 flex items-center justify-center flex-shrink-0 text-xs font-semibold text-white">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0 transition-opacity duration-200" :class="sidebarMini ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100'">
                    <p class="text-xs font-medium text-gray-300 truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-600 truncate">{{ auth()->user()->email }}</p>
                </div>
            </a>
            @endauth
        </div>
    </aside>

    {{-- ========================================================
         MAIN CONTENT AREA
         ======================================================== --}}
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        {{-- Top Navigation Bar --}}
        <header class="h-16 bg-gray-900/80 border-b border-gray-800 flex items-center justify-between px-6 flex-shrink-0 backdrop-blur-sm">

            {{-- Left: Sidebar toggle + Page title --}}
            <div class="flex items-center gap-4">
                <button
                    @click="sidebarOpen = !sidebarOpen"
                    class="text-gray-500 hover:text-gray-300 transition-colors"
                    title="Toggle sidebar"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div>
                    <h1 class="text-sm font-semibold text-gray-100">@yield('page-title', 'Dashboard')</h1>
                    @hasSection('page-subtitle')
                    <p class="text-xs text-gray-500">@yield('page-subtitle')</p>
                    @endif
                </div>
            </div>

            {{-- Right: Status indicators + User menu --}}
            <div class="flex items-center gap-4">

                {{-- System Status Indicators --}}
                <div class="hidden md:flex items-center gap-3 text-xs">
                    <div class="flex items-center gap-1.5" title="Bot Status">
                        <span class="status-dot" :class="{
                            'bg-emerald-500': $store.platform.botStatus === 'running',
                            'bg-red-500':     $store.platform.botStatus === 'stopped',
                            'bg-amber-500 animate-pulse': $store.platform.botStatus === 'unknown',
                        }"></span>
                        <span class="text-gray-500">Bot</span>
                    </div>
                    <div class="flex items-center gap-1.5" title="Telegram Status">
                        <span class="status-dot" :class="{
                            'bg-emerald-500': $store.platform.telegramStatus === 'connected',
                            'bg-red-500':     $store.platform.telegramStatus === 'disconnected',
                            'bg-amber-500 animate-pulse': $store.platform.telegramStatus === 'unknown',
                        }"></span>
                        <span class="text-gray-500">Telegram</span>
                    </div>
                </div>

                <div class="h-4 w-px bg-gray-700"></div>

                {{-- Notifications Bell --}}
                <a href="{{ route('notifications.index') }}"
                   class="relative text-gray-500 hover:text-gray-300 transition-colors"
                   title="Notifications">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </a>

                {{-- Logout --}}
                @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="text-gray-500 hover:text-red-400 transition-colors"
                            title="Sign out">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
                @endauth
            </div>
        </header>

        {{-- Page Content --}}
        <main class="flex-1 overflow-y-auto">
            {{-- Flash Messages --}}
            @if(session('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                 class="mx-6 mt-4 alert-success animate-slide-up">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            @endif

            @if(session('error'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)"
                 class="mx-6 mt-4 alert-danger animate-slide-up">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            @endif

            @if(session('warning'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
                 class="mx-6 mt-4 alert-warning animate-slide-up">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01"/>
                </svg>
                <span>{{ session('warning') }}</span>
            </div>
            @endif

            {{-- Main slot --}}
            <div class="p-6">
                @yield('content')
            </div>
        </main>

        {{-- Footer --}}
        <footer class="flex-shrink-0 border-t border-gray-800 px-6 py-3 flex items-center justify-between text-xs text-gray-600">
            <span>{{ config('app.name') }} &copy; {{ date('Y') }}</span>
            <span>Phase 1 — Foundation</span>
        </footer>
    </div>
</div>

{{-- Page-specific scripts --}}
@stack('scripts')

</body>
</html>
