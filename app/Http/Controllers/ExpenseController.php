<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = Expense::query()
            ->when($search, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($dateFrom, fn ($q, $val) => $q->where('date', '>=', $val))
            ->when($dateTo, fn ($q, $val) => $q->where('date', '<=', $val));

        $totalAmount = (float) (clone $query)->sum('amount');
        $expenses = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('expenses.index', compact('expenses', 'totalAmount', 'search', 'dateFrom', 'dateTo'));
    }

    public function create(): View
    {
        return view('expenses.create');
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        Expense::create($request->validated());

        return redirect()->route('expenses.index')->with('success', __('safi.expense_created'));
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.edit', compact('expense'));
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->validated());

        return redirect()->route('expenses.index')->with('success', __('safi.expense_updated'));
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', __('safi.expense_deleted'));
    }
}
