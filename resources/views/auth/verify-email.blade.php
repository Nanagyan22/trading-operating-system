@extends('layouts.guest')
@section('page-title', 'Verify Email')

@section('content')
<!-- Premium card with glassmorphism backdrop blur -->
<div class="bg-[#1f2937]/40 backdrop-blur-md border border-[#374151]/60 rounded-2xl shadow-2xl p-8 relative overflow-hidden text-center">

    <!-- Subtle top glow effect using EXACT Primary #0ea5e9 -->
    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

    <!-- Centered Icon Box (Primary #0ea5e9) -->
    <div class="w-16 h-16 bg-[#0ea5e9]/10 border border-[#0ea5e9]/20 text-[#0ea5e9] shadow-[0_0_15px_rgba(14,165,233,0.2)] rounded-2xl flex items-center justify-center mx-auto mb-6">
        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
    </div>

    <!-- Header uses White for strong contrast -->
    <h2 class="text-2xl font-bold text-white tracking-tight mb-2">Check your email</h2>

    <!-- Description uses Slate-400 for comfortable reading -->
    <p class="text-sm text-slate-400 font-medium mb-6 leading-relaxed">
        Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you?
    </p>

    <!-- Success Message using Profit Green #10b981 -->
    @if (session('status') == 'verification-link-sent')
        <div class="mb-6 text-sm font-medium text-[#10b981] p-3 bg-[#10b981]/10 border border-[#10b981]/20 rounded-lg flex items-start text-left">
            <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>A new verification link has been sent to the email address you provided.</span>
        </div>
    @endif

    <!-- Resend Email Form -->
    <form action="{{ route('verification.send') }}" method="POST">
        @csrf
        <!-- Solid #0ea5e9 Button (Hover is your Dark Accent #0284c7) -->
        <button type="submit" class="w-full relative group overflow-hidden rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] transition-colors duration-300">
            <div class="relative flex items-center justify-center py-3.5 px-4 font-semibold text-white shadow-[0_0_20px_rgba(14,165,233,0.3)] group-hover:shadow-[0_0_25px_rgba(14,165,233,0.5)] transition-all">
                Resend Verification Email
                <svg class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
            </div>
        </button>
    </form>

    <!-- Logout Form -->
    <form action="{{ route('logout') }}" method="POST" class="mt-6 border-t border-[#374151]/60 pt-6">
        @csrf
        <!-- Link uses Primary #0ea5e9 -->
        <button type="submit" class="font-bold text-sm text-[#0ea5e9] hover:text-[#0284c7] hover:underline transition-colors">
            Log Out
        </button>
    </form>
</div>
@endsection
