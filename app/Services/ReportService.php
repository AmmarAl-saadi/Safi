<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\EmployeeTransaction;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\TreasuryTransaction;
use App\Services\DTO\ReportSummaryDTO;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Compute report summary for any date range with inclusive boundaries.
     * Formula:
     *   Gross Profit = Sum(sale.price - purchase.price) for DONE sales in the period.
     *   Net Profit = Gross Profit + Other Income - Total Expenses.
     */
    public function generateReport(string $type, Carbon $startDate, Carbon $endDate): ReportSummaryDTO
    {
        $startStr = $startDate->clone()->startOfDay()->toDateString();
        $endStr = $endDate->clone()->endOfDay()->toDateString();

        // 1. Total purchases paid in period (status = done)
        $totalPurchasesPaid = (float) Purchase::whereBetween('date', [$startStr, $endStr])
            ->where('status', TransactionStatus::DONE->value)
            ->sum('price');

        // 2. Total sales received in period (status = done)
        $totalSalesReceived = (float) Sale::whereBetween('date', [$startStr, $endStr])
            ->where('status', TransactionStatus::DONE->value)
            ->sum('price');

        // 3. Gross profit from sold pieces (only DONE sales)
        // SUM(sales.price - purchases.price)
        $grossProfitData = DB::table('sales')
            ->join('purchases', 'sales.purchase_id', '=', 'purchases.id')
            ->whereBetween('sales.date', [$startStr, $endStr])
            ->where('sales.status', TransactionStatus::DONE->value)
            ->selectRaw('COALESCE(SUM(sales.price - purchases.price), 0) as gross_profit')
            ->first();

        $grossProfit = (float) ($grossProfitData?->gross_profit ?? 0);

        // 4. Total expenses in period
        $totalExpenses = (float) Expense::whereBetween('date', [$startStr, $endStr])
            ->sum('amount');

        // 5. Total other income in period
        $otherIncome = (float) Income::whereBetween('date', [$startStr, $endStr])
            ->sum('amount');

        // 6. Net Profit = Gross Profit + Other Income - Expenses
        $netProfit = $grossProfit + $otherIncome - $totalExpenses;

        // 7. Inventory in stock as of end of period
        // Purchases up to endStr that either had no sale, or whose sale was created AFTER the end of the period
        $inStockData = DB::table('purchases')
            ->leftJoin('sales', 'purchases.id', '=', 'sales.purchase_id')
            ->whereNull('purchases.deleted_at')
            ->where('purchases.date', '<=', $endStr)
            ->where(function ($query) use ($endStr) {
                $query->whereNull('sales.id')
                    ->orWhere('sales.date', '>', $endStr);
            })
            ->selectRaw('COUNT(purchases.id) as in_stock_count, COALESCE(SUM(purchases.price), 0) as in_stock_cost')
            ->first();

        $inStockCount = (int) ($inStockData?->in_stock_count ?? 0);
        $inStockTotalCost = (float) ($inStockData?->in_stock_cost ?? 0);

        // 8. Pending summaries (outstanding overall)
        $pendingPurchasesTotal = (float) Purchase::where('status', TransactionStatus::PENDING->value)->sum('price');
        $pendingSalesTotal = (float) Sale::where('status', TransactionStatus::PENDING->value)->sum('price');

        // 8b. Treasury movements in the period
        $treasuryCashIn = (float) TreasuryTransaction::whereBetween('date', [$startStr, $endStr])
            ->where('type', 'in')
            ->whereIn('status', ['completed', 'done', TransactionStatus::DONE->value])
            ->whereIn('payment_method', ['cash', 'cliq', 'cheque'])
            ->sum('amount');

        $treasuryChequesIn = (float) TreasuryTransaction::whereBetween('date', [$startStr, $endStr])
            ->where('type', 'in')
            ->where('payment_method', 'cheque')
            ->sum('amount');

        $treasuryCashOut = (float) TreasuryTransaction::whereBetween('date', [$startStr, $endStr])
            ->where('type', 'out')
            ->whereIn('status', ['completed', 'done', TransactionStatus::DONE->value])
            ->whereIn('payment_method', ['cash', 'cliq', 'cheque'])
            ->sum('amount');

        $treasuryChequesOut = (float) TreasuryTransaction::whereBetween('date', [$startStr, $endStr])
            ->where('type', 'out')
            ->where('payment_method', 'cheque')
            ->sum('amount');

        // Total available liquid balance in the Treasury up to this period end (Cash, CliQ, Cleared Cheques)
        $currentTreasuryBalance = (float) TreasuryTransaction::whereIn('status', ['completed', 'done', TransactionStatus::DONE->value])
            ->where('date', '<=', $endStr)
            ->where('type', 'in')
            ->whereIn('payment_method', ['cash', 'cliq', 'cheque'])
            ->sum('amount')
            - (float) TreasuryTransaction::whereIn('status', ['completed', 'done', TransactionStatus::DONE->value])
                ->where('date', '<=', $endStr)
                ->where('type', 'out')
                ->whereIn('payment_method', ['cash', 'cliq', 'cheque'])
                ->sum('amount');

        // 9. Detailed sales rows in period
        $salesDetails = Sale::with(['purchase.invoice', 'toParty', 'treasuryTransaction'])
            ->whereBetween('date', [$startStr, $endStr])
            ->where('status', TransactionStatus::DONE->value)
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($sale) {
                $buyPrice = (float) ($sale->purchase?->price ?? 0);
                $sellPrice = (float) $sale->price;

                $saleTime = $sale->created_at ? Carbon::parse($sale->created_at)->timezone('Asia/Amman')->format('H:i') : null;
                $purchaseTime = $sale->purchase?->created_at ? Carbon::parse($sale->purchase->created_at)->timezone('Asia/Amman')->format('H:i') : null;

                $invoiceNo = $sale->invoice_no ?? $sale->purchase?->invoice?->invoice_no;
                $invoiceNotes = $sale->purchase?->invoice?->notes;

                $paymentMethod = $sale->treasuryTransaction?->payment_method ?? 'cash';
                $customerPhone = $sale->toParty?->phone;
                $customerNotes = $sale->toParty?->notes;

                return [
                    'id' => $sale->id,
                    'item' => $sale->purchase?->item ?? '-',
                    'from' => $sale->purchase?->fromParty?->name ?? '-',
                    'to' => $sale->toParty?->name ?? '-',
                    'customer_phone' => $customerPhone,
                    'customer_notes' => $customerNotes,
                    'payment_method' => $paymentMethod,
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                    'profit' => $sellPrice - $buyPrice,
                    'purchase_date' => $sale->purchase?->date ? $sale->purchase->date->format('Y-m-d') : '-',
                    'purchase_time' => $purchaseTime,
                    'sale_date' => $sale->date->format('Y-m-d'),
                    'sale_time' => $saleTime,
                    'invoice_no' => $invoiceNo,
                    'invoice_notes' => $invoiceNotes,
                    'notes' => $sale->notes ?? '',
                ];
            })
            ->toArray();

        // 9b. Detailed purchases grouped by invoice lines (so multiple quantities of the same item appear on one line)
        $purchases = Purchase::with(['fromParty', 'sale.toParty', 'invoice'])
            ->whereBetween('date', [$startStr, $endStr])
            ->where('status', TransactionStatus::DONE->value)
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $groupedPurchases = [];
        foreach ($purchases as $p) {
            $sale = $p->sale;
            $invoiceNo = $p->invoice?->invoice_no ?? ('INV-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT));
            $invoiceNotes = $p->invoice?->notes;
            $representative = $p->representative ?? $p->invoice?->representative;
            $resolvedNotes = ! empty($p->notes) ? $p->notes : ($invoiceNotes ?? '');
            $unitCost = (float) ($p->unit_price ?? $p->price);
            $sellPrice = $sale ? (float) $sale->price : null;
            $profit = $sale ? ($sellPrice - (float) $p->price) : null;
            $toParty = $sale?->toParty?->name ?? null;

            // Grouping key: invoice + item name + notes
            $groupKey = ($p->purchase_invoice_id ?? 'solo_'.$p->id).'_'.$p->item.'_'.$resolvedNotes;

            if (! isset($groupedPurchases[$groupKey])) {
                $groupedPurchases[$groupKey] = [
                    'id' => $p->id,
                    'item' => $p->item,
                    'quantity' => 0,
                    'unit_price' => $unitCost,
                    'from' => $p->fromParty?->name ?? '-',
                    'representative' => $representative,
                    'to' => $toParty,
                    'customers' => [],
                    'price' => 0.0,
                    'sell_price' => null,
                    'profit' => null,
                    'date' => $p->date->format('Y-m-d'),
                    'time' => $p->created_at ? $p->created_at->format('H:i') : null,
                    'sale_date' => $sale?->date ? $sale->date->format('Y-m-d') : null,
                    'sale_time' => $sale?->created_at ? $sale->created_at->format('H:i') : null,
                    'in_stock_count' => 0,
                    'sold_count' => 0,
                    'is_in_stock' => true,
                    'invoice_no' => $invoiceNo,
                    'invoice_notes' => $invoiceNotes,
                    'notes' => $resolvedNotes,
                ];
            }

            $groupedPurchases[$groupKey]['quantity']++;
            $groupedPurchases[$groupKey]['price'] = round($groupedPurchases[$groupKey]['price'] + (float) $p->price, 3);

            if ($p->isInStock()) {
                $groupedPurchases[$groupKey]['in_stock_count']++;
            } else {
                $groupedPurchases[$groupKey]['sold_count']++;
            }

            if ($sellPrice !== null) {
                $groupedPurchases[$groupKey]['sell_price'] = round(($groupedPurchases[$groupKey]['sell_price'] ?? 0) + $sellPrice, 3);
                $groupedPurchases[$groupKey]['profit'] = round(($groupedPurchases[$groupKey]['profit'] ?? 0) + $profit, 3);
            }

            if ($toParty && ! in_array($toParty, $groupedPurchases[$groupKey]['customers'], true)) {
                $groupedPurchases[$groupKey]['customers'][] = $toParty;
            }
        }

        $purchasesDetails = array_map(function ($row) {
            $row['is_in_stock'] = ($row['in_stock_count'] > 0);
            if (! empty($row['customers'])) {
                $row['to'] = implode(', ', $row['customers']);
            }

            return $row;
        }, array_values($groupedPurchases));

        // 9c. Detailed expenses rows in period
        $expensesDetails = Expense::whereBetween('date', [$startStr, $endStr])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($e) {
                $eTime = $e->created_at ? Carbon::parse($e->created_at)->timezone('Asia/Amman')->format('H:i') : null;

                return [
                    'id' => $e->id,
                    'title' => $e->title,
                    'amount' => (float) $e->amount,
                    'notes' => $e->notes ?? '',
                    'date' => $e->date->format('Y-m-d'),
                    'time' => $eTime,
                ];
            })
            ->toArray();

        // 9d. Detailed incomes rows in period
        $incomesDetails = Income::whereBetween('date', [$startStr, $endStr])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($i) {
                $iTime = $i->created_at ? Carbon::parse($i->created_at)->timezone('Asia/Amman')->format('H:i') : null;

                return [
                    'id' => $i->id,
                    'title' => $i->title,
                    'amount' => (float) $i->amount,
                    'notes' => $i->notes ?? '',
                    'date' => $i->date->format('Y-m-d'),
                    'time' => $iTime,
                ];
            })
            ->toArray();

        // 9e. Detailed employee transactions in period (Salaries, Advances, Bonuses, Deductions)
        $employeesDetails = EmployeeTransaction::with('employee')
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('date', [$startStr, $endStr])
                    ->orWhereDate('date', '>=', $startStr)
                    ->whereDate('date', '<=', $endStr);
            })
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($tx) {
                $txTime = $tx->created_at ? Carbon::parse($tx->created_at)->timezone('Asia/Amman')->format('H:i') : null;

                $typeLabel = match ($tx->type) {
                    'salary' => 'صرف راتب شهري',
                    'advance' => 'سلفة مالية',
                    'bonus' => 'مكافأة / حافز',
                    'deduction' => 'خصم إداري',
                    default => $tx->type,
                };

                $methodLabel = match ($tx->payment_method) {
                    'cash' => 'نقداً (كاش)',
                    'cliq' => 'كليك (CliQ)',
                    'cheque' => 'شيك',
                    'bank' => 'تحويل بنكي',
                    default => $tx->payment_method ?? 'نقداً (كاش)',
                };

                return [
                    'id' => $tx->id,
                    'employee_id' => $tx->employee_id,
                    'employee_name' => $tx->employee?->name ?? 'غير محدد',
                    'job_title' => $tx->employee?->job_title ?? '-',
                    'phone' => $tx->employee?->phone ?? '-',
                    'salary' => (float) ($tx->employee?->salary ?? 0),
                    'type' => $tx->type,
                    'type_label' => $typeLabel,
                    'amount' => (float) $tx->amount,
                    'payment_method' => $methodLabel,
                    'notes' => $tx->notes ?? '',
                    'date' => $tx->date ? (is_string($tx->date) ? substr($tx->date, 0, 10) : $tx->date->format('Y-m-d')) : '-',
                    'time' => $txTime,
                ];
            })
            ->toArray();

        // 10. Period breakdown & chart data (Yearly: monthly; Monthly: daily; Daily: hourly or transaction breakdown)
        $periodBreakdown = [];
        $chartData = [];

        if ($type === 'yearly') {
            $periodBreakdown = $this->getYearlyMonthlyBreakdown($startDate->year);
            $chartData = $this->formatYearlyChartData($periodBreakdown);
        } elseif ($type === 'monthly') {
            $periodBreakdown = $this->getMonthlyDailyBreakdown($startDate->year, $startDate->month);
            $chartData = $this->formatMonthlyChartData($periodBreakdown);
        }

        $periodTitle = match ($type) {
            'daily' => $startDate->format('Y-m-d'),
            'monthly' => $startDate->translatedFormat('F Y'),
            'yearly' => (string) $startDate->year,
            default => "{$startStr} ~ {$endStr}",
        };

        return new ReportSummaryDTO(
            type: $type,
            periodTitle: $periodTitle,
            startDate: $startStr,
            endDate: $endStr,
            totalPurchasesPaid: $totalPurchasesPaid,
            totalSalesReceived: $totalSalesReceived,
            grossProfit: $grossProfit,
            totalExpenses: $totalExpenses,
            otherIncome: $otherIncome,
            netProfit: $netProfit,
            inStockCount: $inStockCount,
            inStockTotalCost: $inStockTotalCost,
            pendingPurchasesTotal: $pendingPurchasesTotal,
            pendingSalesTotal: $pendingSalesTotal,
            salesDetails: $salesDetails,
            purchasesDetails: $purchasesDetails,
            expensesDetails: $expensesDetails,
            incomesDetails: $incomesDetails,
            employeesDetails: $employeesDetails,
            periodBreakdown: $periodBreakdown,
            chartData: $chartData,
            treasuryCashIn: $treasuryCashIn,
            treasuryChequesIn: $treasuryChequesIn,
            treasuryCashOut: $treasuryCashOut,
            treasuryChequesOut: $treasuryChequesOut,
            currentTreasuryBalance: $currentTreasuryBalance
        );
    }

    protected function getYearlyMonthlyBreakdown(int $year): array
    {
        $breakdown = [];

        for ($month = 1; $month <= 12; $month++) {
            $start = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
            $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

            $purchases = (float) Purchase::whereBetween('date', [$start, $end])
                ->where('status', TransactionStatus::DONE->value)
                ->sum('price');

            $sales = (float) Sale::whereBetween('date', [$start, $end])
                ->where('status', TransactionStatus::DONE->value)
                ->sum('price');

            $grossProfitData = DB::table('sales')
                ->join('purchases', 'sales.purchase_id', '=', 'purchases.id')
                ->whereBetween('sales.date', [$start, $end])
                ->where('sales.status', TransactionStatus::DONE->value)
                ->selectRaw('COALESCE(SUM(sales.price - purchases.price), 0) as gross_profit')
                ->first();
            $grossProfit = (float) ($grossProfitData?->gross_profit ?? 0);

            $expenses = (float) Expense::whereBetween('date', [$start, $end])->sum('amount');
            $income = (float) Income::whereBetween('date', [$start, $end])->sum('amount');
            $netProfit = $grossProfit + $income - $expenses;

            $monthLabel = Carbon::create($year, $month, 1)->translatedFormat('M');

            $breakdown[] = [
                'month' => $month,
                'label' => $monthLabel,
                'purchases' => $purchases,
                'sales' => $sales,
                'gross_profit' => $grossProfit,
                'expenses' => $expenses,
                'other_income' => $income,
                'net_profit' => $netProfit,
            ];
        }

        return $breakdown;
    }

    protected function getMonthlyDailyBreakdown(int $year, int $month): array
    {
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
        $breakdown = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateStr = Carbon::create($year, $month, $day)->toDateString();

            $purchases = (float) Purchase::where('date', $dateStr)
                ->where('status', TransactionStatus::DONE->value)
                ->sum('price');

            $sales = (float) Sale::where('date', $dateStr)
                ->where('status', TransactionStatus::DONE->value)
                ->sum('price');

            $grossProfitData = DB::table('sales')
                ->join('purchases', 'sales.purchase_id', '=', 'purchases.id')
                ->where('sales.date', $dateStr)
                ->where('sales.status', TransactionStatus::DONE->value)
                ->selectRaw('COALESCE(SUM(sales.price - purchases.price), 0) as gross_profit')
                ->first();
            $grossProfit = (float) ($grossProfitData?->gross_profit ?? 0);

            $expenses = (float) Expense::where('date', $dateStr)->sum('amount');
            $income = (float) Income::where('date', $dateStr)->sum('amount');
            $netProfit = $grossProfit + $income - $expenses;

            $breakdown[] = [
                'day' => $day,
                'date' => $dateStr,
                'label' => (string) $day,
                'purchases' => $purchases,
                'sales' => $sales,
                'gross_profit' => $grossProfit,
                'expenses' => $expenses,
                'other_income' => $income,
                'net_profit' => $netProfit,
            ];
        }

        return $breakdown;
    }

    protected function formatYearlyChartData(array $breakdown): array
    {
        return [
            'labels' => array_column($breakdown, 'label'),
            'purchases' => array_column($breakdown, 'purchases'),
            'sales' => array_column($breakdown, 'sales'),
            'expenses' => array_column($breakdown, 'expenses'),
            'netProfit' => array_column($breakdown, 'net_profit'),
        ];
    }

    protected function formatMonthlyChartData(array $breakdown): array
    {
        // Filter only days with financial activity (purchases, sales, expenses, or income/profit)
        $activeDays = array_values(array_filter($breakdown, function ($item) {
            return abs($item['purchases']) > 0.001
                || abs($item['sales']) > 0.001
                || abs($item['expenses']) > 0.001
                || abs($item['other_income']) > 0.001
                || abs($item['net_profit']) > 0.001;
        }));

        $dataToUse = count($activeDays) > 0 ? $activeDays : $breakdown;

        $labels = array_map(function ($item) {
            $date = Carbon::parse($item['date']);

            return app()->getLocale() === 'ar'
                ? $date->translatedFormat('j M')
                : $date->format('j M');
        }, $dataToUse);

        return [
            'labels' => $labels,
            'purchases' => array_column($dataToUse, 'purchases'),
            'sales' => array_column($dataToUse, 'sales'),
            'expenses' => array_column($dataToUse, 'expenses'),
            'netProfit' => array_column($dataToUse, 'net_profit'),
        ];
    }
}
