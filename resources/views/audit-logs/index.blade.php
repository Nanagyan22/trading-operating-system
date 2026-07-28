{{-- resources/views/audit-logs/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Audit Logs — Security Events')

@section('content')

<div class="space-y-6 max-w-7xl mx-auto px-4 py-8 sm:px-6 lg:px-8">

    {{-- ═══════════════════════════════════════════
         PAGE HEADER
    ═══════════════════════════════════════════ --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-2">
      <div>
        <!-- Header Text #0284c7 -->
        <h1 class="text-2xl font-bold tracking-tight text-[#0284c7]">
          Security Audit Log
        </h1>
        <!-- Desc Text #0284c7 -->
        <p class="mt-1 text-sm font-medium text-[#0284c7]/80">
          A transparent, tamper-evident history of all security events on your account.
        </p>
      </div>

      {{-- Live Clock (Glassmorphism + Profit Green #10b981) --}}
      <div class="flex items-center gap-2 rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md px-4 py-2 text-xs font-bold text-[#0ea5e9] shadow-lg">
        <span class="relative flex h-2 w-2">
          <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#10b981] opacity-75"></span>
          <span class="relative inline-flex h-2 w-2 rounded-full bg-[#10b981] shadow-[0_0_8px_rgba(16,185,129,0.8)]"></span>
        </span>
        All times in UTC
      </div>
    </div>

    {{-- ═══════════════════════════════════════════
         ALERT BANNER — Recent Failed Logins
    ═══════════════════════════════════════════ --}}
    @if ($recentFailures > 0)
      <div class="flex items-start gap-4 rounded-xl border border-red-500/30 bg-red-500/10 p-4 backdrop-blur-md shadow-lg">
        <div class="mt-0.5 flex-shrink-0">
          <svg class="h-6 w-6 text-red-500 drop-shadow-[0_0_8px_rgba(239,68,68,0.5)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
          </svg>
        </div>
        <div>
          <p class="text-sm font-bold text-red-400">
            {{ $recentFailures }} failed login {{ Str::plural('attempt', $recentFailures) }} in the last 60 minutes
          </p>
          <p class="mt-0.5 text-xs font-semibold text-red-400/80">
            If you did not attempt these logins, consider changing your password immediately and enabling 2FA.
          </p>
        </div>
      </div>
    @endif

    {{-- ═══════════════════════════════════════════
         SUMMARY CARDS
    ═══════════════════════════════════════════ --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">

      @php
        $totalCount  = $logs->total();
        $loginCount  = \App\Models\AuditLog::where('user_id', auth()->id())->where('action','login')->count();
        $failedCount = \App\Models\AuditLog::where('user_id', auth()->id())->where('action','failed_login')->count();
        $logoutCount = \App\Models\AuditLog::where('user_id', auth()->id())->where('action','logout')->count();
      @endphp

      {{-- Total Events --}}
      <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md p-5 shadow-lg relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>
        <p class="text-xs font-bold uppercase tracking-widest text-[#0284c7]">Total Events</p>
        <p class="mt-2 text-3xl font-extrabold text-[#0ea5e9] drop-shadow-[0_0_8px_rgba(14,165,233,0.3)]">{{ number_format($totalCount) }}</p>
      </div>

      {{-- Successful Logins (Profit Green #10b981) --}}
      <div class="rounded-xl border border-[#10b981]/30 bg-[#10b981]/10 backdrop-blur-md p-5 shadow-lg relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-1 bg-[#10b981]"></div>
        <p class="text-xs font-bold uppercase tracking-widest text-[#10b981]/80">Logins</p>
        <p class="mt-2 text-3xl font-extrabold text-[#10b981] drop-shadow-[0_0_8px_rgba(16,185,129,0.3)]">{{ number_format($loginCount) }}</p>
      </div>

      {{-- Failed Logins --}}
      <div class="rounded-xl border border-red-500/30 bg-red-500/10 backdrop-blur-md p-5 shadow-lg relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-1 bg-red-500"></div>
        <p class="text-xs font-bold uppercase tracking-widest text-red-400/80">Failed</p>
        <p class="mt-2 text-3xl font-extrabold text-red-500 drop-shadow-[0_0_8px_rgba(239,68,68,0.3)]">{{ number_format($failedCount) }}</p>
      </div>

      {{-- Logouts --}}
      <div class="rounded-xl border border-[#374151]/60 bg-[#111827]/60 backdrop-blur-md p-5 shadow-lg relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-1 bg-[#374151]"></div>
        <p class="text-xs font-bold uppercase tracking-widest text-[#0284c7]">Logouts</p>
        <p class="mt-2 text-3xl font-extrabold text-white">{{ number_format($logoutCount) }}</p>
      </div>

    </div>

    {{-- ═══════════════════════════════════════════
         FILTER BAR
    ═══════════════════════════════════════════ --}}
    <div class="flex flex-wrap items-center gap-2 mt-2">
      <span class="text-xs font-bold uppercase tracking-wider text-[#0284c7] mr-1">Filter:</span>

      <a href="{{ route('audit-logs.index') }}"
         class="rounded-xl px-4 py-1.5 text-xs font-bold transition-all duration-200 shadow-sm
                {{ !$action ? 'bg-[#0ea5e9] text-white shadow-[0_0_10px_rgba(14,165,233,0.3)]' : 'bg-[#1f2937]/40 border border-[#374151]/60 text-[#0284c7] hover:border-[#0ea5e9]/50 hover:text-[#0ea5e9]' }}">
        All Events
      </a>

      @foreach ($availableActions as $act)
        <a href="{{ route('audit-logs.index', ['action' => $act]) }}"
           class="rounded-xl px-4 py-1.5 text-xs font-bold transition-all duration-200 shadow-sm
                  {{ $action === $act ? 'bg-[#0ea5e9] text-white shadow-[0_0_10px_rgba(14,165,233,0.3)]' : 'bg-[#1f2937]/40 border border-[#374151]/60 text-[#0284c7] hover:border-[#0ea5e9]/50 hover:text-[#0ea5e9]' }}">
          {{ ucwords(str_replace('_', ' ', $act)) }}
        </a>
      @endforeach
    </div>

    {{-- ═══════════════════════════════════════════
         MAIN TABLE CARD
    ═══════════════════════════════════════════ --}}
    <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-2xl overflow-hidden relative">

      {{-- Subtle top glow --}}
      <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

      {{-- Card Header --}}
      <div class="flex items-center justify-between border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
        <div class="flex items-center gap-3">
          <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#0ea5e9]/10 border border-[#0ea5e9]/20 shadow-inner">
            <svg class="h-4 w-4 text-[#0ea5e9]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
            </svg>
          </div>
          <div>
            <h2 class="text-sm font-bold text-[#0284c7]">Event History</h2>
            <p class="text-xs font-semibold text-[#0284c7]/80">
              Showing <span class="text-white">{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}</span>
              of <span class="text-white">{{ number_format($logs->total()) }}</span> records
            </p>
          </div>
        </div>

        {{-- Per-page selector --}}
        <form method="GET" action="{{ route('audit-logs.index') }}" class="flex items-center gap-2">
          @if($action)
            <input type="hidden" name="action" value="{{ $action }}">
          @endif
          <label for="per_page" class="text-xs font-bold text-[#0284c7]">Rows:</label>
          <select id="per_page" name="per_page" onchange="this.form.submit()"
                  class="rounded-lg border border-[#374151]/60 bg-[#111827] px-3 py-1.5 text-xs font-bold text-white
                         focus:border-[#0ea5e9] focus:outline-none focus:ring-1 focus:ring-[#0ea5e9] transition-colors">
            @foreach ([10, 25, 50, 100] as $size)
              <option value="{{ $size }}" {{ request('per_page', 25) == $size ? 'selected' : '' }}>
                {{ $size }}
              </option>
            @endforeach
          </select>
        </form>
      </div>

      {{-- Table --}}
      @if ($logs->isEmpty())
        <div class="flex flex-col items-center justify-center py-20 text-center">
          <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-[#111827]/60 border border-[#374151]/60">
            <svg class="h-8 w-8 text-[#0284c7]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
            </svg>
          </div>
          <p class="text-sm font-bold text-[#0ea5e9]">No audit events found.</p>
          <p class="mt-1 text-xs font-semibold text-[#0284c7]">
            {{ $action ? 'Try clearing the filter or selecting a different action.' : 'Security events will appear here as you use the platform.' }}
          </p>
        </div>
      @else
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="border-b border-[#374151]/60 bg-[#111827]/40">
                <th class="px-6 py-4 text-xs font-extrabold uppercase tracking-wider text-[#0284c7]">Date / Time</th>
                <th class="px-6 py-4 text-xs font-extrabold uppercase tracking-wider text-[#0284c7]">Event</th>
                <th class="px-6 py-4 text-xs font-extrabold uppercase tracking-wider text-[#0284c7]">IP Address</th>
                <th class="px-6 py-4 text-xs font-extrabold uppercase tracking-wider text-[#0284c7]">Browser / Client</th>
                <th class="px-6 py-4 text-xs font-extrabold uppercase tracking-wider text-[#0284c7]">Metadata</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#374151]/40">
              @foreach ($logs as $log)
                <tr class="group transition-colors hover:bg-[#111827]/40">

                  {{-- Date / Time --}}
                  <td class="whitespace-nowrap px-6 py-4">
                    <div class="flex flex-col gap-0.5">
                      <span class="font-mono text-xs font-bold text-white">
                        {{ $log->created_at->utc()->format('Y-m-d') }}
                      </span>
                      <span class="font-mono text-xs font-bold text-[#0ea5e9]">
                        {{ $log->created_at->utc()->format('H:i:s') }} UTC
                      </span>
                      <span class="text-xs font-semibold text-[#0284c7]/80" title="{{ $log->created_at->utc()->toDateTimeString() }}">
                        {{ $log->created_at->diffForHumans() }}
                      </span>
                    </div>
                  </td>

                  {{-- Event Badge --}}
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-2">
                      <svg class="h-4 w-4 flex-shrink-0 {{ Str::before($log->badgeColor(), ' ring') }}"
                           fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $log->actionIcon() }}"/>
                      </svg>
                      <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-bold shadow-sm {{ $log->badgeColor() }}">
                        {{ $log->actionLabel() }}
                      </span>
                    </div>
                  </td>

                  {{-- IP Address --}}
                  <td class="px-6 py-4">
                    @if ($log->ip_address)
                      <span class="inline-flex items-center gap-1.5 rounded-lg border border-[#374151]/60 bg-[#111827] px-2.5 py-1.5 font-mono text-xs font-bold text-[#0ea5e9] shadow-inner">
                        <svg class="h-3.5 w-3.5 text-[#0284c7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418"/>
                        </svg>
                        {{ $log->ip_address }}
                      </span>
                    @else
                      <span class="text-xs font-bold text-[#0284c7]">—</span>
                    @endif
                  </td>

                  {{-- Browser / User Agent --}}
                  <td class="max-w-xs px-6 py-4">
                    @if ($log->user_agent)
                      @php
                        $ua = $log->user_agent;
                        $browser = match(true) {
                            str_contains($ua, 'Edg/')     => 'Edge',
                            str_contains($ua, 'OPR/')     => 'Opera',
                            str_contains($ua, 'Chrome/')  => 'Chrome',
                            str_contains($ua, 'Firefox/') => 'Firefox',
                            str_contains($ua, 'Safari/')  => 'Safari',
                            str_contains($ua, 'curl/')    => 'cURL',
                            str_contains($ua, 'python')   => 'Python',
                            default                       => 'Unknown Browser',
                        };
                        $os = match(true) {
                            str_contains($ua, 'Windows NT 10') => 'Windows 10/11',
                            str_contains($ua, 'Windows NT 6')  => 'Windows (Legacy)',
                            str_contains($ua, 'Windows')       => 'Windows',
                            str_contains($ua, 'Mac OS X')      => 'macOS',
                            str_contains($ua, 'iPhone')        => 'iOS (iPhone)',
                            str_contains($ua, 'iPad')          => 'iPadOS',
                            str_contains($ua, 'Android')       => 'Android',
                            str_contains($ua, 'Linux')         => 'Linux',
                            default                            => 'Unknown OS',
                        };
                      @endphp
                      <div class="flex flex-col gap-0.5" title="{{ $ua }}">
                        <span class="text-xs font-bold text-white">{{ $browser }}</span>
                        <span class="text-xs font-bold text-[#0ea5e9]">{{ $os }}</span>
                        <span class="max-w-[180px] truncate text-xs font-medium text-[#0284c7]/80" title="{{ $ua }}">
                          {{ Str::limit($ua, 50) }}
                        </span>
                      </div>
                    @else
                      <span class="text-xs font-bold text-[#0284c7]">—</span>
                    @endif
                  </td>

                  {{-- Metadata / Payload --}}
                  <td class="px-6 py-4">
                    @if (!empty($log->payload))
                      <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-[#374151]/60 bg-[#111827]
                                       px-3 py-1.5 text-xs font-bold text-[#0284c7] transition-all duration-200 hover:border-[#0ea5e9]/50
                                       hover:text-[#0ea5e9] shadow-inner">
                          <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5"/>
                          </svg>
                          View
                        </button>
                        <div x-show="open"
                             x-cloak
                             @click.away="open = false"
                             class="absolute right-0 z-50 mt-2 w-72 rounded-xl border border-[#374151]/60 bg-[#1f2937]/90 backdrop-blur-xl
                                    p-4 shadow-[0_10px_40px_rgba(0,0,0,0.5)]">
                          <div class="mb-3 flex items-center justify-between border-b border-[#374151]/60 pb-2">
                            <span class="text-xs font-bold text-white">Payload Metadata</span>
                            <button @click="open = false" class="text-[#0284c7] hover:text-[#0ea5e9] transition-colors">
                              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                              </svg>
                            </button>
                          </div>
                          <!-- JSON format rendered in Profit Green -->
                          <pre class="overflow-x-auto rounded-lg border border-[#374151]/60 bg-[#111827] p-3 text-xs font-mono font-medium text-[#10b981] shadow-inner">{{ json_encode($log->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                      </div>
                    @else
                      <span class="text-xs font-bold text-[#0284c7]">—</span>
                    @endif
                  </td>

                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif

      {{-- Pagination --}}
      @if ($logs->hasPages())
        <div class="border-t border-[#374151]/60 bg-[#111827]/20 px-6 py-4">
          {{ $logs->onEachSide(1)->appends(request()->query())->links() }}
        </div>
      @endif

    </div>

    {{-- ═══════════════════════════════════════════
         FOOTER NOTE
    ═══════════════════════════════════════════ --}}
    <div class="flex items-start gap-3 rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md p-5 shadow-lg mt-6">
      <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#0ea5e9]/10 border border-[#0ea5e9]/20 flex-shrink-0">
        <svg class="h-4 w-4 text-[#0ea5e9]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
        </svg>
      </div>
      <p class="text-xs font-medium leading-relaxed text-[#0284c7] mt-1.5">
        These records are read-only and cannot be modified. All events are recorded automatically by the platform's
        security system. If you notice any suspicious activity, change your password and contact support immediately.
        Audit logs are retained for <strong class="text-[#0ea5e9] font-bold">90 days</strong>.
      </p>
    </div>

</div>

@endsection

@push('scripts')
{{-- Alpine.js must already be loaded in your layouts.app --}}
<script>
  // Ensure x-cloak is respected before Alpine hydrates.
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[x-cloak]').forEach(el => el.removeAttribute('x-cloak'));
  });
</script>
@endpush
