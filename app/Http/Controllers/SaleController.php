<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Http\Requests\SaleRequest;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\TreasuryTransaction;
use App\Services\InvoiceNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly InvoiceNumberService $invoiceNumbers) {}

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
        $availablePurchases = $this->attachPieceContext(
            Purchase::with(['fromParty', 'invoice'])->inStock()->orderBy('date', 'desc')->get()
        );

        $nextInvoiceNo = $this->invoiceNumbers->reserve('sale', $request->user()?->id);

        return view('sales.index', compact('sales', 'parties', 'availablePurchases', 'totalSales', 'totalProfit', 'search', 'status', 'partyId', 'dateFrom', 'dateTo', 'nextInvoiceNo'));
    }

    public function create(Request $request): View
    {
        $prefillPurchaseId = $request->input('purchase_id');
        $parties = Party::orderBy('name')->get();

        // Available purchases: in stock, or the prefilled one
        $availablePurchases = $this->attachPieceContext(
            Purchase::with(['fromParty', 'invoice'])
                ->where(function ($query) use ($prefillPurchaseId) {
                    $query->inStock();
                    if ($prefillPurchaseId) {
                        $query->orWhere('id', $prefillPurchaseId);
                    }
                })
                ->orderBy('date', 'desc')
                ->get()
        );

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
            $toPartyName = trim((string) ($request->input('to_party_name') ?? ''));
            if (! empty($toPartyName)) {
                $cust = Party::firstOrCreate(['name' => $toPartyName]);
                $toPartyId = $cust->id;
            }

            if (! $toPartyId) {
                $toPartyId = Party::firstOrCreate(['name' => 'عميل عام'])->id;
            }
            $data['to_party_id'] = $toPartyId;

            $data['invoice_no'] = $this->invoiceNumbers->assign('sale', $request->user()?->id);

            $sale = Sale::create($data);

            // The sale form collects the deposit details under treasury_* keys.
            $paymentMethod = $request->input('treasury_payment_method') ?: ($data['payment_method'] ?? 'cash');
            if (! in_array($paymentMethod, ['cash', 'cliq', 'cheque', 'credit'], true)) {
                $paymentMethod = 'cash';
            }

            $isCheque = ($paymentMethod === 'cheque');
            $chequeNumber = $isCheque ? ($request->input('treasury_cheque_number') ?: ($data['cheque_number'] ?? null)) : null;
            $chequeDueDate = $isCheque ? ($request->input('treasury_cheque_due_date') ?: ($data['cheque_due_date'] ?? $data['date'])) : null;
            $treasuryStatus = $isCheque ? 'pending' : 'completed';

            // Deposit to treasury
            TreasuryTransaction::create([
                'type' => 'in',
                'amount' => $sale->price,
                'payment_method' => $paymentMethod,
                'cheque_number' => $chequeNumber,
                'cheque_due_date' => $chequeDueDate,
                'status' => $treasuryStatus,
                'category' => 'sale',
                'related_id' => $sale->id,
                'title' => 'تحصيل بيع: '.($sale->purchase?->item ?? 'بضاعة'),
                'date' => $sale->date,
                'notes' => 'تسجيل عملية البيع بطريقة الدفع: '.$paymentMethod,
            ]);
        });

        return redirect()->route('sales.index')->with('success', __('safi.sale_created'));
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $request->validate([
            'to_party_name' => 'nullable|string|max:255',
            'to_party_id' => 'nullable',
            'payment_method' => 'nullable|in:cash,cliq,cheque,credit',
            'cheque_number' => 'nullable|string|max:100',
            'cheque_due_date' => 'nullable|date',
            'date' => 'nullable|date',
            'invoice_notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.purchase_id' => 'required|exists:purchases,id',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.description' => 'nullable|string|max:500',
        ]);

        $entryDate = $request->input('date') ?: now('Asia/Amman')->toDateString();
        $paymentMethod = $request->input('payment_method') ?: 'cash';
        $isCheque = ($paymentMethod === 'cheque');
        $chequeNumber = $isCheque ? ($request->input('cheque_number') ?: null) : null;
        $chequeDueDate = $isCheque ? ($request->input('cheque_due_date') ?: $entryDate) : null;
        $treasuryStatus = $isCheque ? 'pending' : 'completed';

        DB::transaction(function () use ($request, $entryDate, $paymentMethod, $chequeNumber, $chequeDueDate, $treasuryStatus) {
            // Resolve customer
            $toPartyId = $request->input('to_party_id');
            $toPartyName = trim((string) ($request->input('to_party_name') ?? ''));
            if (! empty($toPartyName)) {
                $cust = Party::firstOrCreate(['name' => $toPartyName]);
                $toPartyId = $cust->id;
            }
            if (! $toPartyId) {
                $toPartyId = Party::firstOrCreate(['name' => 'عميل عام'])->id;
            }

            $invoiceNo = $this->invoiceNumbers->assign('sale', $request->user()?->id);
            $invoiceNotes = trim((string) ($request->input('invoice_notes') ?? ''));
            $items = $request->input('items', []);
            foreach ($items as $row) {
                $purchaseId = $row['purchase_id'] ?? null;
                if (! $purchaseId) {
                    continue;
                }

                // Ensure purchase is still in stock (not sold yet)
                $purchase = Purchase::where('id', $purchaseId)->doesntHave('sale')->first();
                if (! $purchase) {
                    continue; // Skip if already sold
                }

                $sellPrice = (float) ($row['price'] ?? 0);
                $desc = trim((string) ($row['description'] ?? ''));

                $combinedNotes = $desc;
                if (! empty($invoiceNotes)) {
                    $combinedNotes = $combinedNotes ? ($combinedNotes.' | ملاحظة الفاتورة: '.$invoiceNotes) : $invoiceNotes;
                }

                $sale = Sale::create([
                    'invoice_no' => $invoiceNo,
                    'purchase_id' => $purchase->id,
                    'price' => $sellPrice,
                    'to_party_id' => $toPartyId,
                    'status' => TransactionStatus::DONE,
                    'date' => $entryDate,
                    'notes' => $combinedNotes ?: null,
                ]);

                TreasuryTransaction::create([
                    'type' => 'in',
                    'amount' => $sale->price,
                    'payment_method' => $paymentMethod,
                    'cheque_number' => $chequeNumber,
                    'cheque_due_date' => $chequeDueDate,
                    'status' => $treasuryStatus,
                    'category' => 'sale',
                    'related_id' => $sale->id,
                    'title' => 'تحصيل بيع: '.($purchase->item ?? 'بضاعة'),
                    'date' => $sale->date,
                    'notes' => 'فاتورة مبيعات - طريقة الدفع: '.$paymentMethod.($desc ? " ($desc)" : ''),
                ]);
            }
        });

        return redirect()->route('sales.index')->with('success', __('safi.sale_created'));
    }

    public function edit(Sale $sale): View
    {
        $parties = Party::orderBy('name')->get();

        // Include current purchase plus any other unsold purchases
        $availablePurchases = $this->attachPieceContext(
            Purchase::with(['fromParty', 'invoice'])
                ->where(function ($query) use ($sale) {
                    $query->inStock()->orWhere('id', $sale->purchase_id);
                })
                ->orderBy('date', 'desc')
                ->get()
        );

        $treasuryTransaction = TreasuryTransaction::where('category', 'sale')
            ->where('related_id', $sale->id)
            ->first();

        return view('sales.edit', compact('sale', 'availablePurchases', 'parties', 'treasuryTransaction'));
    }

    /**
     * Pieces bought together in one invoice share the same item and price, so each
     * one gets annotated with its position inside the invoice (e.g. "2/17") to keep
     * the purchase dropdowns readable.
     *
     * @param  Collection<int, Purchase>  $purchases
     * @return Collection<int, Purchase>
     */
    private function attachPieceContext(Collection $purchases): Collection
    {
        $invoiceIds = $purchases->pluck('purchase_invoice_id')->filter()->unique()->values();

        if ($invoiceIds->isEmpty()) {
            return $purchases;
        }

        $positions = [];

        DB::table('purchases')
            ->whereIn('purchase_invoice_id', $invoiceIds)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'purchase_invoice_id'])
            ->groupBy('purchase_invoice_id')
            ->each(function (Collection $pieces, string $invoiceId) use (&$positions) {
                $total = $pieces->count();

                $pieces->values()->each(function ($piece, int $index) use (&$positions, $total) {
                    $positions[$piece->id] = ['position' => $index + 1, 'total' => $total];
                });
            });

        foreach ($purchases as $purchase) {
            $context = $positions[$purchase->id] ?? null;

            if ($context === null) {
                continue;
            }

            $purchase->setAttribute('piece_position', $context['position']);
            $purchase->setAttribute('piece_total', $context['total']);
        }

        return $purchases;
    }

    public function update(SaleRequest $request, Sale $sale): RedirectResponse
    {
        DB::transaction(function () use ($request, $sale) {
            $sale->update($request->validated());

            $existingTx = TreasuryTransaction::where('category', 'sale')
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
                    'title' => 'تحصيل بيع: '.($sale->purchase?->item ?? 'بضاعة'),
                    'date' => $sale->date,
                    'notes' => 'إيداع تلقائي في الصندوق عند تسجيل/تعديل عملية البيع',
                ];

                if ($existingTx) {
                    $existingTx->update($data);
                } else {
                    TreasuryTransaction::create($data);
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
            TreasuryTransaction::where('category', 'sale')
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
