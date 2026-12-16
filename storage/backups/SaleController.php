<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Http\Requests\SaleRequest;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $partyId = $request->input('to_party_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = Sale::with(['purchase.fromParty', 'toParty', 'treasuryTransaction'])
            ->when($search, function ($q, $term) {
                $q->whereHas('purchase', fn ($pq) => $pq->where('item', 'like', "%{$term}%"))
                    ->orWhereHas('toParty', fn ($tq) => $tq->where('name', 'like', "%{$term}%"));
            })
            ->when($status, fn ($q, $val) => $q->where('status', $val))
            ->when($partyId, fn ($q, $val) => $q->where('to_party_id', $val))
            ->when($dateFrom, fn ($q, $val) => $q->where('date', '>=', $val))
            ->when($dateTo, fn ($q, $val) => $q->where('date', '<=', $val));

        $totalSales = (float) (clone $query)->sum('price');

        // Total buy price of these sales to compute total profit
        $totalCost = (float) DB::table('sales')
            ->join('purchases', 'sales.purchase_id', '=', 'purchases.id')
            ->when($search, function ($q, $term) {
                $q->where('purchases.item', 'like', "%{$term}%");
            })
            ->when($status, fn ($q, $val) => $q->where('sales.status', $val))
            ->when($partyId, fn ($q, $val) => $q->where('sales.to_party_id', $val))
            ->when($dateFrom, fn ($q, $val) => $q->where('sales.date', '>=', $val))
            ->when($dateTo, fn ($q, $val) => $q->where('sales.date', '<=', $val))
            ->sum('purchases.price');

        $totalProfit = $totalSales - $totalCost;

        $sales = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $parties = Party::orderBy('name')->get();
        $availablePurchases = Purchase::with('fromParty')->inStock()->orderBy('date', 'desc')->get();

        return view('sales.index', compact('sales', 'parties', 'availablePurchases', 'totalSales', 'totalProfit', 'search', 'status', 'partyId', 'dateFrom', 'dateTo'));
    }

    public function create(Request $request): View
    {
        $prefillPurchaseId = $request->input('purchase_id');
        $parties = Party::orderBy('name')->get();

        // Available purchases: in stock, or the prefilled one
        $availablePurchases = Purchase::with('fromParty')
            ->where(function ($query) use ($prefillPurchaseId) {
                $query->inStock();
                if ($prefillPurchaseId) {
                    $query->orWhere('id', $prefillPurchaseId);
                }
            })
            ->orderBy('date', 'desc')
            ->get();

        return view('sales.create', compact('availablePurchases', 'parties', 'prefillPurchaseId'));
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['status'] = $data['status'] ?? TransactionStatus::DONE;
            $data['date'] = $data['date'] ?? now('Asia/Amman')->toDateString();

            // Find or automatically create customer (To Party)
            $toPartyId = $data['to_party_id'] ?? null;
            $toPartyName = trim((string)($request->input('to_party_name') ?? ''));
            if (!empty($toPartyName)) {
                $cust = Party::firstOrCreate(['name' => $toPartyName]);
                $toPartyId = $cust->id;
            }

            if (!$toPartyId) {
                $toPartyId = Party::firstOrCreate(['name' => 'عميل عام'])->id;
            }
            $data['to_party_id'] = $toPartyId;

            $sale = Sale::create($data);

            $paymentMethod = $data['payment_method'] ?? 'cash';
            $isCheque = ($paymentMethod === 'cheque');
            $chequeNumber = $isCheque ? ($request->input('cheque_number') ?: null) : null;
            $chequeDueDate = $isCheque ? ($request->input('cheque_due_date') ?: $data['date']) : null;
            $treasuryStatus = $isCheque ? 'pending' : 'completed';

            // Deposit to treasury
            \App\Models\TreasuryTransaction::create([
                'type' => 'in',
                'amount' => $sale->price,
                'payment_method' => $paymentMethod,
                'cheque_number' => $chequeNumber,
                'cheque_due_date' => $chequeDueDate,
                'status' => $treasuryStatus,
                'category' => 'sale',
                'related_id' => $sale->id,
                'title' => 'تحصيل بيع: ' . ($sale->purchase?->item ?? 'بضاعة'),
                'date' => $sale->date,
                'notes' => 'تسجيل عملية البيع بطريقة الدفع: ' . $paymentMethod,
            ]);
        });

        return redirect()->route('sales.index')->with('success', __('safi.sale_created'));
    }

    public function edit(Sale $sale): View
    {
        $parties = Party::orderBy('name')->get();

        // Include current purchase plus any other unsold purchases
        $availablePurchases = Purchase::with('fromParty')
            ->where(function ($query) use ($sale) {
                $query->inStock()->orWhere('id', $sale->purchase_id);
            })
            ->orderBy('date', 'desc')
            ->get();

        $treasuryTransaction = \App\Models\TreasuryTransaction::where('category', 'sale')
            ->where('related_id', $sale->id)
            ->first();

        return view('sales.edit', compact('sale', 'availablePurchases', 'parties', 'treasuryTransaction'));
    }

    public function update(SaleRequest $request, Sale $sale): RedirectResponse
    {
        DB::transaction(function () use ($request, $sale) {
            $sale->update($request->validated());

            $existingTx = \App\Models\TreasuryTransaction::where('category', 'sale')
                ->where('related_id', $sale->id)
                ->first();

            if ($request->boolean('deposit_to_treasury')) {
                $method = $request->input('treasury_payment_method', 'cash');
                $isCheque = ($method === 'cheque');

                $data = [
                    'type' => 'in',
                    'amount' => $sale->price,
                    'payment_method' => $method,
                    'cheque_number' => $isCheque ? $request->input('treasury_cheque_number') : null,
                    'cheque_due_date' => $isCheque ? $request->input('treasury_cheque_due_date') : null,
                    'status' => $isCheque ? ($existingTx?->status ?? 'pending') : 'completed',
                    'category' => 'sale',
                    'related_id' => $sale->id,
                    'title' => 'تحصيل بيع: ' . ($sale->purchase?->item ?? 'بضاعة'),
                    'date' => $sale->date,
                    'notes' => 'إيداع تلقائي في الصندوق عند تسجيل/تعديل عملية البيع',
                ];

                if ($existingTx) {
                    $existingTx->update($data);
                } else {
                    \App\Models\TreasuryTransaction::create($data);
                }
            } elseif ($existingTx) {
                $existingTx->delete();
            }
        });

        return redirect()->route('sales.index')->with('success', __('safi.sale_updated'));
    }

    public function destroy(Sale $sale): RedirectResponse
    {
        DB::transaction(function () use ($sale) {
            \App\Models\TreasuryTransaction::where('category', 'sale')
                ->where('related_id', $sale->id)
                ->delete();

            $sale->delete(); // Hard delete so purchase becomes in stock again without unique conflicts
        });

        return redirect()->route('sales.index')->with('success', __('safi.sale_deleted'));
    }

    public function markAsDone(Sale $sale): RedirectResponse
    {
        $sale->update(['status' => TransactionStatus::DONE]);

        return redirect()->back()->with('success', __('safi.sale_marked_done'));
    }
}
