{{-- resources/views/reports/print.blade.php --}}
{{--
    GUARDRAIL: Does NOT extend layouts.app.
    This is a standalone, white-background, printer-optimised HTML document.
    window.print() fires automatically on load.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>
        Trading Report — {{ $report['start_date'] }} to {{ $report['end_date'] }}
    </title>

    <style>
        /* ================================================================
           Base — screen styles (clean, minimal, white)
           ================================================================ */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
            font-size: 12px;
            color: #1a1a2e;
            background: #ffffff;
            padding: 32px 40px;
            line-height: 1.5;
        }

        /* ── Report header ─────────────────────────────────────── */
        .report-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            padding-bottom: 16px;
            border-bottom: 3px solid #1a1a2e;
            margin-bottom: 24px;
        }

        .report-header .brand {
            font-size: 20px;
            font-weight: 800;
            color: #1a1a2e;
            letter-spacing: -0.5px;
        }

        .report-header .brand span {
            color: #0ea5e9; /* brand-500 */
        }

        .report-header .meta {
            text-align: right;
            color: #6b7280;
            font-size: 11px;
            line-height: 1.7;
        }

        .report-header .meta strong {
            color: #1a1a2e;
        }

        /* ── Section title ─────────────────────────────────────── */
        .section-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6b7280;
            margin-bottom: 10px;
            margin-top: 24px;
        }

        /* ── KPI grid ──────────────────────────────────────────── */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }

        .kpi-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 14px;
            background: #f9fafb;
        }

        .kpi-card .kpi-label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #9ca3af;
            margin-bottom: 4px;
        }

        .kpi-card .kpi-value {
            font-size: 18px;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #1a1a2e;
        }

        .kpi-card .kpi-sub {
            font-size: 9px;
            color: #9ca3af;
            margin-top: 2px;
        }

        .kpi-card.positive .kpi-value { color: #059669; }
        .kpi-card.negative .kpi-value { color: #dc2626; }
        .kpi-card.neutral  .kpi-value { color: #0ea5e9; }

        /* ── Trade table ───────────────────────────────────────── */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        thead tr {
            background: #1a1a2e;
            color: #ffffff;
        }

        thead th {
            padding: 8px 10px;
            text-align: left;
            font-weight: 600;
            font-size: 10px;
            letter-spacing: 0.3px;
        }

        thead th.text-right { text-align: right; }
        thead th.text-center { text-align: center; }

        tbody tr {
            border-bottom: 1px solid #f3f4f6;
        }

        tbody tr:nth-child(even) {
            background: #f9fafb;
        }

        tbody tr.won-row  { background: #f0fdf4; }
        tbody tr.lost-row { background: #fef2f2; }

        tbody td {
            padding: 7px 10px;
            vertical-align: middle;
        }

        tbody td.text-right  { text-align: right; }
        tbody td.text-center { text-align: center; }

        .mono { font-family: 'Courier New', Courier, monospace; }

        .pnl-positive { color: #059669; font-weight: 700; }
        .pnl-negative { color: #dc2626; font-weight: 700; }
        .pnl-zero     { color: #6b7280; }

        .dir-buy  { color: #059669; font-weight: 700; }
        .dir-sell { color: #dc2626; font-weight: 700; }

        .status-won  { color: #059669; font-weight: 700; }
        .status-lost { color: #dc2626; font-weight: 700; }
        .status-tie  { color: #6b7280; }

        /* ── Totals row ────────────────────────────────────────── */
        tfoot tr {
            background: #1a1a2e;
            color: #ffffff;
        }

        tfoot td {
            padding: 9px 10px;
            font-weight: 700;
            font-size: 11px;
        }

        tfoot td.text-right  { text-align: right; }

        /* ── Footer ────────────────────────────────────────────── */
        .report-footer {
            margin-top: 32px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #9ca3af;
        }

        /* ── Print button (screen only) ────────────────────────── */
        .print-controls {
            margin-bottom: 20px;
            padding: 12px 16px;
            background: #f0f4ff;
            border: 1px solid #c7d2fe;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .print-controls p { font-size: 12px; color: #4338ca; }

        .btn-print {
            background: #0ea5e9;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-print:hover { background: #0284c7; }

        /* ================================================================
           @media print — optimised for paper / PDF
           ================================================================ */
        @media print {
            /* Hide screen-only elements */
            .print-controls { display: none !important; }

            body {
                padding: 0;
                font-size: 11px;
                color: #000;
                background: #fff;
            }

            /* Keep header colours on print */
            thead tr { background: #000 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tfoot tr { background: #000 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

            tbody tr.won-row  { background: #f0fdf4 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tbody tr.lost-row { background: #fef2f2 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

            /* Avoid page breaks inside rows */
            tbody tr { page-break-inside: avoid; }

            /* Keep KPI cards on same page */
            .kpi-grid { page-break-inside: avoid; }

            /* Force new page before table if needed */
            .page-break-before { page-break-before: always; }

            /* Page margins */
            @page {
                size: A4 landscape;
                margin: 15mm 12mm;
            }
        }
    </style>
</head>
<body>

    {{-- ============================================================
         Screen-only: Print controls banner
         ============================================================ --}}
    <div class="print-controls">
        <p>
            📋 <strong>Print / Save PDF</strong>
            — Use your browser's print dialog.
            Set paper to <strong>Landscape A4</strong> for best results.
        </p>
        <button class="btn-print" onclick="window.print()">
            🖨️ Print Now
        </button>
    </div>

    {{-- ============================================================
         Report Header
         ============================================================ --}}
    <div class="report-header">
        <div>
            <div class="brand">
                Trading<span>Operations</span>
            </div>
            <div style="font-size:13px; font-weight:700; color:#1a1a2e; margin-top:2px;">
                Performance Report
            </div>
        </div>
        <div class="meta">
            <div>
                <strong>Period:</strong>
                {{ $report['start_date'] }} — {{ $report['end_date'] }}
            </div>
            <div>
                <strong>Trader:</strong>
                {{ auth()->user()->name ?? 'Administrator' }}
            </div>
            <div>
                <strong>Generated:</strong>
                {{ $report['generated_at'] }}
            </div>
        </div>
    </div>

    {{-- ============================================================
         KPI Summary Cards
         ============================================================ --}}
    <div class="section-title">Performance Summary</div>

    <div class="kpi-grid">

        {{-- Total Balance (With Fallback Logic) --}}
        @php
            $accountBalance = $payload['account_balance'] ?? $report['account_balance'] ?? $report['current_balance'] ?? 0;
            if ($accountBalance == 0 && class_exists('\App\Models\TradingAccount')) {
                $reqAccountId = request('account_id') ?? $report['account_id'] ?? null;
                if ($reqAccountId) {
                    $accountBalance = \App\Models\TradingAccount::where('id', $reqAccountId)->value('balance') ?? 0;
                } else {
                    $accountBalance = \App\Models\TradingAccount::sum('balance') ?? 0;
                }
            }
        @endphp
        <div class="kpi-card neutral">
            <div class="kpi-label">Account Balance</div>
            <div class="kpi-value">${{ number_format((float) $accountBalance, 2) }}</div>
            <div class="kpi-sub">Total live broker balance</div>
        </div>

        {{-- Total Trades --}}
        <div class="kpi-card neutral">
            <div class="kpi-label">Total Trades</div>
            <div class="kpi-value">{{ number_format($report['total_trades'] ?? 0) }}</div>
            <div class="kpi-sub">
                {{ $report['total_wins'] ?? 0 }}W ·
                {{ $report['total_losses'] ?? 0 }}L ·
                {{ $report['total_ties'] ?? 0 }}T
            </div>
        </div>

        {{-- Win Rate --}}
        @php
            $wr = $report['win_rate'] ?? 0;
            $wrClass = $wr >= 55 ? 'positive' : ($wr >= 45 ? 'neutral' : 'negative');
        @endphp
        <div class="kpi-card {{ $wrClass }}">
            <div class="kpi-label">Win Rate</div>
            <div class="kpi-value">{{ $wr }}%</div>
            <div class="kpi-sub">
                {{ $report['total_wins'] ?? 0 }} wins from {{ $report['total_trades'] ?? 0 }} trades
            </div>
        </div>

        {{-- Total Volume --}}
        <div class="kpi-card neutral">
            <div class="kpi-label">Total Volume</div>
            <div class="kpi-value">${{ number_format($report['total_stake'] ?? 0, 2) }}</div>
            <div class="kpi-sub">Sum of all stake amounts</div>
        </div>

        {{-- Net P&L --}}
        @php
            $pnl      = $report['net_pnl'] ?? 0;
            $pnlClass = $pnl >= 0 ? 'positive' : 'negative';
        @endphp
        <div class="kpi-card {{ $pnlClass }}">
            <div class="kpi-label">Net P&L</div>
            <div class="kpi-value">
                {{ $pnl >= 0 ? '+$' : '-$' }}{{ number_format(abs($pnl), 2) }}
            </div>
            <div class="kpi-sub">
                Best: +${{ number_format($report['best_trade'] ?? 0,  2) }} ·
                Worst: -${{ number_format(abs($report['worst_trade'] ?? 0), 2) }}
            </div>
        </div>
    </div>

    {{-- ============================================================
         Trade Detail Table
         ============================================================ --}}
    <div class="section-title" style="margin-top: 28px;">
        Trade Detail ({{ $report['total_trades'] ?? 0 }} records)
    </div>

    @if (empty($report['trades']) || (is_object($report['trades']) && $report['trades']->isEmpty()))
        <p style="color: #6b7280; font-size: 12px; margin-top: 8px;">
            No completed trades found for this date range.
        </p>
    @else
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Asset</th>
                    <th class="text-center">Direction</th>
                    <th class="text-right">Stake ($)</th>
                    <th class="text-center">Payout</th>
                    <th class="text-center">MTG Step</th>
                    <th class="text-right">P&L ($)</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['trades'] as $index => $trade)
                    @php
                        // Safely extract properties
                        $pl          = isset($trade->profit_loss) ? (float) $trade->profit_loss : 0.0;
                        $stakeAmount = $trade->stake_amount ?? 0;
                        $asset       = $trade->asset ?? '—';
                        $closedAt    = $trade->closed_at ?? null;

                        // Status processing
                        $statusRaw   = $trade->status ?? 'unknown';
                        $statusStr   = $statusRaw instanceof \App\Enums\TradeStatus ? $statusRaw->value : strtolower($statusRaw);

                        // Direction processing
                        $dirRaw      = $trade->direction ?? '';
                        $dirValue    = $dirRaw instanceof \App\Enums\TradeDirection ? $dirRaw->value : strtolower($dirRaw);
                        $isBuy       = in_array($dirValue, ['buy', 'call']);
                        $isSell      = in_array($dirValue, ['sell', 'put']);

                        // Additional properties
                        $payoutRate  = $trade->payout_percentage ?? $trade->payout_rate ?? $trade->payout ?? null;
                        $mtgStep     = $trade->current_step ?? $trade->martingale_step ?? $trade->step ?? 0;

                        // CSS mapping
                        $rowClass = match($statusStr) {
                            'won'  => 'won-row',
                            'lost' => 'lost-row',
                            default => '',
                        };
                        $plClass = $pl > 0 ? 'pnl-positive' : ($pl < 0 ? 'pnl-negative' : 'pnl-zero');
                        $dirClass = $isBuy ? 'dir-buy' : ($isSell ? 'dir-sell' : '');
                        $statusClass = match($statusStr) {
                            'won'  => 'status-won',
                            'lost' => 'status-lost',
                            default => 'status-tie',
                        };
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td class="mono" style="color:#9ca3af">{{ $index + 1 }}</td>

                        {{-- Date --}}
                        <td class="mono">
                            {{ $closedAt ? \Carbon\Carbon::parse($closedAt)->format('Y-m-d H:i') : '—' }}
                        </td>

                        {{-- Asset --}}
                        <td class="mono" style="font-weight:700">{{ $asset }}</td>

                        {{-- Direction --}}
                        <td class="mono text-center {{ $dirClass }}">
                            {{ strtoupper($dirValue ?: '—') }}
                        </td>

                        {{-- Stake --}}
                        <td class="text-right mono">
                            {{ number_format((float) $stakeAmount, 2) }}
                        </td>

                        {{-- Payout --}}
                        <td class="text-center mono" style="color:#6b7280; font-weight:600;">
                            {{ $payoutRate ? $payoutRate . '%' : '—' }}
                        </td>

                        {{-- MTG Step --}}
                        <td class="text-center mono">
                            {{ $mtgStep > 0 ? 'Step ' . $mtgStep : 'Normal' }}
                        </td>

                        {{-- P&L --}}
                        <td class="text-right mono {{ $plClass }}">
                            {{ $pl >= 0 ? '+' : '' }}{{ number_format($pl, 2) }}
                        </td>

                        {{-- Status --}}
                        <td class="text-center {{ $statusClass }}">
                            {{ ucfirst($statusStr) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">
                        TOTALS — {{ $report['total_trades'] ?? 0 }} trades ·
                        Win Rate: {{ $report['win_rate'] ?? 0 }}%
                    </td>
                    {{-- Total Stake --}}
                    <td class="text-right mono">
                        {{ number_format($report['total_stake'] ?? 0, 2) }}
                    </td>
                    {{-- Empty columns for Payout & MTG Step --}}
                    <td colspan="2"></td>
                    {{-- Net P&L --}}
                    <td class="text-right mono">
                        {{ ($report['net_pnl'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($report['net_pnl'] ?? 0, 2) }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    @endif

    {{-- ============================================================
         Report Footer
         ============================================================ --}}
    <div class="report-footer">
        <span>
            Trading Operations Platform
            &nbsp;·&nbsp;
            Confidential — For authorised use only
        </span>
        <span>
            Generated: {{ $report['generated_at'] }}
            &nbsp;·&nbsp;
            User: {{ auth()->user()->name ?? 'Administrator' }}
        </span>
    </div>

</body>

{{-- Auto-open print dialog when the page loads --}}
<script>
    window.onload = function () {
        // Small delay ensures styles and fonts are fully rendered
        setTimeout(function () {
            window.print();
        }, 400);
    };
</script>

</html>
