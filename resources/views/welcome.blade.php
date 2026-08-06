<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TOS | Intelligent Trading Engine v1.0</title>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800,900|jetbrains-mono:400,700" rel="stylesheet" />

    {{-- Tailwind & Plugins --}}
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
        .text-gradient { background: linear-gradient(to right, #38bdf8, #0ea5e9); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

        /* Animations */
        .trade-enter { animation: slideIn 0.4s ease-out forwards; }
        .log-enter { animation: fadeIn 0.3s ease-out forwards; }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateX(-5px); }
            to { opacity: 1; transform: translateX(0); }
        }
    </style>
</head>
<body class="antialiased selection:bg-[#0ea5e9] selection:text-white" x-data="tosSimulation()">

    {{-- ================================================================
         NAVIGATION
         ================================================================ --}}
    <nav class="fixed top-0 w-full z-50 glass-panel border-b border-[#374151]/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9] text-xl shadow-[0_0_15px_rgba(14,165,233,0.2)]">
                        ⚡
                    </div>
                    <div>
                        <span class="font-black text-xl tracking-tight text-white block leading-none">TOS</span>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#0ea5e9] block leading-none mt-1">Trading OS</span>
                    </div>
                </div>

                <div class="hidden md:flex space-x-8">
                    <a href="#philosophy" class="text-sm font-semibold text-slate-300 hover:text-[#0ea5e9] transition-colors">Philosophy</a>
                    <a href="#engine" class="text-sm font-semibold text-slate-300 hover:text-[#0ea5e9] transition-colors">The Engine</a>
                    <a href="#architecture" class="text-sm font-semibold text-slate-300 hover:text-[#0ea5e9] transition-colors">Architecture</a>
                </div>

                <div class="flex items-center space-x-4">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="text-sm font-bold text-white bg-[#1f2937] border border-[#374151]/60 hover:bg-[#374151] px-5 py-2.5 rounded-xl transition-all shadow-md">Go to Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-bold text-slate-300 hover:text-white transition-colors hidden sm:block">Sign In</a>
                        <a href="{{ route('register') }}" class="text-sm font-bold text-white bg-[#0ea5e9] hover:bg-[#0284c7] px-5 py-2.5 rounded-xl shadow-[0_0_15px_rgba(14,165,233,0.3)] hover:shadow-[0_0_20px_rgba(14,165,233,0.5)] transition-all">Create Account</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    {{-- ================================================================
         HERO SECTION
         ================================================================ --}}
    <section class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden border-b border-[#374151]/60">
        {{-- Background Effects --}}
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-[#0ea5e9]/10 rounded-full mix-blend-screen filter blur-[100px] animate-pulse"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-[#10b981]/10 rounded-full mix-blend-screen filter blur-[100px] animate-pulse" style="animation-delay: 2s;"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">

                {{-- Hero Copy --}}
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9] text-xs font-bold uppercase tracking-widest mb-6 shadow-inner">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#38bdf8] opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-[#0ea5e9]"></span>
                        </span>
                        Engine v1.0 Live
                    </div>

                    <h1 class="text-5xl lg:text-6xl font-black tracking-tight text-white mb-6 leading-tight">
                        Capital Preservation First. <br />
                        <span class="text-gradient">Consistent Growth Second.</span>
                    </h1>

                    <p class="text-lg text-slate-400 mb-8 leading-relaxed font-medium">
                        The Trading Operating System (TOS) is an intelligent trading assistant. It dynamically sizes positions, models worst-case M3 scenarios, and shifts autonomously between Normal, Recovery, and Confidence modes to protect your capital.
                    </p>

                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="{{ route('register') }}" class="inline-flex justify-center items-center gap-2 rounded-xl bg-[#0ea5e9] px-8 py-4 text-sm font-bold text-white shadow-[0_0_20px_rgba(14,165,233,0.4)] hover:bg-[#0284c7] hover:-translate-y-0.5 transition-all">
                            Start Trading Smarter
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                        </a>
                        <a href="#engine" class="inline-flex justify-center items-center gap-2 rounded-xl glass-panel px-8 py-4 text-sm font-bold text-white hover:bg-[#1f2937] transition-all">
                            Explore The Engine
                        </a>
                    </div>
                </div>

                {{-- Hero Visual - LIVE AI PROCESSING TERMINAL --}}
                <div class="relative w-full">
                    <div class="glass-panel rounded-2xl p-6 glow-brand relative overflow-hidden flex flex-col h-[520px]">
                        <div class="absolute inset-0 bg-gradient-to-br from-[#0ea5e9]/5 to-transparent pointer-events-none"></div>

                        {{-- Terminal Header --}}
                        <div class="flex items-center justify-between mb-4 border-b border-[#374151]/60 pb-4 shrink-0">
                            <h3 class="text-sm font-bold text-white uppercase tracking-widest flex items-center gap-2">
                                <span class="text-[#0ea5e9]">⚡</span> Decision Engine Pipeline
                            </h3>
                            <div class="flex gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[10px] font-bold uppercase tracking-widest bg-[#1f2937] text-slate-300 border border-[#374151]/60">
                                    Risk Score: <span class="text-white" x-text="metrics.riskScore"></span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[10px] font-bold uppercase tracking-widest bg-[#10b981]/10 text-[#10b981] ring-1 ring-inset ring-[#10b981]/30">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#10b981] animate-pulse"></span> Active
                                </span>
                            </div>
                        </div>

                        {{-- ANIMATED TERMINAL: AI Thought Process --}}
                        <div class="bg-[#0b0f19] rounded-xl border border-[#374151]/60 p-4 mb-4 h-[180px] overflow-hidden shadow-inner flex flex-col font-mono text-[11px] leading-relaxed shrink-0">

                            {{-- Waiting State --}}
                            <div x-show="!processingSignal" class="flex h-full items-center justify-center text-slate-500 animate-pulse">
                                [Awaiting Market Signal...]
                            </div>

                            {{-- Processing State --}}
                            <div x-show="processingSignal" class="space-y-1.5">
                                <template x-for="(log, index) in logLines" :key="index">
                                    <div class="log-enter flex items-start gap-2">
                                        <span class="text-[#374151]">>></span>
                                        <span :class="{
                                            'text-[#0ea5e9]': log.includes('SIGNAL'),
                                            'text-amber-400': log.includes('RISK'),
                                            'text-purple-400': log.includes('STRATEGY'),
                                            'text-slate-300': log.includes('SIZING'),
                                            'text-[#10b981] font-bold': log.includes('EXECUTION')
                                        }" x-html="log"></span>
                                    </div>
                                </template>
                                <div x-show="isThinking" class="flex items-center gap-1 text-slate-500 mt-1">
                                    <span class="animate-bounce">.</span>
                                    <span class="animate-bounce" style="animation-delay: 0.1s">.</span>
                                    <span class="animate-bounce" style="animation-delay: 0.2s">.</span>
                                </div>
                            </div>
                        </div>

                        {{-- LIVE TRADE FEED (The Classic View) --}}
                        <div class="flex-1 overflow-hidden flex flex-col">
                            <h4 class="text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2 shrink-0 border-b border-[#374151]/60 pb-2">Live Executions</h4>
                            <div class="space-y-2 overflow-hidden custom-scrollbar flex-1 pb-2 pr-1">
                                <template x-for="trade in liveFeed" :key="trade.id">
                                    <div class="trade-enter flex items-center justify-between bg-[#111827]/60 border border-[#374151]/60 rounded-lg px-4 py-2.5 shadow-sm">
                                        <div>
                                            <p class="font-mono font-bold text-white text-xs" x-text="trade.asset"></p>
                                            <p class="text-[10px] text-slate-500 mt-0.5">Mode: <span class="text-purple-400 font-semibold" x-text="trade.mode"></span></p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="px-2 py-1 rounded text-[10px] font-bold uppercase tracking-widest border shadow-inner"
                                                  :class="trade.dir === 'BUY' ? 'bg-[#10b981]/10 text-[#10b981] border-[#10b981]/20' : 'bg-red-500/10 text-red-400 border-red-500/20'"
                                                  x-text="trade.dir"></span>
                                            <div class="text-right w-16">
                                                <span class="text-[10px] font-bold uppercase tracking-widest"
                                                      :class="trade.status === 'WIN' ? 'text-[#10b981]' : (trade.status === 'LOSS' ? 'text-red-400' : 'text-[#0ea5e9]')"
                                                      x-text="trade.status"></span>
                                                <p x-show="trade.pnl" class="font-mono font-bold text-xs"
                                                   :class="trade.pnl.includes('+') ? 'text-[#10b981]' : 'text-red-400'"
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
         SECTION 2: CORE PHILOSOPHY
         ================================================================ --}}
    <section id="philosophy" class="py-24 bg-[#0f172a] border-b border-[#374151]/60 relative z-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <h2 class="text-sm font-bold text-[#0ea5e9] uppercase tracking-widest mb-2">The Philosophy</h2>
                <h3 class="text-3xl font-bold text-white tracking-tight">Statistics Before Emotion</h3>
                <p class="mt-4 text-sm text-slate-400 font-medium leading-relaxed">
                    TOS operates like a professional fund manager. Every trading decision is explainable, measurable, and mathematically verified. We do not just ask "Should I trade?", we ask "Can I survive the worst-case scenario?"
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Feature 1 --}}
                <div class="glass-panel p-8 rounded-2xl hover:-translate-y-1 hover:border-[#0ea5e9]/50 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 text-[#0ea5e9] flex items-center justify-center text-2xl mb-6 shadow-inner group-hover:bg-[#0ea5e9]/20 transition-colors">🛡️</div>
                    <h4 class="text-lg font-bold text-white mb-3">Worst Case First Rule</h4>
                    <p class="text-sm text-slate-400 leading-relaxed font-medium">
                        Before every signal, the engine assumes the trade will reach an M3 loss. It strictly reserves capital for the current cycle, next cycles, and emergency reserves. It only risks mathematically safe capital.
                    </p>
                </div>

                {{-- Feature 2 --}}
                <div class="glass-panel p-8 rounded-2xl hover:-translate-y-1 hover:border-[#10b981]/50 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-[#10b981]/10 border border-[#10b981]/30 text-[#10b981] flex items-center justify-center text-2xl mb-6 shadow-inner group-hover:bg-[#10b981]/20 transition-colors">⚖️</div>
                    <h4 class="text-lg font-bold text-white mb-3">Dynamic Position Sizing</h4>
                    <p class="text-sm text-slate-400 leading-relaxed font-medium">
                        Trade size is never fixed. Every signal solves for your current balance, reserved capital, and session risk to dynamically calculate the safest maximum first trade and optimal Martingale sequence.
                    </p>
                </div>

                {{-- Feature 3 --}}
                <div class="glass-panel p-8 rounded-2xl hover:-translate-y-1 hover:border-purple-500/50 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-purple-500/10 border border-purple-500/30 text-purple-400 flex items-center justify-center text-2xl mb-6 shadow-inner group-hover:bg-purple-500/20 transition-colors">🧠</div>
                    <h4 class="text-lg font-bold text-white mb-3">5 Intelligent Strategy Modes</h4>
                    <p class="text-sm text-slate-400 leading-relaxed font-medium">
                        The system autonomously shifts between Normal, Recovery, Confidence, Carry Forward, and Emergency modes. Recovery is calculated and graduated—never based on emotional doubling.
                    </p>
                </div>

                {{-- Feature 4 --}}
                <div class="glass-panel p-8 rounded-2xl hover:-translate-y-1 hover:border-amber-500/50 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 flex items-center justify-center text-2xl mb-6 shadow-inner group-hover:bg-amber-500/20 transition-colors">💬</div>
                    <h4 class="text-lg font-bold text-white mb-3">LLM Feedback Engine</h4>
                    <p class="text-sm text-slate-400 leading-relaxed font-medium">
                        The AI does not execute trades—it interprets them. Our Large Language Model explains every mathematical decision made by the Risk Engine in plain English, acting as your automated trading coach.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================
         SECTION 3: THE ENGINE
         ================================================================ --}}
    <section id="engine" class="py-24 bg-[#111827] relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-12">
                <h2 class="text-3xl font-bold text-white tracking-tight mb-2">Live Session Intelligence. <span class="text-[#0ea5e9]">Calculated Every Tick.</span></h2>
                <p class="text-sm text-slate-400 font-medium max-w-2xl">
                    Every trading session starts fresh. The engine continuously calculates your Risk Score, Survival Index, and Recovery Debt to adjust strategies dynamically.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Col 1: Risk Engine --}}
                <div class="glass-panel rounded-2xl p-6 border-t-4 border-t-amber-500">
                    <h4 class="text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-6 flex items-center gap-2">
                        <span>🛑</span> Risk Engine Data
                    </h4>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-3 bg-[#111827]/60 rounded-xl border border-[#374151]/60">
                            <span class="text-sm font-bold text-slate-300">Reserved Capital</span>
                            <span class="text-sm font-mono font-bold text-amber-400">£300.00</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-[#111827]/60 rounded-xl border border-[#374151]/60">
                            <span class="text-sm font-bold text-slate-300">Emergency Reserve</span>
                            <span class="text-sm font-mono font-bold text-amber-400">£100.00</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-[#111827]/60 rounded-xl border border-[#374151]/60">
                            <span class="text-sm font-bold text-slate-300">Max Safe Exposure</span>
                            <span class="text-sm font-mono font-bold text-white">£45.50</span>
                        </div>
                    </div>
                </div>

                {{-- Col 2: Analytics --}}
                <div class="glass-panel rounded-2xl p-6 glow-brand border-t-4 border-t-[#0ea5e9]">
                    <h4 class="text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-6 flex items-center gap-2">
                        <span class="text-[#0ea5e9]">📊</span> Historical Analytics Engine
                    </h4>
                    <div class="text-center mb-6">
                        <h5 class="text-2xl font-mono font-bold text-white tracking-tight">Monte Carlo</h5>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-[#0ea5e9] mt-1 bg-[#0ea5e9]/10 inline-block px-2 py-0.5 rounded border border-[#0ea5e9]/30">Thousands of Futures Tested</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div class="bg-[#111827]/60 rounded-xl p-3 text-center border border-[#374151]/60">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Optimal M-Multiplier</p>
                            <p class="text-xl font-mono font-bold text-white mt-1">2.1x</p>
                        </div>
                        <div class="bg-[#111827]/60 rounded-xl p-3 text-center border border-[#374151]/60">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Recovery Success</p>
                            <p class="text-xl font-mono font-bold text-[#10b981] mt-1">94.2%</p>
                        </div>
                    </div>
                </div>

                {{-- Col 3: Session Intelligence --}}
                <div class="glass-panel rounded-2xl p-6 glow-profit border-t-4 border-t-[#10b981]">
                    <h4 class="text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-6 flex items-center gap-2">
                        <span class="text-[#10b981]">🎯</span> Session Intelligence
                    </h4>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-3 bg-[#111827]/60 rounded-xl border border-[#374151]/60">
                            <span class="text-sm font-bold text-slate-300">Session Status</span>
                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-[#10b981]/10 border border-[#10b981]/30 text-[10px] font-bold uppercase tracking-widest text-[#10b981]"><span class="h-1.5 w-1.5 rounded-full bg-[#10b981] animate-pulse"></span> Excellent</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-[#111827]/60 rounded-xl border border-[#374151]/60">
                            <span class="text-sm font-bold text-slate-300">Expected Win Rate</span>
                            <span class="text-sm font-mono font-bold text-white">82.5%</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-[#111827]/60 rounded-xl border border-[#374151]/60">
                            <span class="text-sm font-bold text-slate-300">Session Profit</span>
                            <span class="text-sm font-mono font-bold text-[#10b981]">+£86.40</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================
         SECTION 4: ARCHITECTURE DIAGRAM (ANIMATED)
         ================================================================ --}}
    <section id="architecture" class="py-24 bg-[#0f172a] border-t border-[#374151]/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
                {{-- Text Content --}}
                <div>
                    <h2 class="text-sm font-bold text-[#0ea5e9] uppercase tracking-widest mb-2">Architecture</h2>
                    <h3 class="text-3xl font-bold text-white tracking-tight mb-6">Trade With Discipline. <br>Explain Every Action.</h3>
                    <p class="text-sm text-slate-400 font-medium leading-relaxed mb-8">
                        The TOS infrastructure routes every signal through severe mathematical scrutiny before it reaches the broker. We strip away human psychology to ensure maximum capital protection.
                    </p>

                    <div class="space-y-4">
                        <div class="flex items-center gap-4 bg-[#111827]/50 p-4 rounded-xl border border-[#374151]/60">
                            <div class="h-10 w-10 shrink-0 bg-[#0ea5e9]/10 border border-[#0ea5e9]/30 rounded-lg flex items-center justify-center text-[#0ea5e9]">🔍</div>
                            <div>
                                <h5 class="text-sm font-bold text-white">Monte Carlo Validation</h5>
                                <p class="text-xs text-slate-400 mt-0.5">Tests signals against thousands of historical futures.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 bg-[#111827]/50 p-4 rounded-xl border border-[#374151]/60">
                            <div class="h-10 w-10 shrink-0 bg-[#10b981]/10 border border-[#10b981]/30 rounded-lg flex items-center justify-center text-[#10b981]">🛡️</div>
                            <div>
                                <h5 class="text-sm font-bold text-white">Risk & Survival Engine</h5>
                                <p class="text-xs text-slate-400 mt-0.5">Calculates safe exposure and validates M3 worst-case limits.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 bg-[#111827]/50 p-4 rounded-xl border border-[#374151]/60">
                            <div class="h-10 w-10 shrink-0 bg-purple-500/10 border border-purple-500/30 rounded-lg flex items-center justify-center text-purple-400">🤖</div>
                            <div>
                                <h5 class="text-sm font-bold text-white">LLM Decision Explainer</h5>
                                <p class="text-xs text-slate-400 mt-0.5">Translates mathematical strategy shifts into readable logic.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Animated Visual Architecture Diagram --}}
                <div class="relative" x-data="architectureFlow()">
                    <div class="absolute inset-0 bg-gradient-to-tr from-[#0ea5e9]/10 to-purple-500/10 rounded-3xl blur-3xl pointer-events-none"></div>
                    <div class="glass-panel p-8 rounded-3xl relative">
                        <h4 class="text-[10px] font-bold uppercase tracking-widest text-center text-slate-400 mb-8">Infrastructure Flow (Live)</h4>

                        <div class="flex flex-col items-center space-y-3 relative">

                            <!-- Block 1: Signal -->
                            <div class="w-full bg-[#111827]/80 border rounded-lg py-3 text-center text-xs font-bold transition-all duration-300"
                                 :class="activeStep === 1 ? 'border-slate-300 text-white scale-105 shadow-[0_0_15px_rgba(203,213,225,0.3)] ring-2 ring-slate-300 ring-offset-2 ring-offset-[#0f172a]' : 'border-[#374151]/60 text-slate-400 opacity-60'">
                                📡 Signal Sources
                            </div>

                            <div class="h-6 border-l-2 border-dashed transition-colors duration-300" :class="activeStep >= 1 ? 'border-slate-400' : 'border-[#374151]'"></div>

                            <!-- Block 2: Risk & MC -->
                            <div class="flex w-full gap-3">
                                <div class="flex-1 bg-amber-500/10 border rounded-lg py-3 text-center text-[10px] font-bold uppercase tracking-widest transition-all duration-300"
                                     :class="activeStep === 2 ? 'border-amber-400 text-amber-300 scale-105 shadow-[0_0_15px_rgba(251,191,36,0.3)] ring-2 ring-amber-400 ring-offset-2 ring-offset-[#0f172a]' : 'border-amber-500/30 text-amber-500/60 opacity-60'">
                                     📉 Monte Carlo
                                </div>
                                <div class="flex-1 bg-[#10b981]/10 border rounded-lg py-3 text-center text-[10px] font-bold uppercase tracking-widest transition-all duration-300"
                                     :class="activeStep === 2 ? 'border-[#10b981] text-[#34d399] scale-105 shadow-[0_0_15px_rgba(16,185,129,0.3)] ring-2 ring-[#10b981] ring-offset-2 ring-offset-[#0f172a]' : 'border-[#10b981]/30 text-[#10b981]/60 opacity-60'">
                                     🛡️ Risk Engine
                                </div>
                            </div>

                            <div class="h-6 border-l-2 border-dashed transition-colors duration-300" :class="activeStep >= 2 ? 'border-[#10b981]' : 'border-[#374151]'"></div>

                            <!-- Block 3: Decision Engine -->
                            <div class="w-full bg-[#0ea5e9]/10 border rounded-lg py-3 text-center text-xs font-bold transition-all duration-300"
                                 :class="activeStep === 3 ? 'border-[#0ea5e9] text-[#38bdf8] scale-105 shadow-[0_0_20px_rgba(14,165,233,0.4)] ring-2 ring-[#0ea5e9] ring-offset-2 ring-offset-[#0f172a]' : 'border-[#0ea5e9]/30 text-[#0ea5e9]/60 opacity-60'">
                                ⚙️ Intelligent Decision Engine
                            </div>

                            <div class="h-6 border-l-2 border-dashed transition-colors duration-300" :class="activeStep >= 3 ? 'border-[#0ea5e9]' : 'border-[#374151]'"></div>

                            <!-- Block 4: Execution & Feedback -->
                            <div class="flex w-full gap-3">
                                <div class="flex-1 bg-purple-500/10 border rounded-lg py-3 text-center text-[10px] font-bold uppercase tracking-widest transition-all duration-300"
                                     :class="activeStep === 4 ? 'border-purple-400 text-purple-300 scale-105 shadow-[0_0_15px_rgba(168,85,247,0.3)] ring-2 ring-purple-400 ring-offset-2 ring-offset-[#0f172a]' : 'border-purple-500/30 text-purple-500/60 opacity-60'">
                                     🤖 LLM Feedback
                                </div>
                                <div class="flex-1 border rounded-lg py-3 text-center text-[10px] font-bold uppercase tracking-widest transition-all duration-300"
                                     :class="activeStep === 4 ? 'bg-[#10b981] border-[#10b981] text-white scale-105 shadow-[0_0_15px_rgba(16,185,129,0.5)] ring-2 ring-[#10b981] ring-offset-2 ring-offset-[#0f172a]' : 'bg-[#1f2937] border-[#0ea5e9]/40 text-slate-400 opacity-60'">
                                     ⚡ Broker API
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================================
         SECTION 5: CTA & FOOTER
         ================================================================ --}}
    <section class="py-24 relative overflow-hidden border-t border-[#374151]/60 bg-[#111827]">
        <div class="absolute inset-0 bg-gradient-to-b from-[#0ea5e9]/10 to-[#111827]"></div>
        <div class="max-w-4xl mx-auto px-4 text-center relative z-10">
            <h2 class="text-4xl font-black text-white tracking-tight mb-6">Take Control Of Your Capital.</h2>
            <p class="text-base text-slate-300 mb-10 font-medium max-w-2xl mx-auto">
                Deploy an intelligent automated trading environment that prioritizes your account's survival and mathematically explains every step to growth.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ route('register') }}" class="w-full sm:w-auto inline-flex justify-center items-center rounded-xl bg-[#0ea5e9] px-8 py-4 text-sm font-bold text-white shadow-[0_0_20px_rgba(14,165,233,0.4)] hover:bg-[#0284c7] transition-all">
                    Create Account
                </a>
                <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex justify-center items-center rounded-xl glass-panel px-8 py-4 text-sm font-bold text-white hover:bg-[#1f2937] transition-all">
                    Launch Dashboard
                </a>
            </div>
        </div>
    </section>

    <footer class="bg-[#0f172a] py-8 border-t border-[#374151]/60 text-center">
        <div class="max-w-7xl mx-auto px-4">
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                &copy; {{ date('Y') }} Trading Operating System (TOS) Engine v1.0. All rights reserved.
            </p>
            <p class="text-[10px] text-slate-600 mt-2 max-w-lg mx-auto">
                Trading involves high risk and may not be suitable for all investors. Past performance is not indicative of future results. The system is a tool, not financial advice.
            </p>
        </div>
    </footer>

    {{-- ================================================================
         SCRIPTS: Live Pipeline & Architecture Animation
         ================================================================ --}}
    <script>
        document.addEventListener('alpine:init', () => {

            // 1. Architecture Flow Animation
            Alpine.data('architectureFlow', () => ({
                activeStep: 0,
                init() {
                    this.startLoop();
                },
                sleep(ms) {
                    return new Promise(resolve => setTimeout(resolve, ms));
                },
                async startLoop() {
                    while(true) {
                        this.activeStep = 1; // Signal Source
                        await this.sleep(800);
                        this.activeStep = 2; // Risk & Monte Carlo
                        await this.sleep(800);
                        this.activeStep = 3; // Decision Engine
                        await this.sleep(800);
                        this.activeStep = 4; // Broker & LLM
                        await this.sleep(1500);
                        this.activeStep = 0; // Reset
                        await this.sleep(1500); // Wait before next cycle
                    }
                }
            }));

            // 2. Terminal & Chart Simulation
            Alpine.data('tosSimulation', () => ({
                metrics: { riskScore: 86 },
                assets: ['EUR/USD', 'GBP/USD', 'USD/JPY', 'AUD/CAD', 'XAU/USD'],

                // Pipeline Animation State
                processingSignal: false,
                isThinking: false,
                logLines: [],

                // Live Trades Array
                liveFeed: [
                    { id: 3, asset: 'GBP/USD OTC', mode: 'Normal', dir: 'SELL', time: '10:32:15', status: 'WIN', pnl: '+£9.20' },
                    { id: 2, asset: 'XAU/USD', mode: 'Confidence', dir: 'BUY', time: '10:28:40', status: 'WIN', pnl: '+£14.50' },
                    { id: 1, asset: 'EUR/USD OTC', mode: 'Recovery', dir: 'BUY', time: '10:15:00', status: 'LOSS', pnl: '-£10.00' }
                ],

                init() {
                    this.initChart();
                    setTimeout(() => {
                        this.simulatePipeline();
                    }, 2000);
                },

                sleep(ms) {
                    return new Promise(resolve => setTimeout(resolve, ms));
                },

                async simulatePipeline() {
                    while(true) {
                        const asset = this.assets[Math.floor(Math.random() * this.assets.length)] + (Math.random() > 0.5 ? ' OTC' : '');
                        const dir = Math.random() > 0.5 ? 'BUY' : 'SELL';
                        const modes = ['Normal', 'Confidence', 'Recovery'];
                        const mode = modes[Math.floor(Math.random() * modes.length)];
                        const stake = (Math.random() * 15 + 5).toFixed(2);

                        this.processingSignal = true;
                        this.isThinking = true;
                        this.logLines = [];

                        await this.sleep(600);
                        this.logLines.push(`[SIGNAL] Received: ${asset} ${dir}`);

                        await this.sleep(1200);
                        this.logLines.push(`[RISK] Modeling M3 Worst-Case... Passed. Capital reserved.`);

                        await this.sleep(1000);
                        this.logLines.push(`[STRATEGY] Mode selected: <span class="font-bold">${mode} Mode</span>.`);

                        await this.sleep(1000);
                        this.logLines.push(`[SIZING] Dynamic max first trade set to: £${stake}`);

                        await this.sleep(800);
                        this.logLines.push(`[EXECUTION] Routing to broker API...`);

                        await this.sleep(600);
                        this.isThinking = false;
                        await this.sleep(400);

                        this.processingSignal = false;

                        const newTradeId = Date.now();
                        const newTrade = {
                            id: newTradeId,
                            asset: asset,
                            mode: mode,
                            dir: dir,
                            time: new Date().toLocaleTimeString('en-GB'),
                            status: 'PROCESSING',
                            pnl: ''
                        };

                        this.liveFeed.unshift(newTrade);
                        if(this.liveFeed.length > 5) this.liveFeed.pop();

                        this.resolveTrade(newTradeId, stake);

                        const nextDelay = Math.floor(Math.random() * 3000) + 3000;
                        await this.sleep(nextDelay);
                    }
                },

                resolveTrade(id, stake) {
                    setTimeout(() => {
                        const idx = this.liveFeed.findIndex(t => t.id === id);
                        if(idx !== -1) {
                            const isWin = Math.random() > 0.3; // 70% win rate sim
                            this.liveFeed[idx].status = isWin ? 'WIN' : 'LOSS';
                            this.liveFeed[idx].pnl = isWin ? `+£${(stake * 0.82).toFixed(2)}` : `-£${stake}`;
                        }
                    }, 4000);
                },

                initChart() {
                    const ctx = document.getElementById('heroChart').getContext('2d');

                    let gradient = ctx.createLinearGradient(0, 0, 0, 150);
                    gradient.addColorStop(0, 'rgba(14, 165, 233, 0.4)');
                    gradient.addColorStop(1, 'rgba(14, 165, 233, 0)');

                    const data = [1000, 1005, 1002, 1018, 1025, 1021, 1040, 1055, 1050, 1075, 1100];
                    const labels = Array.from({length: 11}, (_, i) => `T-${10-i}`);

                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Capital',
                                data: data,
                                borderColor: '#0ea5e9',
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
                                y: { display: false, min: 980 }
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
