<?php

namespace App\Http\Controllers;

use App\Models\TreasuryTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TreasuryController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->input('type');
        $paymentMethod = $request->input('payment_method');
        $status = $request->input('status');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = TreasuryTransaction::query()
            ->when($type, fn ($q, $v) => $q->where('type', $v))
            ->when($paymentMethod, fn ($q, $v) => $q->where('payment_method', $v))
            ->when($status, fn ($q, $v) => $q->where('status', $v))
            ->when($dateFrom, fn ($q, $v) => $q->where('date', '>=', $v))
            ->when($dateTo, fn ($q, $v) => $q->where('date', '<=', $v));

        // 1. Total available Treasury balance (Completed Cash, CliQ, and Cleared Cheques)
        // Note: 'credit' (ذمم/آجل) is not liquid money in the box, so it does not affect current liquid balance.
        $cashIn = (float) TreasuryTransaction::where('status', 'completed')
            ->where('type', 'in')
            ->whereIn('payment_method', ['cash', 'cliq', 'cheque'])
            ->sum('amount');

        $cashOut = (float) TreasuryTransaction::where('status', 'completed')
            ->where('type', 'out')
            ->whereIn('payment_method', ['cash', 'cliq', 'cheque'])
            ->sum('amount');

        $currentBalance = $cashIn - $cashOut;

        // Total Inflows Breakdown
        $totalInflows = $cashIn;

        // Total Outflows Breakdown
        $totalOutflows = $cashOut;

        // 4. Pending Cheques In
        $pendingChequesIn = (float) TreasuryTransaction::where('payment_method', 'cheque')
            ->where('status', 'pending')
            ->where('type', 'in')
            ->sum('amount');

        // 5. Pending Cheques Out
        $pendingChequesOut = (float) TreasuryTransaction::where('payment_method', 'cheque')
            ->where('status', 'pending')
            ->where('type', 'out')
            ->sum('amount');

        // 6. Outstanding Credit / Receivables & Payables (ذمم دائنة ومدينة)
        $creditIn = (float) TreasuryTransaction::where('payment_method', 'credit')
            ->where('type', 'in')
            ->sum('amount');

        $creditOut = (float) TreasuryTransaction::where('payment_method', 'credit')
            ->where('type', 'out')
            ->sum('amount');

        // Purchases vs Expenses vs Others inside Outflows
        $purchasesOut = (float) TreasuryTransaction::where('category', 'purchase')
            ->where('status', 'completed')
            ->whereIn('payment_method', ['cash', 'cliq', 'cheque'])
            ->sum('amount');

        $expensesOut = (float) TreasuryTransaction::where('category', 'expense')
            ->where('status', 'completed')
            ->whereIn('payment_method', ['cash', 'cliq', 'cheque'])
            ->sum('amount');

        $transactions = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('treasury.index', compact(
            'transactions',
            'currentBalance',
            'totalInflows',
            'totalOutflows',
            'pendingChequesIn',
            'pendingChequesOut',
            'creditIn',
            'creditOut',
            'purchasesOut',
            'expensesOut',
            'type',
            'paymentMethod',
            'status',
            'dateFrom',
            'dateTo'
        ));
    }

    public function create(): View
    {
        return view('treasury.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:in,out',
            'amount' => 'required|numeric|min:0.001',
            'payment_method' => 'required|in:cash,cheque,cliq,credit',
            'cheque_number' => 'nullable|required_if:payment_method,cheque|string|max:100|unique:treasury_transactions,cheque_number',
            'cheque_due_date' => 'nullable|required_if:payment_method,cheque|date',
            'status' => 'required|in:completed,pending',
            'category' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        TreasuryTransaction::create($validated);

        return redirect()->route('treasury.index')->with('success', __('safi.treasury_transaction_added'));
    }

    public function markAsCompleted(TreasuryTransaction $transaction): RedirectResponse
    {
        $transaction->update(['status' => 'completed']);

        return redirect()->back()->with('success', __('safi.treasury_cheque_cleared'));
    }

    public function destroy(TreasuryTransaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return redirect()->route('treasury.index')->with('success', __('safi.treasury_transaction_deleted'));
    }
}
