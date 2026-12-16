<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\TreasuryTransaction;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected ReportService $reportService) {}

    public function __invoke(): View
    {
        $now = Carbon::today('Asia/Amman');
        $startOfMonth = $now->clone()->startOfMonth();
        $endOfMonth = $now->clone()->endOfMonth();

        // This month's report summary
        $monthlyReport = $this->reportService->generateReport('monthly', $startOfMonth, $endOfMonth);

        // Treasury Liquidity Summary for Dashboard
        $cashIn = (float) TreasuryTransaction::where('status', 'completed')
            ->where('type', 'in')
            ->sum('amount');

        $cashOut = (float) TreasuryTransaction::where('status', 'completed')
            ->where('type', 'out')
            ->sum('amount');

        $treasuryBalance = $cashIn - $cashOut;
        $pendingChequesIn = (float) TreasuryTransaction::where('payment_method', 'cheque')
            ->where('status', 'pending')
            ->where('type', 'in')
            ->sum('amount');

        // Recent 10 transactions (interleaving purchases, sales, expenses, incomes)
        $recentPurchases = Purchase::with('fromParty')->latest('date')->latest('id')->limit(5)->get()->map(function ($p) {
            return [
                'type' => 'purchase',
                'title' => $p->item,
                'party' => $p->fromParty?->name ?? '-',
                'amount' => (float) $p->price,
                'status' => $p->status,
                'date' => $p->date,
                'created_at' => $p->created_at,
                'route' => route('purchases.index', ['search' => $p->item]),
            ];
        });

        $recentSales = Sale::with(['purchase', 'toParty'])->latest('date')->latest('id')->limit(5)->get()->map(function ($s) {
            return [
                'type' => 'sale',
                'title' => $s->purchase?->item ?? '-',
                'party' => $s->toParty?->name ?? '-',
                'amount' => (float) $s->price,
                'profit' => (float) $s->profit,
                'status' => $s->status,
                'date' => $s->date,
                'created_at' => $s->created_at,
                'route' => route('sales.index'),
            ];
        });

        $recentExpenses = Expense::latest('date')->latest('id')->limit(3)->get()->map(function ($e) {
            return [
                'type' => 'expense',
                'title' => $e->title,
                'party' => '-',
                'amount' => (float) $e->amount,
                'status' => TransactionStatus::DONE,
                'date' => $e->date,
                'created_at' => $e->created_at,
                'route' => route('expenses.index'),
            ];
        });

        $recentIncomes = Income::latest('date')->latest('id')->limit(3)->get()->map(function ($i) {
            return [
                'type' => 'income',
                'title' => $i->title,
                'party' => '-',
                'amount' => (float) $i->amount,
                'status' => TransactionStatus::DONE,
                'date' => $i->date,
                'created_at' => $i->created_at,
                'route' => route('incomes.index'),
            ];
        });

        $recentTransactions = $recentPurchases
            ->concat($recentSales)
            ->concat($recentExpenses)
            ->concat($recentIncomes)
            ->sortByDesc('date')
            ->values()
            ->take(10);

        return view('dashboard', compact('monthlyReport', 'recentTransactions', 'treasuryBalance', 'pendingChequesIn'));
    }
}
