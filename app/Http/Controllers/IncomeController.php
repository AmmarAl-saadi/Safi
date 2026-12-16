<?php

namespace App\Http\Controllers;

use App\Http\Requests\IncomeRequest;
use App\Models\Income;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncomeController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = Income::query()
            ->when($search, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($dateFrom, fn ($q, $val) => $q->where('date', '>=', $val))
            ->when($dateTo, fn ($q, $val) => $q->where('date', '<=', $val));

        $totalAmount = (float) (clone $query)->sum('amount');
        $incomes = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('incomes.index', compact('incomes', 'totalAmount', 'search', 'dateFrom', 'dateTo'));
    }

    public function create(): View
    {
        return view('incomes.create');
    }

    public function store(IncomeRequest $request): RedirectResponse
    {
        Income::create($request->validated());

        return redirect()->route('incomes.index')->with('success', __('safi.income_created'));
    }

    public function edit(Income $income): View
    {
        return view('incomes.edit', compact('income'));
    }

    public function update(IncomeRequest $request, Income $income): RedirectResponse
    {
        $income->update($request->validated());

        return redirect()->route('incomes.index')->with('success', __('safi.income_updated'));
    }

    public function destroy(Income $income): RedirectResponse
    {
        $income->delete();

        return redirect()->route('incomes.index')->with('success', __('safi.income_deleted'));
    }
}
