<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TOS | Professional Automated Trading Platform</title>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800,900|jetbrains-mono:400,700" rel="stylesheet" />

    {{-- Tailwind & Plugins (Assuming standard Laravel Vite setup, but adding fallback script just in case) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Alpine & Chart.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #111827; color: #f9fafb; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }

        /* Glassmorphism utilities */
        .glass-panel {
            background-color: rgba(31, 41, 55, 0.4);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(55, 65, 81, 0.6);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
        }

        /* Custom scrollbar for live feeds */
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #374151; border-radius: 10px; }

        /* Glowing accents */
        .glow-brand { box-shadow: 0 0 20px rgba(14, 165, 233, 0.15); }
        .glow-profit { box-shadow: 0 0 20px rgba(16, 185, 129, 0.15); }
        .text-gradient { background: linear-gradient(to right, #38bdf8, #0284c7); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

        /* Trade Feed Animation */
        .trade-enter { animation: slideIn 0.4s ease-out forwards; }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="antialiased selection:bg-brand-500 selection:text-white" x-data="tosSimulation()">

    {{-- ================================================================
         NAVIGATION
         ================================================================ --}}
    <nav class="fixed top-0 w-full z-50 glass-panel border-b-0 border-gray-700/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 text-xl shadow-[0_0_15px_rgba(14,165,233,0.2)]">
                        ⚡
                    </div>
                    <div>
                        <span class="font-black text-xl tracking-tight text-white block leading-none">TOS</span>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-sky-400 block leading-none mt-1">Trading OS</span>
                    </div>
                </div>

                <div class="hidden md:flex space-x-8">
                    <a href="#features" class="text-sm font-semibold text-gray-300 hover:text-sky-400 transition-colors">Platform</a>
                    <a href="#operations" class="text-sm font-semibold text-gray-300 hover:text-sky-400 transition-colors">Operations</a>
                    <a href="#architecture" class="text-sm font-semibold text-gray-300 hover:text-sky-400 transition-colors">Architecture</a>
                </div>

                <div class="flex items-center space-x-4">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="text-sm font-bold text-white bg-gray-800 border border-gray-700 hover:bg-gray-700 px-5 py-2.5 rounded-xl transition-all">Go to Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-bold text-gray-300 hover:text-white transition-colors hidden sm:block">Sign In</a>
                        <a href="{{ route('register') }}" class="text-sm font-bold text-white bg-sky-600 hover:bg-sky-500 px-5 py-2.5 rounded-xl shadow-[0_0_15px_rgba(14,165,233,0.3)] transition-all">Create Account</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    {{-- ================================================================
         HERO SECTION
         ================================================================ --}}
    <section class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden">
        {{-- Background Effects --}}
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-sky-500/10 rounded-full mix-blend-screen filter blur-[100px] animate-pulse"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-emerald-500/10 rounded-full mix-blend-screen filter blur-[100px] animate-pulse" style="animation-delay: 2s;"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">

                {{-- Hero Copy --}}
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-sky-500/10 border border-sky-500/20 text-sky-400 text-xs font-bold uppercase tracking-widest mb-6 shadow-inner">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-sky-500"></span>
                        </span>
                        System v2.4 Live
                    </div>
                    <h1 class="text-5xl lg:text-6xl font-black tracking-tight text-white mb-6 leading-tight">
                        Your Intelligent <br />
                        <span class="text-gradient">Trading Operations</span> <br />
                        Platform.
                    </h1>
                    <p class="text-lg text-gray-400 mb-8 leading-relaxed font-medium">
                        Trading Operating System (TOS) provides traders with a powerful automation and intelligence platform that manages trading workflows 24/7. Monitor performance, manage risk, and receive AI-driven insights from one professional command centre.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="{{ route('register') }}" class="inline-flex justify-center items-center gap-2 rounded-xl bg-sky-600 px-8 py-4 text-sm font-bold text-white shadow-[0_0_20px_rgba(14,165,233,0.4)] hover:bg-sky-500 hover:-translate-y-0.5 transition-all">
                            Start Trading Smarter
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                        </a>
                        <a href="#operations" class="inline-flex justify-center items-center gap-2 rounded-xl glass-panel px-8 py-4 text-sm font-bold text-white hover:bg-gray-800 transition-all">
                            View Live Dashboard
                        </a>
                    </div>
                </div>

                {{-- Hero Visual - Live Terminal Simulation --}}
                <div class="relative w-full">
                    <div class="glass-panel rounded-2xl p-6 glow-brand relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-sky-500/5 to-transparent pointer-events-none"></div>

                        <div class="flex items-center justify-between mb-6 border-b border-gray-700/50 pb-4">
                            <h3 class="text-sm font-bold text-white uppercase tracking-widest flex items-center gap-2">
                                <span class="text-sky-400">⚡</span> Trading Engine
                            </h3>
                            <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[10px] font-bold uppercase tracking-widest bg-emerald-500/10 text-emerald-400 ring-1 ring-inset ring-emerald-500/30">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Active
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <div class="bg-gray-900/50 rounded-xl p-4 border border-gray-700/50 shadow-inner">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1">Uptime</p>
                                <p class="text-xl font-mono font-bold text-white">99.98%</p>
                            </div>
                            <div class="bg-gray-900/50 rounded-xl p-4 border border-gray-700/50 shadow-inner">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1">Signals Processed</p>
                                <p class="text-xl font-mono font-bold text-sky-400" x-text="metrics.signals.toLocaleString()"></p>
                            </div>
                            <div class="bg-gray-900/50 rounded-xl p-4 border border-gray-700/50 shadow-inner">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1">Trades Executed</p>
                                <p class="text-xl font-mono font-bold text-white" x-text="metrics.trades.toLocaleString()"></p>
                            </div>
                            <div class="bg-gray-900/50 rounded-xl p-4 border border-gray-700/50 shadow-inner">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1">Risk Status</p>
                                <p class="text-xl font-bold text-emerald-400 tracking-tight">Healthy</p>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-3">Live Trade Activity</h4>
                            <div class="space-y-2 max-h-[180px] overflow-hidden custom-scrollbar">
                                <template x-for="trade in liveFeed" :key="trade.id">
                                    <div class="trade-enter flex items-center justify-between bg-gray-900/40 border border-gray-700/50 rounded-lg px-4 py-3">
                                        <div>
                                            <p class="font-mono font-bold text-white text-xs" x-text="trade.asset"></p>
                                            <p class="text-[10px] text-gray-500 mt-0.5">Entry: <span class="font-mono" x-text="trade.time"></span></p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="px-2 py-1 rounded text-[10px] font-bold uppercase tracking-widest border shadow-inner"
                                                  :class="trade.dir === 'BUY' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20'"
                                                  x-text="trade.dir"></span>
                                            <div class="text-right w-16">
                                                <span class="text-[10px] font-bold uppercase tracking-widest"
                                                      :class="trade.status === 'WIN' ? 'text-emerald-400' : (trade.status === 'LOSS' ? 'text-red-400' : 'text-sky-400')"
                                                      x-text="trade.status"></span>
                                                <p x-show="trade.pnl" class="font-mono font-bold text-xs"
                                                   :class="trade.pnl.includes('+') ? 'text-emerald-400' : 'text-red-400'"
                                                   x-text="trade.pnl"></p>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================
         SECTION 2: PLATFORM OVERVIEW
         ================================================================ --}}
    <section id="features" class="py-24 bg-gray-900 border-t border-gray-800 relative z-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <h2 class="text-sm font-bold text-sky-400 uppercase tracking-widest mb-2">Ecosystem</h2>
                <h3 class="text-3xl font-bold text-white tracking-tight">Everything You Need to Operate Smarter</h3>
                <p class="mt-4 text-sm text-gray-400 font-medium leading-relaxed">
                    TOS combines automation, analytics, risk management, and artificial intelligence into a single trading ecosystem designed for discipline and growth.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Feature 1 --}}
                <div class="glass-panel p-8 rounded-2xl hover:-translate-y-1 hover:border-sky-500/50 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 flex items-center justify-center text-2xl mb-6 shadow-inner group-hover:bg-sky-500/20 transition-colors">⚙️</div>
                    <h4 class="text-lg font-bold text-white mb-3">Automated Trading Engine</h4>
                    <p class="text-sm text-gray-400 leading-relaxed mb-6 font-medium">Automatically process signals, manage execution workflows, and monitor trading activity without emotional interference.</p>
                    <ul class="space-y-2 text-sm text-gray-300 font-medium">
                        <li class="flex items-center gap-2"><span class="text-sky-400">✓</span> Signal processing</li>
                        <li class="flex items-center gap-2"><span class="text-sky-400">✓</span> Automation workflows</li>
                        <li class="flex items-center gap-2"><span class="text-sky-400">✓</span> Execution monitoring</li>
                        <li class="flex items-center gap-2"><span class="text-sky-400">✓</span> 24/7 operation</li>
                    </ul>
                </div>

                {{-- Feature 2 --}}
                <div class="glass-panel p-8 rounded-2xl hover:-translate-y-1 hover:border-emerald-500/50 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-2xl mb-6 shadow-inner group-hover:bg-emerald-500/20 transition-colors">🛡️</div>
                    <h4 class="text-lg font-bold text-white mb-3">Intelligent Risk Management</h4>
                    <p class="text-sm text-gray-400 leading-relaxed mb-6 font-medium">Protect your trading capital with automated risk monitoring protocols that trigger circuit breakers when necessary.</p>
                    <ul class="space-y-2 text-sm text-gray-300 font-medium">
                        <li class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Maximum loss protection</li>
                        <li class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Drawdown monitoring</li>
                        <li class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Risk scoring</li>
                        <li class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Exposure tracking</li>
                    </ul>
                </div>

                {{-- Feature 3 --}}
                <div class="glass-panel p-8 rounded-2xl hover:-translate-y-1 hover:border-purple-500/50 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-400 flex items-center justify-center text-2xl mb-6 shadow-inner group-hover:bg-purple-500/20 transition-colors">📊</div>
                    <h4 class="text-lg font-bold text-white mb-3">Advanced Analytics</h4>
                    <p class="text-sm text-gray-400 leading-relaxed mb-6 font-medium">Understand your trading behaviour through detailed performance insights aggregated from raw market data.</p>
                    <ul class="space-y-2 text-sm text-gray-300 font-medium">
                        <li class="flex items-center gap-2"><span class="text-purple-400">✓</span> Win rate analysis</li>
                        <li class="flex items-center gap-2"><span class="text-purple-400">✓</span> Strategy performance</li>
                        <li class="flex items-center gap-2"><span class="text-purple-400">✓</span> Best trading sessions</li>
                        <li class="flex items-center gap-2"><span class="text-purple-400">✓</span> Currency analysis</li>
                    </ul>
                </div>

                {{-- Feature 4 --}}
                <div class="glass-panel p-8 rounded-2xl hover:-translate-y-1 hover:border-amber-500/50 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-2xl mb-6 shadow-inner group-hover:bg-amber-500/20 transition-colors">🤖</div>
                    <h4 class="text-lg font-bold text-white mb-3">AI Trading Intelligence</h4>
                    <p class="text-sm text-gray-400 leading-relaxed mb-6 font-medium">Receive data-driven recommendations from an integrated Python machine learning engine evaluating 12 risk dimensions.</p>
                    <ul class="space-y-2 text-sm text-gray-300 font-medium">
                        <li class="flex items-center gap-2"><span class="text-amber-400">✓</span> Stake recommendations</li>
                        <li class="flex items-center gap-2"><span class="text-amber-400">✓</span> Performance insights</li>
                        <li class="flex items-center gap-2"><span class="text-amber-400">✓</span> Trading behaviour analysis</li>
                        <li class="flex items-center gap-2"><span class="text-amber-400">✓</span> Growth projections</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================
         SECTION 3: LIVE OPERATIONS CENTRE (COMMAND CENTER)
         ================================================================ --}}
    <section id="operations" class="py-24 bg-[#0B0F19] relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-12">
                <h2 class="text-3xl font-bold text-white tracking-tight mb-2">Your Trading Operation. <span class="text-sky-400">Always Running.</span></h2>
                <p class="text-sm text-gray-400 font-medium max-w-2xl">The Command Centre gives you institutional-grade oversight of your entire ecosystem. Monitor live markets, track system health, and review real-time growth simultaneously.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- Col 1: System Status --}}
                <div class="glass-panel rounded-2xl p-6">
                    <h4 class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-6 flex items-center gap-2">
                        <span class="text-gray-400">🖥️</span> System Status
                    </h4>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-3 bg-gray-900/50 rounded-xl border border-gray-700/50">
                            <span class="text-sm font-bold text-white">Trading Engine</span>
                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-emerald-500/10 border border-emerald-500/20 text-[10px] font-bold uppercase tracking-widest text-emerald-400"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Online</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-gray-900/50 rounded-xl border border-gray-700/50">
                            <span class="text-sm font-bold text-white">Signal Connection</span>
                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-emerald-500/10 border border-emerald-500/20 text-[10px] font-bold uppercase tracking-widest text-emerald-400">Connected</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-gray-900/50 rounded-xl border border-gray-700/50">
                            <span class="text-sm font-bold text-white">Automation</span>
                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-sky-500/10 border border-sky-500/20 text-[10px] font-bold uppercase tracking-widest text-sky-400">Active</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-gray-900/50 rounded-xl border border-gray-700/50">
                            <span class="text-sm font-bold text-white">Database</span>
                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-emerald-500/10 border border-emerald-500/20 text-[10px] font-bold uppercase tracking-widest text-emerald-400">Healthy</span>
                        </div>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-700/50 text-right">
                        <span class="text-[10px] font-mono text-gray-500">Last Update: <span x-text="timeCounter"></span>s ago</span>
                    </div>
                </div>

                {{-- Col 2: Market Monitor --}}
                <div class="glass-panel rounded-2xl p-6 glow-brand">
                    <h4 class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-6 flex items-center gap-2">
                        <span class="text-sky-400">📊</span> Market Monitor
                    </h4>
                    <div class="text-center mb-6">
                        <h5 class="text-2xl font-mono font-bold text-white tracking-tight">EUR/USD OTC</h5>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-sky-400 mt-1 bg-sky-500/10 inline-block px-2 py-0.5 rounded border border-sky-500/20">Momentum Strategy</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div class="bg-gray-900/50 rounded-xl p-3 text-center border border-gray-700/50">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Signals Today</p>
                            <p class="text-xl font-mono font-bold text-white mt-1">42</p>
                        </div>
                        <div class="bg-gray-900/50 rounded-xl p-3 text-center border border-gray-700/50">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Accuracy</p>
                            <p class="text-xl font-mono font-bold text-emerald-400 mt-1">83.3%</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-center gap-4 text-sm font-bold font-mono">
                        <span class="text-emerald-400 bg-emerald-500/10 px-3 py-1 rounded-lg border border-emerald-500/20">35W</span>
                        <span class="text-gray-600">/</span>
                        <span class="text-red-400 bg-red-500/10 px-3 py-1 rounded-lg border border-red-500/20">7L</span>
                    </div>
                </div>

                {{-- Col 3: Account Performance --}}
                <div class="glass-panel rounded-2xl p-6 glow-profit">
                    <h4 class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-6 flex items-center gap-2">
                        <span class="text-emerald-400">💰</span> Account Performance
                    </h4>
                    <div class="mb-6">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1">Live Balance</p>
                        <p class="text-4xl font-mono font-bold text-white tracking-tight">£1,245.80</p>
                    </div>
                    <div class="space-y-3 mb-6">
                        <div class="flex items-center justify-between border-b border-gray-700/50 pb-2">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Today's Profit</span>
                            <span class="text-sm font-mono font-bold text-emerald-400">+£86.40</span>
                        </div>
                        <div class="flex items-center justify-between border-b border-gray-700/50 pb-2">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Weekly Growth</span>
                            <span class="text-sm font-mono font-bold text-emerald-400">+12.4%</span>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between items-end mb-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Goal Progress</span>
                            <span class="text-xs font-mono font-bold text-sky-400">65%</span>
                        </div>
                        <div class="w-full bg-gray-900 rounded-full h-1.5 border border-gray-700">
                            <div class="bg-sky-500 h-1.5 rounded-full shadow-[0_0_10px_rgba(14,165,233,0.8)]" style="width: 65%"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Live Chart Mockup --}}
            <div class="mt-6 glass-panel rounded-2xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-[10px] font-bold uppercase tracking-widest text-gray-500">Live Equity Curve (Simulation)</h4>
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-sky-500"></span>
                    </span>
                </div>
                <div class="h-48 w-full relative">
                    <canvas id="heroChart"></canvas>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================
         SECTION 4 & 5: MONEY MANAGEMENT & ARCHITECTURE
         ================================================================ --}}
    <section id="architecture" class="py-24 bg-gray-900 border-t border-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">

                {{-- Text Content --}}
                <div>
                    <h2 class="text-sm font-bold text-sky-400 uppercase tracking-widest mb-2">Architecture</h2>
                    <h3 class="text-3xl font-bold text-white tracking-tight mb-6">Trade With Discipline, Not Emotion.</h3>
                    <p class="text-sm text-gray-400 font-medium leading-relaxed mb-8">
                        TOS enforces strict money management rules. By removing human psychology from execution, the system maintains stake progression, halts on maximum drawdown, and locks in profits automatically.
                    </p>

                    <div class="space-y-4">
                        <div class="flex items-center gap-4 bg-gray-800/50 p-4 rounded-xl border border-gray-700/50">
                            <div class="h-10 w-10 shrink-0 bg-sky-500/10 border border-sky-500/20 rounded-lg flex items-center justify-center text-sky-400">⚖️</div>
                            <div>
                                <h5 class="text-sm font-bold text-white">Dynamic Stake Sizing</h5>
                                <p class="text-xs text-gray-400 mt-0.5">Flat, Martingale, or Compounding calculations.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 bg-gray-800/50 p-4 rounded-xl border border-gray-700/50">
                            <div class="h-10 w-10 shrink-0 bg-red-500/10 border border-red-500/20 rounded-lg flex items-center justify-center text-red-400">🛑</div>
                            <div>
                                <h5 class="text-sm font-bold text-white">Drawdown Circuit Breakers</h5>
                                <p class="text-xs text-gray-400 mt-0.5">System auto-halts trading if daily loss limits are hit.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Visual Architecture Diagram --}}
                <div class="relative">
                    <div class="absolute inset-0 bg-gradient-to-tr from-sky-500/5 to-purple-500/5 rounded-3xl blur-3xl pointer-events-none"></div>
                    <div class="glass-panel p-8 rounded-3xl relative">
                        <h4 class="text-[10px] font-bold uppercase tracking-widest text-center text-gray-500 mb-8">Infrastructure Flow</h4>

                        <div class="flex flex-col items-center space-y-3">
                            <div class="w-full bg-gray-900/80 border border-gray-700 rounded-lg py-3 text-center text-xs font-bold text-white shadow-inner">📡 Signal Sources</div>
                            <div class="h-6 border-l-2 border-dashed border-gray-600"></div>

                            <div class="w-full bg-sky-500/10 border border-sky-500/30 rounded-lg py-3 text-center text-xs font-bold text-sky-400 shadow-[0_0_15px_rgba(14,165,233,0.1)]">⚙️ Processing Engine</div>
                            <div class="h-6 border-l-2 border-dashed border-sky-500/50"></div>

                            <div class="flex w-full gap-3">
                                <div class="flex-1 bg-emerald-500/10 border border-emerald-500/30 rounded-lg py-3 text-center text-[10px] font-bold uppercase tracking-widest text-emerald-400">🛡️ Risk Layer</div>
                                <div class="flex-1 bg-purple-500/10 border border-purple-500/30 rounded-lg py-3 text-center text-[10px] font-bold uppercase tracking-widest text-purple-400">🤖 AI Logic</div>
                            </div>
                            <div class="h-6 border-l-2 border-dashed border-gray-600"></div>

                            <div class="w-full bg-brand-600 border border-brand-500 rounded-lg py-3 text-center text-xs font-bold text-white shadow-[0_0_20px_rgba(14,165,233,0.3)]">⚡ Broker Execution API</div>
                            <div class="h-6 border-l-2 border-dashed border-gray-600"></div>

                            <div class="w-full bg-gray-900/80 border border-gray-700 rounded-lg py-3 text-center text-xs font-bold text-white shadow-inner">💻 Trader Dashboard</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================
         SECTION 6: SECURITY & RELIABILITY
         ================================================================ --}}
    <section class="py-20 bg-[#0B0F19] border-t border-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-center text-2xl font-bold text-white tracking-tight mb-12">Designed For Continuous Operation</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-gray-800/40 border border-gray-700/50 p-6 rounded-2xl text-center hover:bg-gray-800/60 transition-colors">
                    <div class="text-3xl mb-4">☁️</div>
                    <h5 class="text-sm font-bold text-white mb-2">24/7 Cloud Engine</h5>
                    <p class="text-xs text-gray-400 font-medium">Runs continuously. Your computer does not need to remain open.</p>
                </div>
                <div class="bg-gray-800/40 border border-gray-700/50 p-6 rounded-2xl text-center hover:bg-gray-800/60 transition-colors">
                    <div class="text-3xl mb-4">🔒</div>
                    <h5 class="text-sm font-bold text-white mb-2">Secure Access</h5>
                    <p class="text-xs text-gray-400 font-medium">Encrypted data handling and protected user authentication.</p>
                </div>
                <div class="bg-gray-800/40 border border-gray-700/50 p-6 rounded-2xl text-center hover:bg-gray-800/60 transition-colors">
                    <div class="text-3xl mb-4">🩺</div>
                    <h5 class="text-sm font-bold text-white mb-2">Health Monitoring</h5>
                    <p class="text-xs text-gray-400 font-medium">Real-time system checks ensure API connections are stable.</p>
                </div>
                <div class="bg-gray-800/40 border border-gray-700/50 p-6 rounded-2xl text-center hover:bg-gray-800/60 transition-colors">
                    <div class="text-3xl mb-4">📝</div>
                    <h5 class="text-sm font-bold text-white mb-2">Audit History</h5>
                    <p class="text-xs text-gray-400 font-medium">Complete unalterable records of signals, trades, and actions.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================
         SECTION 7: CTA & FOOTER
         ================================================================ --}}
    <section class="py-24 relative overflow-hidden border-t border-gray-800">
        <div class="absolute inset-0 bg-gradient-to-b from-sky-900/20 to-[#111827]"></div>
        <div class="max-w-4xl mx-auto px-4 text-center relative z-10">
            <h2 class="text-4xl font-black text-white tracking-tight mb-6">Take Control Of Your Trading Operations.</h2>
            <p class="text-base text-sky-200/70 mb-10 font-medium max-w-2xl mx-auto">
                Move away from manual, emotional workflows. Deploy an intelligent automated trading environment that works for you.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ route('register') }}" class="w-full sm:w-auto inline-flex justify-center items-center rounded-xl bg-sky-600 px-8 py-4 text-sm font-bold text-white shadow-[0_0_20px_rgba(14,165,233,0.4)] hover:bg-sky-500 transition-all">
                    Create Account
                </a>
                <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex justify-center items-center rounded-xl glass-panel px-8 py-4 text-sm font-bold text-white hover:bg-gray-800 transition-all">
                    Launch Dashboard
                </a>
            </div>
        </div>
    </section>

    <footer class="bg-[#0B0F19] py-8 border-t border-gray-800 text-center">
        <div class="max-w-7xl mx-auto px-4">
            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-600">
                &copy; {{ date('Y') }} Trading Operating System (TOS). All rights reserved.
            </p>
            <p class="text-[10px] text-gray-700 mt-2 max-w-lg mx-auto">
                Trading involves high risk and may not be suitable for all investors. Past performance is not indicative of future results.
            </p>
        </div>
    </footer>

    {{-- ================================================================
         SCRIPTS: Simulation Data & Charts
         ================================================================ --}}
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('tosSimulation', () => ({
                timeCounter: 0,
                metrics: {
                    signals: 12458,
                    trades: 8942
                },
                liveFeed: [
                    { id: 1, asset: 'EUR/USD OTC', dir: 'BUY', time: '10:35:00', status: 'WIN', pnl: '+£8.40' },
                    { id: 2, asset: 'GBP/USD', dir: 'SELL', time: '10:32:15', status: 'PROCESSING', pnl: '' },
                    { id: 3, asset: 'USD/JPY OTC', dir: 'BUY', time: '10:28:40', status: 'LOSS', pnl: '-£10.00' }
                ],
                assets: ['EUR/USD', 'GBP/USD', 'USD/JPY', 'AUD/CAD', 'XAU/USD'],
                init() {
                    // Update timer
                    setInterval(() => {
                        this.timeCounter = (this.timeCounter + 1) % 5;
                    }, 1000);

                    // Increment stats randomly
                    setInterval(() => {
                        if(Math.random() > 0.4) {
                            this.metrics.signals++;
                            if(Math.random() > 0.3) {
                                this.metrics.trades++;
                            }
                        }
                    }, 2500);

                    // Simulate Live Feed
                    setInterval(() => {
                        const isWin = Math.random() > 0.3; // 70% win rate sim
                        const newTrade = {
                            id: Date.now(),
                            asset: this.assets[Math.floor(Math.random() * this.assets.length)] + (Math.random() > 0.5 ? ' OTC' : ''),
                            dir: Math.random() > 0.5 ? 'BUY' : 'SELL',
                            time: new Date().toLocaleTimeString('en-GB'),
                            status: 'PROCESSING',
                            pnl: ''
                        };

                        this.liveFeed.unshift(newTrade);
                        if(this.liveFeed.length > 4) this.liveFeed.pop();

                        // Resolve trade after a few seconds
                        setTimeout(() => {
                            const tradeIndex = this.liveFeed.findIndex(t => t.id === newTrade.id);
                            if(tradeIndex !== -1) {
                                this.liveFeed[tradeIndex].status = isWin ? 'WIN' : 'LOSS';
                                this.liveFeed[tradeIndex].pnl = isWin ? '+£8.40' : '-£10.00';
                            }
                        }, 4000);

                    }, 3500);

                    // Initialize Chart
                    this.initChart();
                },
                initChart() {
                    const ctx = document.getElementById('heroChart').getContext('2d');

                    // Gradient fill
                    let gradient = ctx.createLinearGradient(0, 0, 0, 200);
                    gradient.addColorStop(0, 'rgba(14, 165, 233, 0.4)');
                    gradient.addColorStop(1, 'rgba(14, 165, 233, 0)');

                    const data = [1000, 1020, 1015, 1050, 1080, 1070, 1120, 1150, 1190, 1180, 1245];
                    const labels = Array.from({length: 11}, (_, i) => `T-${10-i}`);

                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Equity',
                                data: data,
                                borderColor: '#0ea5e9', // sky-500
                                backgroundColor: gradient,
                                borderWidth: 2,
                                pointRadius: 0,
                                fill: true,
                                tension: 0.4
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false }, tooltip: { enabled: false } },
                            scales: {
                                x: { display: false },
                                y: { display: false, min: 950 }
                            },
                            animation: { duration: 2000, easing: 'easeOutQuart' }
                        }
                    });
                }
            }));
        });
    </script>
</body>
</html>
