<?php

namespace App\Http\Controllers;

use App\Http\Requests\PartyRequest;
use App\Models\Party;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartyController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');

        $parties = Party::query()
            ->when($search, function ($query, $term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            })
            ->withCount(['purchases', 'sales'])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('parties.index', compact('parties', 'search'));
    }

    public function create(): View
    {
        return view('parties.create');
    }

    public function store(PartyRequest $request): RedirectResponse
    {
        Party::create($request->validated());

        return redirect()->route('parties.index')->with('success', __('safi.party_created'));
    }

    public function show(Party $party): View
    {
        $party->load([
            'purchases' => fn ($q) => $q->with('invoice')->orderBy('date', 'desc')->orderBy('id', 'desc'),
            'sales' => fn ($q) => $q->with('purchase')->orderBy('date', 'desc'),
        ]);

        $totalPurchases = (float) $party->purchases()->sum('price');
        $totalSales = (float) $party->sales()->sum('price');

        return view('parties.show', compact('party', 'totalPurchases', 'totalSales'));
    }

    public function edit(Party $party): View
    {
        return view('parties.edit', compact('party'));
    }

    public function update(PartyRequest $request, Party $party): RedirectResponse
    {
        $party->update($request->validated());

        return redirect()->route('parties.index')->with('success', __('safi.party_updated'));
    }

    public function destroy(Party $party): RedirectResponse
    {
        // Check if party has purchases or sales
        if ($party->purchases()->exists() || $party->sales()->exists()) {
            return redirect()->back()->with('error', __('safi.party_has_records'));
        }

        $party->delete();

        return redirect()->route('parties.index')->with('success', __('safi.party_deleted'));
    }
}
