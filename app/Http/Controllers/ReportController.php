<?php

// app/Http/Controllers/ReportController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\GenerateReportRequest;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    // =========================================================================
    // index — date range selection form
    // ROUTE NAME: reports.index
    // =========================================================================

    public function index(): View
    {
        // Sensible defaults: current month
        $defaultStart = now()->startOfMonth()->toDateString();
        $defaultEnd   = now()->toDateString();

        return view('reports.index', compact('defaultStart', 'defaultEnd'));
    }

    // =========================================================================
    // generate — HTML preview with summary + trade table
    // ROUTE NAME: reports.generate
    // =========================================================================

    public function generate(GenerateReportRequest $request): View
    {
        $report = $this->reportService->getReportData(
            $request->validated('start_date'),
            $request->validated('end_date'),
        );

        return view('reports.show', compact('report'));
    }

    // =========================================================================
    // exportCsv — StreamedResponse CSV download
    // ROUTE NAME: reports.csv
    // =========================================================================

    public function exportCsv(GenerateReportRequest $request): StreamedResponse
    {
        $report = $this->reportService->getReportData(
            $request->validated('start_date'),
            $request->validated('end_date'),
        );

        $filename = sprintf(
            'trading-report_%s_to_%s.csv',
            $report['start_date'],
            $report['end_date'],
        );

        return response()->streamDownload(
            function () use ($report): void {
                $handle = fopen('php://output', 'w');

                if ($handle === false) {
                    return;
                }

                // ── Report metadata header ─────────────────────────────────
                fputcsv($handle, ['Trading Performance Report']);
                fputcsv($handle, [
                    'Period:',
                    $report['start_date'] . ' to ' . $report['end_date'],
                ]);
                fputcsv($handle, ['Generated:', $report['generated_at']]);
                fputcsv($handle, []); // blank separator row

                // ── Summary stats block ────────────────────────────────────
                fputcsv($handle, ['SUMMARY']);
                fputcsv($handle, ['Total Trades',  $report['total_trades']]);
                fputcsv($handle, ['Total Wins',    $report['total_wins']]);
                fputcsv($handle, ['Total Losses',  $report['total_losses']]);
                fputcsv($handle, ['Total Ties',    $report['total_ties']]);
                fputcsv($handle, ['Win Rate (%)',  $report['win_rate']]);
                fputcsv($handle, ['Total Stake',   $report['total_stake']]);
                fputcsv($handle, ['Net P&L',       $report['net_pnl']]);
                fputcsv($handle, ['Best Trade',    $report['best_trade']]);
                fputcsv($handle, ['Worst Trade',   $report['worst_trade']]);
                fputcsv($handle, []); // blank separator row

                // ── Column headers ─────────────────────────────────────────
                // GUARDRAILS: Date, Asset, Direction, Stake, PnL, Status
                fputcsv($handle, [
                    'Date',       // closed_at
                    'Asset',      // GUARDRAIL: asset (not symbol)
                    'Direction',
                    'Stake',      // GUARDRAIL: stake_amount
                    'PnL',        // GUARDRAIL: profit_loss
                    'Status',
                ]);

                // ── Trade rows ─────────────────────────────────────────────
                foreach ($report['trades'] as $trade) {
                    fputcsv($handle, [
                        $trade->closed_at ?? '',
                        $trade->asset,              // GUARDRAIL: asset
                        strtoupper($trade->direction ?? ''),
                        number_format((float) $trade->stake_amount, 2),  // GUARDRAIL: stake_amount
                        number_format((float) $trade->profit_loss,  2),  // GUARDRAIL: profit_loss
                        $trade->status,
                    ]);
                }

                fclose($handle);
            },
            $filename,
            [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ]
        );
    }

    // =========================================================================
    // printPdf — standalone print-optimised Blade view (no dompdf)
    // ROUTE NAME: reports.print
    // =========================================================================

    public function printPdf(GenerateReportRequest $request): View
    {
        $report = $this->reportService->getReportData(
            $request->validated('start_date'),
            $request->validated('end_date'),
        );

        // Intentionally does NOT extend layouts.app —
        // it is a standalone white-background printable document
        return view('reports.print', compact('report'));
    }
}
