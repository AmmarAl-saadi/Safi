<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reportService) {}

    public function daily(Request $request): View
    {
        $dateInput = $request->input('date', Carbon::today('Asia/Amman')->toDateString());
        $date = Carbon::parse($dateInput, 'Asia/Amman');
        $sections = (array) $request->input('sections', ['purchases', 'sales', 'expenses', 'incomes']);

        $report = $this->reportService->generateReport('daily', $date->clone()->startOfDay(), $date->clone()->endOfDay());

        return view('reports.daily', compact('report', 'dateInput', 'sections'));
    }

    public function monthly(Request $request): View
    {
        $monthInput = $request->input('month', Carbon::today('Asia/Amman')->format('Y-m'));
        $date = Carbon::parse($monthInput.'-01', 'Asia/Amman');
        $sections = (array) $request->input('sections', ['purchases', 'sales', 'expenses', 'incomes']);

        $report = $this->reportService->generateReport('monthly', $date->clone()->startOfMonth(), $date->clone()->endOfMonth());

        return view('reports.monthly', compact('report', 'monthInput', 'sections'));
    }

    public function yearly(Request $request): View
    {
        $yearInput = (int) $request->input('year', Carbon::today('Asia/Amman')->year);
        $date = Carbon::create($yearInput, 1, 1, 0, 0, 0, 'Asia/Amman');
        $sections = (array) $request->input('sections', ['purchases', 'sales', 'expenses', 'incomes']);

        $report = $this->reportService->generateReport('yearly', $date->clone()->startOfYear(), $date->clone()->endOfYear());

        return view('reports.yearly', compact('report', 'yearInput', 'sections'));
    }

    public function exportPdf(Request $request): mixed
    {
        $type = $request->input('type', 'daily');
        $sections = (array) $request->input('sections', ['purchases', 'sales', 'expenses', 'incomes']);

        if ($type === 'yearly') {
            $year = (int) $request->input('year', Carbon::today('Asia/Amman')->year);
            $startDate = Carbon::create($year, 1, 1)->startOfYear();
            $endDate = Carbon::create($year, 1, 1)->endOfYear();
            $reportTitle = __('safi.reports_yearly');
            $filename = "safi_report_yearly_{$year}.pdf";
        } elseif ($type === 'monthly') {
            $month = $request->input('month', Carbon::today('Asia/Amman')->format('Y-m'));
            $date = Carbon::parse($month.'-01');
            $startDate = $date->clone()->startOfMonth();
            $endDate = $date->clone()->endOfMonth();
            $reportTitle = __('safi.reports_monthly');
            $filename = "safi_report_monthly_{$month}.pdf";
        } else {
            $dateStr = $request->input('date', Carbon::today('Asia/Amman')->toDateString());
            $date = Carbon::parse($dateStr);
            $startDate = $date->clone()->startOfDay();
            $endDate = $date->clone()->endOfDay();
            $reportTitle = __('safi.reports_daily');
            $filename = "safi_report_daily_{$dateStr}.pdf";
        }

        $report = $this->reportService->generateReport($type, $startDate, $endDate);

        // Prepare Base64 Logo so it always renders in Headless PDF, Print, and Browser Preview
        $logoPath = public_path('img/logo.png');
        $logoBase64 = '';
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath));
        }

        // Check if user explicitly requested browser print preview
        if ($request->has('preview') && $request->input('preview') == '1') {
            return response()->view('reports.pdf', compact('report', 'reportTitle', 'type', 'sections', 'logoBase64'));
        }

        // 1. Try High-Fidelity Chromium Headless Rendering (via Puppeteer & local Brave/Chrome/Edge)
        // This ensures 100% Arabic typography, proper Cairo fonts, sharp vectors, and zero '???' characters.
        try {
            $headlessRendering = true;
            $html = view('reports.pdf', compact('report', 'reportTitle', 'type', 'sections', 'logoBase64', 'headlessRendering'))->render();
            $tmpDir = storage_path('app/temp_reports');
            if (! file_exists($tmpDir)) {
                mkdir($tmpDir, 0777, true);
            }

            $uniqueId = uniqid('pdf_', true);
            $tmpHtml = $tmpDir.'/'.$uniqueId.'.html';
            $tmpPdf = $tmpDir.'/'.$uniqueId.'.pdf';

            file_put_contents($tmpHtml, $html);

            $scriptPath = base_path('scripts/generate-pdf.mjs');
            $command = 'node '.escapeshellarg($scriptPath).' '.escapeshellarg($tmpHtml).' '.escapeshellarg($tmpPdf).' 2>&1';
            $output = [];
            $returnVar = 0;
            exec($command, $output, $returnVar);

            if ($returnVar === 0 && file_exists($tmpPdf) && filesize($tmpPdf) > 0) {
                @unlink($tmpHtml);

                return response()->download($tmpPdf, $filename, [
                    'Content-Type' => 'application/pdf',
                ])->deleteFileAfterSend(true);
            }

            @unlink($tmpHtml);
            @unlink($tmpPdf);
        } catch (\Throwable $th) {
            // Log or fallback
        }

        // 2. Direct Fallback: Return view with auto-print / direct client download
        return response()->view('reports.pdf', compact('report', 'reportTitle', 'type', 'sections', 'logoBase64', 'filename'));
    }

    public function exportCsv(Request $request): Response
    {
        $type = $request->input('type', 'daily');

        if ($type === 'yearly') {
            $year = (int) $request->input('year', Carbon::today('Asia/Amman')->year);
            $startDate = Carbon::create($year, 1, 1)->startOfYear();
            $endDate = Carbon::create($year, 1, 1)->endOfYear();
            $filename = "safi_report_yearly_{$year}.csv";
        } elseif ($type === 'monthly') {
            $month = $request->input('month', Carbon::today('Asia/Amman')->format('Y-m'));
            $date = Carbon::parse($month.'-01');
            $startDate = $date->clone()->startOfMonth();
            $endDate = $date->clone()->endOfMonth();
            $filename = "safi_report_monthly_{$month}.csv";
        } else {
            $dateStr = $request->input('date', Carbon::today('Asia/Amman')->toDateString());
            $date = Carbon::parse($dateStr);
            $startDate = $date->clone()->startOfDay();
            $endDate = $date->clone()->endOfDay();
            $filename = "safi_report_daily_{$dateStr}.csv";
        }

        $report = $this->reportService->generateReport($type, $startDate, $endDate);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($report) {
            $handle = fopen('php://output', 'w');
            // Add UTF-8 BOM for Excel Arabic support
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [__('safi.reports'), $report->periodTitle]);
            fputcsv($handle, [__('safi.date_from'), $report->startDate, __('safi.date_to'), $report->endDate]);
            fputcsv($handle, []);

            // Summary Table
            fputcsv($handle, [__('safi.total_purchases'), format_money($report->totalPurchasesPaid)]);
            fputcsv($handle, [__('safi.total_sales'), format_money($report->totalSalesReceived)]);
            fputcsv($handle, [__('safi.gross_profit'), format_money($report->grossProfit)]);
            fputcsv($handle, [__('safi.total_expenses'), format_money($report->totalExpenses)]);
            fputcsv($handle, [__('safi.other_incomes'), format_money($report->otherIncome)]);
            fputcsv($handle, [__('safi.net_profit'), format_money($report->netProfit)]);
            fputcsv($handle, [__('safi.in_stock_count'), $report->inStockCount]);
            fputcsv($handle, [__('safi.in_stock_cost'), format_money($report->inStockTotalCost)]);
            fputcsv($handle, [__('safi.pending_purchases'), format_money($report->pendingPurchasesTotal)]);
            fputcsv($handle, [__('safi.pending_sales'), format_money($report->pendingSalesTotal)]);
            fputcsv($handle, []);

            // Detailed sales
            fputcsv($handle, [__('safi.sales_in_period')]);
            fputcsv($handle, [
                '#',
                __('safi.purchase_item'),
                __('safi.supplier'),
                __('safi.customer'),
                __('safi.purchase_price'),
                __('safi.sale_price'),
                __('safi.piece_profit'),
                __('safi.notes'),
                __('safi.date'),
            ]);

            foreach ($report->salesDetails as $index => $row) {
                $saleNote = ! empty($row['notes']) ? $row['notes'] : (! empty($row['invoice_notes']) ? $row['invoice_notes'] : '');
                fputcsv($handle, [
                    $index + 1,
                    $row['item'],
                    $row['from'],
                    $row['to'],
                    $row['buy_price'],
                    $row['sell_price'],
                    $row['profit'],
                    $saleNote,
                    $row['sale_date'],
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
