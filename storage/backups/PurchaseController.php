<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Http\Requests\PurchaseRequest;
use App\Models\Party;
use App\Models\Purchase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $stock = $request->input('stock'); // 'in_stock', 'sold'
        $partyId = $request->input('from_party_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = Purchase::with(['fromParty', 'sale.toParty', 'treasuryTransaction'])
            ->when($search, function ($q, $term) {
                $q->where('item', 'like', "%{$term}%")
                    ->orWhereHas('fromParty', fn ($pq) => $pq->where('name', 'like', "%{$term}%"));
            })
            ->when($status, fn ($q, $val) => $q->where('status', $val))
            ->when($partyId, fn ($q, $val) => $q->where('from_party_id', $val))
            ->when($dateFrom, fn ($q, $val) => $q->where('date', '>=', $val))
            ->when($dateTo, fn ($q, $val) => $q->where('date', '<=', $val));

        if ($stock === 'in_stock') {
            $query->inStock();
        } elseif ($stock === 'sold') {
            $query->sold();
        }

        $totalFiltered = (float) (clone $query)->sum('price');
        $purchases = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $parties = Party::orderBy('name')->get();

        return view('purchases.index', compact('purchases', 'parties', 'totalFiltered', 'search', 'status', 'stock', 'partyId', 'dateFrom', 'dateTo'));
    }

    public function create(): View
    {
        $parties = Party::orderBy('name')->get();

        return view('purchases.create', compact('parties'));
    }

    public function store(PurchaseRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['status'] = $data['status'] ?? TransactionStatus::DONE;
            $data['date'] = $data['date'] ?? now('Asia/Amman')->toDateString();

            // Find or automatically create supplier (From Party)
            $fromPartyId = $data['from_party_id'] ?? null;
            $fromPartyName = trim((string)($request->input('from_party_name') ?? ''));
            if (!empty($fromPartyName)) {
                $party = Party::firstOrCreate(['name' => $fromPartyName]);
                $fromPartyId = $party->id;
            }

            if (!$fromPartyId) {
                // Fallback to default or first party if empty
                $fromPartyId = Party::firstOrCreate(['name' => 'مورد عام'])->id;
            }

            $purchase = Purchase::create([
                'item' => $data['item'],
                'price' => $data['price'],
                'from_party_id' => $fromPartyId,
                'status' => $data['status'],
                'date' => $data['date'],
                'notes' => $data['notes'] ?? null,
            ]);

            $paymentMethod = $data['payment_method'] ?? 'cash';
            $isCheque = ($paymentMethod === 'cheque');
            $chequeNumber = $isCheque ? ($request->input('cheque_number') ?: null) : null;
            $chequeDueDate = $isCheque ? ($request->input('cheque_due_date') ?: $data['date']) : null;
            $treasuryStatus = $isCheque ? 'pending' : 'completed';

            // Find or automatically create customer (To Party) if provided
            $toPartyId = $data['to_party_id'] ?? null;
            $toPartyName = trim((string)($request->input('to_party_name') ?? ''));
            if (!empty($toPartyName)) {
                $cust = Party::firstOrCreate(['name' => $toPartyName]);
                $toPartyId = $cust->id;
            }

            // If to_party and sell_price are provided, record direct sale immediately
            if (!empty($toPartyId) && isset($data['sell_price']) && $data['sell_price'] !== '') {
                $sale = \App\Models\Sale::create([
                    'purchase_id' => $purchase->id,
                    'to_party_id' => $toPartyId,
                    'price' => $data['sell_price'],
                    'status' => TransactionStatus::DONE,
                    'date' => $data['date'],
                    'notes' => 'بيع مباشر عند تسجيل الشراء',
                ]);

                // Deposit sale amount into treasury (using the selected payment method)
                \App\Models\TreasuryTransaction::create([
                    'type' => 'in',
                    'amount' => $sale->price,
                    'payment_method' => $paymentMethod,
                    'cheque_number' => $chequeNumber,
                    'cheque_due_date' => $chequeDueDate,
                    'status' => $treasuryStatus,
                    'category' => 'sale',
                    'related_id' => $sale->id,
                    'title' => 'تحصيل بيع: ' . $purchase->item,
                    'date' => $sale->date,
                    'notes' => 'تسجيل تلقائي عند البيع المباشر (' . $paymentMethod . ')',
                ]);
            }

            // Record purchase payment in treasury
            // If cash/cliq/cheque: recorded in Treasury (cash & cliq take money from box, cheque pending/cleared)
            // If credit: recorded as credit (ذمم موردين) without subtracting from liquid cash
            \App\Models\TreasuryTransaction::create([
                'type' => 'out',
                'amount' => $purchase->price,
                'payment_method' => $paymentMethod,
                'cheque_number' => $chequeNumber,
                'cheque_due_date' => $chequeDueDate,
                'status' => $treasuryStatus,
                'category' => 'purchase',
                'related_id' => $purchase->id,
                'title' => 'شراء بضاعة: ' . $purchase->item,
                'date' => $purchase->date,
                'notes' => 'تسجيل الشراء بطريقة الدفع: ' . $paymentMethod,
            ]);
        });

        return redirect()->route('purchases.index')->with('success', __('safi.purchase_created'));
    }

    public function edit(Purchase $purchase): View
    {
        $parties = Party::orderBy('name')->get();

        $treasuryTransaction = \App\Models\TreasuryTransaction::where('category', 'purchase')
            ->where('related_id', $purchase->id)
            ->first();

        return view('purchases.edit', compact('purchase', 'parties', 'treasuryTransaction'));
    }

    public function update(PurchaseRequest $request, Purchase $purchase): RedirectResponse
    {
        DB::transaction(function () use ($request, $purchase) {
            $purchase->update($request->validated());

            $existingTx = \App\Models\TreasuryTransaction::where('category', 'purchase')
                ->where('related_id', $purchase->id)
                ->first();

            if ($request->boolean('deduct_from_treasury')) {
                $method = $request->input('treasury_payment_method', 'cash');
                $isCheque = ($method === 'cheque');

                $data = [
                    'type' => 'out',
                    'amount' => $purchase->price,
                    'payment_method' => $method,
                    'cheque_number' => $isCheque ? $request->input('treasury_cheque_number') : null,
                    'cheque_due_date' => $isCheque ? $request->input('treasury_cheque_due_date') : null,
                    'status' => $isCheque ? ($existingTx?->status ?? 'pending') : 'completed',
                    'category' => 'purchase',
                    'related_id' => $purchase->id,
                    'title' => 'شراء بضاعة: ' . $purchase->item,
                    'date' => $purchase->date,
                    'notes' => 'خصم/تسجيل تلقائي في الصندوق عند تسجيل/تعديل الشراء',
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

        return redirect()->route('purchases.index')->with('success', __('safi.purchase_updated'));
    }

    public function destroy(Purchase $purchase): RedirectResponse
    {
        DB::transaction(function () use ($purchase) {
            // Delete related treasury transaction if any
            \App\Models\TreasuryTransaction::where('category', 'purchase')
                ->where('related_id', $purchase->id)
                ->delete();

            // If the item has a related sale, delete the sale as well
            if ($purchase->sale) {
                \App\Models\TreasuryTransaction::where('category', 'sale')
                    ->where('related_id', $purchase->sale->id)
                    ->delete();
                $purchase->sale->delete();
            }
            $purchase->delete();
        });

        return redirect()->route('purchases.index')->with('success', __('safi.purchase_deleted'));
    }

    public function markAsDone(Purchase $purchase): RedirectResponse
    {
        $purchase->update(['status' => TransactionStatus::DONE]);

        return redirect()->back()->with('success', __('safi.purchase_marked_done'));
    }
}
