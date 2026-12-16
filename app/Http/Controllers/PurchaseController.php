<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Http\Requests\PurchaseRequest;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\PurchaseInvoice;
use App\Models\Sale;
use App\Models\TreasuryTransaction;
use App\Services\InvoiceNumberService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    private const PER_PAGE = 15;

    public function __construct(private readonly InvoiceNumberService $invoiceNumbers) {}

    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $stock = $request->input('stock'); // 'in_stock', 'sold'
        $partyId = $request->input('from_party_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = Purchase::with(['fromParty', 'sale.toParty', 'treasuryTransaction', 'invoice'])
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('purchases.item', 'like', "%{$term}%")
                        ->orWhereHas('fromParty', fn ($pq) => $pq->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($status, fn ($q, $val) => $q->where('purchases.status', $val))
            ->when($partyId, fn ($q, $val) => $q->where('purchases.from_party_id', $val))
            ->when($dateFrom, fn ($q, $val) => $q->where('purchases.date', '>=', $val))
            ->when($dateTo, fn ($q, $val) => $q->where('purchases.date', '<=', $val));

        if ($stock === 'in_stock') {
            $query->inStock();
        } elseif ($stock === 'sold') {
            $query->sold();
        }

        $summary = $this->invoiceSummary($query);
        $page = max(1, (int) $request->input('page', 1));
        $pageSummary = $summary->forPage($page, self::PER_PAGE)->values();

        $invoices = new LengthAwarePaginator(
            $this->invoiceRows($pageSummary),
            $summary->count(),
            self::PER_PAGE,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        );
        $invoices->withQueryString();

        $totalFiltered = (float) $summary->sum('pieces_total');
        $parties = Party::orderBy('name')->get();
        $distinctItems = Purchase::query()
            ->select('item')
            ->distinct()
            ->whereNotNull('item')
            ->where('item', '!=', '')
            ->orderBy('item')
            ->pluck('item');

        $nextInvoiceNo = $this->invoiceNumbers->reserve('purchase', $request->user()?->id);

        return view('purchases.index', compact('invoices', 'parties', 'distinctItems', 'totalFiltered', 'search', 'status', 'stock', 'partyId', 'dateFrom', 'dateTo', 'nextInvoiceNo'));
    }

    public function create(): View
    {
        $parties = Party::orderBy('name')->get();

        return view('purchases.create', compact('parties'));
    }

    public function show(Purchase $purchase): View
    {
        $pieces = $this->invoicePiecesQuery($purchase)
            ->with(['sale.toParty', 'fromParty', 'treasuryTransaction'])
            ->orderBy('id')
            ->get();

        $invoice = $purchase->invoice ?? $this->syntheticInvoice($purchase, $pieces);
        $invoice->setRelation('purchases', $pieces);

        $salesByCustomer = $pieces
            ->filter(fn ($piece) => $piece->sale !== null)
            ->groupBy(fn ($piece) => $piece->sale->to_party_id)
            ->map(function ($group) {
                $sale = $group->first()->sale;

                return [
                    'customer' => $sale->toParty,
                    'quantity' => $group->count(),
                    'revenue' => round($group->sum(fn ($piece) => (float) $piece->sale->price), 3),
                    'cost' => round($group->sum(fn ($piece) => (float) $piece->price), 3),
                ];
            })
            ->values();

        $firstUnsold = $pieces->first(fn ($piece) => $piece->sale === null);

        return view('purchases.invoice', [
            'invoice' => $invoice,
            'pieces' => $pieces,
            'salesByCustomer' => $salesByCustomer,
            'firstUnsold' => $firstUnsold,
            'inStockCount' => $pieces->count() - $salesByCustomer->sum('quantity'),
        ]);
    }

    public function store(PurchaseRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['status'] = $data['status'] ?? TransactionStatus::DONE;
            $data['date'] = $data['date'] ?? now('Asia/Amman')->toDateString();

            // Find or automatically create supplier (From Party)
            $fromPartyId = $data['from_party_id'] ?? null;
            $fromPartyName = trim((string) ($request->input('from_party_name') ?? ''));
            if (! empty($fromPartyName)) {
                $party = Party::firstOrCreate(['name' => $fromPartyName]);
                $fromPartyId = $party->id;
            }

            if (! $fromPartyId) {
                // Fallback to default or first party if empty
                $fromPartyId = Party::firstOrCreate(['name' => 'مورد عام'])->id;
            }

            $paymentMethod = $this->normalizePaymentMethod(
                $data['payment_method'] ?? $request->input('treasury_payment_method')
            );

            $representative = trim((string) ($request->input('representative') ?? ''));

            $invoice = PurchaseInvoice::create([
                'invoice_no' => $this->invoiceNumbers->assign('purchase', $request->user()?->id),
                'from_party_id' => $fromPartyId,
                'representative' => $representative ?: null,
                'date' => $data['date'],
                'payment_method' => $paymentMethod,
                'cheque_number' => $paymentMethod === 'cheque' ? ($request->input('treasury_cheque_number') ?: null) : null,
                'cheque_due_date' => $paymentMethod === 'cheque' ? ($request->input('treasury_cheque_due_date') ?: $data['date']) : null,
                'subtotal' => $data['price'],
                'discount_total' => 0,
                'tax_total' => 0,
                'grand_total' => $data['price'],
                'notes' => $data['notes'] ?? null,
            ]);

            $purchase = Purchase::create([
                'purchase_invoice_id' => $invoice->id,
                'item' => $data['item'],
                'price' => $data['price'],
                'unit_price' => $data['price'],
                'from_party_id' => $fromPartyId,
                'representative' => $representative ?: null,
                'status' => $data['status'],
                'date' => $data['date'],
                'notes' => $data['notes'] ?? null,
            ]);

            $isCheque = ($paymentMethod === 'cheque');
            $chequeNumber = $isCheque ? ($request->input('treasury_cheque_number') ?: null) : null;
            $chequeDueDate = $isCheque ? ($request->input('treasury_cheque_due_date') ?: $data['date']) : null;
            $treasuryStatus = $isCheque ? 'pending' : 'completed';

            // Find or automatically create customer (To Party) if provided
            $toPartyId = $data['to_party_id'] ?? null;
            $toPartyName = trim((string) ($request->input('to_party_name') ?? ''));
            if (! empty($toPartyName)) {
                $cust = Party::firstOrCreate(['name' => $toPartyName]);
                $toPartyId = $cust->id;
            }

            // If to_party and sell_price are provided, record direct sale immediately
            if (! empty($toPartyId) && isset($data['sell_price']) && $data['sell_price'] !== '') {
                $sale = Sale::create([
                    'purchase_id' => $purchase->id,
                    'to_party_id' => $toPartyId,
                    'price' => $data['sell_price'],
                    'status' => TransactionStatus::DONE,
                    'date' => $data['date'],
                    'notes' => 'بيع مباشر عند تسجيل الشراء',
                ]);

                // Deposit sale amount into treasury (using the selected payment method)
                TreasuryTransaction::create([
                    'type' => 'in',
                    'amount' => $sale->price,
                    'payment_method' => $paymentMethod,
                    'cheque_number' => $chequeNumber,
                    'cheque_due_date' => $chequeDueDate,
                    'status' => $treasuryStatus,
                    'category' => 'sale',
                    'related_id' => $sale->id,
                    'title' => 'تحصيل بيع: '.$purchase->item,
                    'date' => $sale->date,
                    'notes' => 'تسجيل تلقائي عند البيع المباشر ('.$paymentMethod.')',
                ]);
            }

            // Record purchase payment in treasury
            // If cash/cliq/cheque: recorded in Treasury (cash & cliq take money from box, cheque pending/cleared)
            // If credit: recorded as credit (ذمم موردين) without subtracting from liquid cash
            TreasuryTransaction::create([
                'type' => 'out',
                'amount' => $invoice->grand_total,
                'payment_method' => $paymentMethod,
                'cheque_number' => $chequeNumber,
                'cheque_due_date' => $chequeDueDate,
                'status' => $treasuryStatus,
                'category' => 'purchase',
                'related_id' => $purchase->id,
                'title' => 'شراء بضاعة: '.$purchase->item,
                'date' => $purchase->date,
                'notes' => 'تسجيل الشراء بطريقة الدفع: '.$paymentMethod.' | فاتورة '.$invoice->invoice_no,
            ]);
        });

        return redirect()->route('purchases.index')->with('success', __('safi.purchase_created'));
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $request->validate([
            'from_party_name' => 'nullable|string|max:255',
            'from_party_id' => 'nullable',
            'to_party_name' => 'nullable|string|max:255',
            'to_party_id' => 'nullable',
            'payment_method' => 'nullable|in:cash,cliq,cheque,credit',
            'representative' => 'nullable|string|max:255',
            'cheque_number' => 'nullable|string|max:100',
            'cheque_due_date' => 'nullable|date',
            'date' => 'nullable|date',
            'invoice_notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.item' => 'required|string|max:255',
            'items.*.quantity' => 'nullable|numeric|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.sell_price' => 'nullable|numeric|min:0',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.description' => 'nullable|string|max:500',
        ]);

        $entryDate = $request->input('date') ?: now('Asia/Amman')->toDateString();
        $paymentMethod = $this->normalizePaymentMethod($request->input('payment_method'));
        $isCheque = ($paymentMethod === 'cheque');
        $chequeNumber = $isCheque ? ($request->input('cheque_number') ?: null) : null;
        $chequeDueDate = $isCheque ? ($request->input('cheque_due_date') ?: $entryDate) : null;
        $treasuryStatus = $isCheque ? 'pending' : 'completed';

        DB::transaction(function () use ($request, $entryDate, $paymentMethod, $chequeNumber, $chequeDueDate, $treasuryStatus) {
            // Resolve supplier
            $fromPartyId = $request->input('from_party_id');
            $fromPartyName = trim((string) ($request->input('from_party_name') ?? ''));
            if (! empty($fromPartyName)) {
                $party = Party::firstOrCreate(['name' => $fromPartyName]);
                $fromPartyId = $party->id;
            }
            if (! $fromPartyId) {
                $fromPartyId = Party::firstOrCreate(['name' => 'مورد عام'])->id;
            }

            // Resolve customer (if any direct sale)
            $toPartyId = $request->input('to_party_id');
            $toPartyName = trim((string) ($request->input('to_party_name') ?? ''));
            if (! empty($toPartyName)) {
                $cust = Party::firstOrCreate(['name' => $toPartyName]);
                $toPartyId = $cust->id;
            }

            $invoiceNotes = trim((string) ($request->input('invoice_notes') ?? ''));
            $representative = trim((string) ($request->input('representative') ?? ''));
            $items = $request->input('items', []);
            $firstItemName = null;

            $invoice = PurchaseInvoice::create([
                'invoice_no' => $this->invoiceNumbers->assign('purchase', $request->user()?->id),
                'from_party_id' => $fromPartyId,
                'representative' => $representative ?: null,
                'date' => $entryDate,
                'payment_method' => $paymentMethod,
                'cheque_number' => $chequeNumber,
                'cheque_due_date' => $chequeDueDate,
                'subtotal' => 0,
                'discount_total' => 0,
                'tax_total' => 0,
                'grand_total' => 0,
                'notes' => $invoiceNotes ?: null,
            ]);

            $subtotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;
            $grandTotal = 0.0;
            $firstPurchaseId = null;
            $directSaleIds = [];

            foreach ($items as $row) {
                $itemName = trim((string) ($row['item'] ?? ''));
                if (empty($itemName)) {
                    continue;
                }

                $qty = max(1, (int) ($row['quantity'] ?? 1));
                $unitCost = (float) ($row['price'] ?? 0);
                $unitSell = isset($row['sell_price']) && $row['sell_price'] !== '' ? (float) $row['sell_price'] : null;
                $discount = (float) ($row['discount'] ?? 0);
                $taxPercent = (float) ($row['tax_percent'] ?? 0);
                $desc = trim((string) ($row['description'] ?? ''));

                $lineBase = round($qty * $unitCost, 3);
                $lineTax = round(($lineBase * $taxPercent) / 100, 3);
                $lineTotal = max(0, round($lineBase + $lineTax - $discount, 3));
                $piecePrice = round($lineTotal / $qty, 3);
                $lastPiecePrice = round($lineTotal - ($piecePrice * ($qty - 1)), 3);

                $subtotal = round($subtotal + $lineBase, 3);
                $discountTotal = round($discountTotal + $discount, 3);
                $taxTotal = round($taxTotal + $lineTax, 3);
                $grandTotal = round($grandTotal + $lineTotal, 3);

                for ($i = 0; $i < $qty; $i++) {
                    $purchase = Purchase::create([
                        'purchase_invoice_id' => $invoice->id,
                        'item' => $itemName,
                        'price' => $i === $qty - 1 ? $lastPiecePrice : $piecePrice,
                        'unit_price' => $unitCost,
                        'from_party_id' => $fromPartyId,
                        'representative' => $representative ?: null,
                        'status' => TransactionStatus::DONE,
                        'date' => $entryDate,
                        'notes' => $desc ?: null,
                    ]);

                    $firstPurchaseId ??= $purchase->id;
                    $firstItemName ??= $itemName;

                    // Direct sale if customer & sell_price provided (one sale per piece)
                    if (! empty($toPartyId) && $unitSell !== null) {
                        $sale = Sale::create([
                            'purchase_id' => $purchase->id,
                            'to_party_id' => $toPartyId,
                            'price' => $unitSell,
                            'status' => TransactionStatus::DONE,
                            'date' => $entryDate,
                            'notes' => 'بيع مباشر عند تسجيل فاتورة الشراء'.($desc ? " ($desc)" : ''),
                        ]);

                        $directSaleIds[] = $sale->id;
                    }
                }
            }

            if ($firstPurchaseId === null) {
                throw ValidationException::withMessages([
                    'items' => 'الفاتورة يجب أن تحتوي على صنف واحد على الأقل.',
                ]);
            }

            $invoice->update([
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'grand_total' => $grandTotal,
            ]);

            // One treasury payment for the whole invoice
            TreasuryTransaction::create([
                'type' => 'out',
                'amount' => $grandTotal,
                'payment_method' => $paymentMethod,
                'cheque_number' => $chequeNumber,
                'cheque_due_date' => $chequeDueDate,
                'status' => $treasuryStatus,
                'category' => 'purchase',
                'related_id' => $firstPurchaseId,
                'title' => 'شراء بضاعة: '.$firstItemName,
                'date' => $entryDate,
                'notes' => 'فاتورة مشتريات '.$invoice->invoice_no.' - طريقة الدفع: '.$paymentMethod,
            ]);

            if ($directSaleIds !== []) {
                $saleTotal = Sale::whereIn('id', $directSaleIds)->sum('price');

                TreasuryTransaction::create([
                    'type' => 'in',
                    'amount' => $saleTotal,
                    'payment_method' => $paymentMethod,
                    'cheque_number' => $chequeNumber,
                    'cheque_due_date' => $chequeDueDate,
                    'status' => $treasuryStatus,
                    'category' => 'sale',
                    'related_id' => $directSaleIds[0],
                    'title' => 'تحصيل بيع: '.$firstItemName,
                    'date' => $entryDate,
                    'notes' => 'بيع مباشر عند تسجيل فاتورة الشراء ('.$paymentMethod.') | فاتورة '.$invoice->invoice_no,
                ]);
            }
        });

        return redirect()->route('purchases.index')->with('success', __('safi.purchase_created'));
    }

    public function edit(Purchase $purchase): View
    {
        $parties = Party::orderBy('name')->get();

        $treasuryTransaction = TreasuryTransaction::where('category', 'purchase')
            ->whereIn('related_id', $this->invoicePiecesQuery($purchase)->pluck('id'))
            ->first();

        return view('purchases.edit', compact('purchase', 'parties', 'treasuryTransaction'));
    }

    public function update(PurchaseRequest $request, Purchase $purchase): RedirectResponse
    {
        DB::transaction(function () use ($request, $purchase) {
            $purchase->update($request->validated());

            if ($request->filled('price')) {
                $purchase->update(['unit_price' => $purchase->price]);
            }

            // Sync notes and representative to invoice if associated
            if ($purchase->purchase_invoice_id) {
                $invoiceUpdates = [];
                if ($request->has('invoice_notes')) {
                    $invoiceUpdates['notes'] = $request->input('invoice_notes');
                }
                if ($request->has('representative')) {
                    $invoiceUpdates['representative'] = $request->input('representative');
                }
                if (! empty($invoiceUpdates)) {
                    $purchase->invoice?->update($invoiceUpdates);
                }
            }

            $this->recalculateInvoice($purchase);

            $existingTx = TreasuryTransaction::where('category', 'purchase')
                ->whereIn('related_id', $this->invoicePiecesQuery($purchase)->pluck('id'))
                ->first();

            if ($request->boolean('deduct_from_treasury')) {
                $method = $this->normalizePaymentMethod($request->input('treasury_payment_method', 'cash'));
                $isCheque = ($method === 'cheque');

                $data = [
                    'type' => 'out',
                    'amount' => $this->invoiceGrandTotal($purchase),
                    'payment_method' => $method,
                    'cheque_number' => $isCheque ? $request->input('treasury_cheque_number') : null,
                    'cheque_due_date' => $isCheque ? $request->input('treasury_cheque_due_date') : null,
                    'status' => $isCheque ? ($existingTx?->status ?? 'pending') : 'completed',
                    'category' => 'purchase',
                    'related_id' => $existingTx?->related_id ?? $purchase->id,
                    'title' => 'شراء بضاعة: '.$purchase->item,
                    'date' => $purchase->date,
                    'notes' => 'خصم/تسجيل تلقائي في الصندوق عند تسجيل/تعديل الشراء',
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

        return redirect()->route('purchases.index')->with('success', __('safi.purchase_updated'));
    }

    public function destroy(Purchase $purchase): RedirectResponse
    {
        DB::transaction(function () use ($purchase) {
            $invoiceId = $purchase->purchase_invoice_id;
            $payment = TreasuryTransaction::where('category', 'purchase')
                ->where('related_id', $purchase->id)
                ->first();

            // If the item has a related sale, delete the sale as well
            if ($purchase->sale) {
                TreasuryTransaction::where('category', 'sale')
                    ->where('related_id', $purchase->sale->id)
                    ->delete();
                $purchase->sale->delete();
            }

            $purchase->delete();

            if (! $invoiceId) {
                $payment?->delete();

                return;
            }

            $remainingIds = Purchase::where('purchase_invoice_id', $invoiceId)->pluck('id');

            if ($remainingIds->isEmpty()) {
                $payment?->delete();
                PurchaseInvoice::find($invoiceId)?->delete();

                return;
            }

            if ($payment) {
                $payment->update([
                    'related_id' => $remainingIds->contains($payment->related_id) ? $payment->related_id : $remainingIds->first(),
                    'amount' => round((float) Purchase::whereIn('id', $remainingIds)->sum('price'), 3),
                ]);
            }
        });

        return redirect()->route('purchases.index')->with('success', __('safi.purchase_deleted'));
    }

    public function destroyInvoice(Purchase $purchase): RedirectResponse
    {
        DB::transaction(function () use ($purchase) {
            $invoiceId = $purchase->purchase_invoice_id;

            if ($invoiceId) {
                $pieces = Purchase::withTrashed()->where('purchase_invoice_id', $invoiceId)->get();
                $pieceIds = $pieces->pluck('id')->all();

                foreach ($pieces as $piece) {
                    if ($piece->sale) {
                        TreasuryTransaction::where('category', 'sale')
                            ->where('related_id', $piece->sale->id)
                            ->forceDelete();
                        $piece->sale->forceDelete();
                    }
                    $piece->forceDelete();
                }

                TreasuryTransaction::where('category', 'purchase')
                    ->whereIn('related_id', $pieceIds)
                    ->forceDelete();

                PurchaseInvoice::withTrashed()->where('id', $invoiceId)->forceDelete();
            } else {
                if ($purchase->sale) {
                    TreasuryTransaction::where('category', 'sale')
                        ->where('related_id', $purchase->sale->id)
                        ->forceDelete();
                    $purchase->sale->forceDelete();
                }
                TreasuryTransaction::where('category', 'purchase')
                    ->where('related_id', $purchase->id)
                    ->forceDelete();
                $purchase->forceDelete();
            }
        });

        return redirect()->route('purchases.index')->with('success', __('safi.purchase_deleted'));
    }

    public function markAsDone(Purchase $purchase): RedirectResponse
    {
        $this->invoicePiecesQuery($purchase)->update(['status' => TransactionStatus::DONE->value]);

        return redirect()->back()->with('success', __('safi.purchase_marked_done'));
    }

    /**
     * One aggregate row per purchase invoice, built from the (already filtered) purchase rows.
     */
    private function invoiceSummary(Builder $query): Collection
    {
        $groupExpression = 'COALESCE(purchases.purchase_invoice_id, -purchases.id)';

        return $query->getQuery()
            ->selectRaw("{$groupExpression} as group_key")
            ->selectRaw('MIN(purchases.id) as first_id')
            ->selectRaw('MAX(purchases.id) as last_id')
            ->selectRaw('MAX(purchases.date) as latest_date')
            ->selectRaw('MIN(purchases.created_at) as created_at')
            ->selectRaw('MAX(purchases.status) as status')
            ->selectRaw('COUNT(*) as piece_count')
            ->selectRaw('COALESCE(SUM(purchases.price), 0) as pieces_total')
            ->leftJoin('purchase_invoices', 'purchase_invoices.id', '=', 'purchases.purchase_invoice_id')
            ->selectRaw('MAX(purchase_invoices.invoice_no) as invoice_no')
            ->groupByRaw($groupExpression)
            ->orderByDesc('latest_date')
            ->orderByDesc('last_id')
            ->get();
    }

    /**
     * Turn the aggregate rows of the current page into invoice view models.
     *
     * @param  Collection<int, object>  $summary
     * @return array<int, array<string, mixed>>
     */
    private function invoiceRows(Collection $summary): array
    {
        if ($summary->isEmpty()) {
            return [];
        }

        $invoiceIds = $summary->pluck('group_key')->filter(fn ($key) => $key > 0)->values();
        $pieceIds = $summary->pluck('group_key')->filter(fn ($key) => $key < 0)->map(fn ($key) => abs($key))->values();

        $purchases = Purchase::with(['fromParty', 'sale.toParty', 'treasuryTransaction', 'invoice'])
            ->where(function ($query) use ($invoiceIds, $pieceIds) {
                if ($invoiceIds->isNotEmpty()) {
                    $query->whereIn('purchase_invoice_id', $invoiceIds);
                }
                if ($pieceIds->isNotEmpty()) {
                    $query->orWhereIn('id', $pieceIds);
                }
            })
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($purchase) => $purchase->purchase_invoice_id ? 'i'.$purchase->purchase_invoice_id : 'p'.$purchase->id);

        return $summary->map(function ($row) use ($purchases) {
            $key = $row->group_key > 0 ? 'i'.$row->group_key : 'p'.abs($row->group_key);

            return $this->buildInvoiceRow($row, $purchases->get($key, collect()));
        })->all();
    }

    /**
     * @param  Collection<int, Purchase>  $pieces
     * @return array<string, mixed>
     */
    private function buildInvoiceRow(object $summary, Collection $pieces): array
    {
        $first = $pieces->first();
        $invoice = $first?->invoice;
        $soldPieces = $pieces->filter(fn ($piece) => $piece->sale !== null);
        $inStockCount = $pieces->count() - $soldPieces->count();
        $saleTotal = round($soldPieces->sum(fn ($piece) => (float) $piece->sale->price), 3);
        $costOfSold = round($soldPieces->sum(fn ($piece) => (float) $piece->price), 3);

        $customers = $soldPieces
            ->map(fn ($piece) => $piece->sale->toParty)
            ->filter()
            ->unique('id')
            ->values();

        $payment = $pieces
            ->map(fn ($piece) => $piece->treasuryTransaction)
            ->filter()
            ->first();

        return [
            'id' => (int) $summary->first_id,
            'invoice' => $invoice,
            'invoice_no' => $invoice?->invoice_no ?? ('INV-'.str_pad((string) abs($summary->group_key), 5, '0', STR_PAD_LEFT)),
            'lines' => PurchaseInvoice::groupIntoLines($pieces),
            'piece_count' => (int) $summary->piece_count,
            'in_stock_count' => $inStockCount,
            'sold_count' => $soldPieces->count(),
            'total' => round((float) $summary->pieces_total, 3),
            'sale_total' => $saleTotal,
            'profit' => round($saleTotal - $costOfSold, 3),
            'customers' => $customers,
            'fromParty' => $first?->fromParty,
            'status' => $first?->status,
            'date' => $summary->latest_date,
            'time' => $summary->created_at ? Carbon::parse($summary->created_at)->timezone('Asia/Amman')->format('H:i') : null,
            'payment' => $payment,
            'representative' => $invoice?->representative ?? $first?->representative,
            'notes' => $invoice?->notes ?? $first?->notes,
            'first_unsold_id' => $pieces->first(fn ($piece) => $piece->sale === null)?->id,
        ];
    }

    /**
     * Every piece that belongs to the same invoice as the given purchase.
     */
    private function invoicePiecesQuery(Purchase $purchase): Builder
    {
        $query = Purchase::query();

        if ($purchase->purchase_invoice_id) {
            return $query->where('purchase_invoice_id', $purchase->purchase_invoice_id);
        }

        return $query->where('id', $purchase->id);
    }

    private function syntheticInvoice(Purchase $purchase, Collection $pieces): PurchaseInvoice
    {
        $subtotal = round($pieces->sum(fn ($piece) => (float) ($piece->unit_price ?? $piece->price)), 3);
        $grandTotal = round($pieces->sum(fn ($piece) => (float) $piece->price), 3);

        return PurchaseInvoice::make([
            'invoice_no' => 'INV-'.str_pad((string) $purchase->id, 5, '0', STR_PAD_LEFT),
            'from_party_id' => $purchase->from_party_id,
            'date' => $purchase->date,
            'payment_method' => $pieces->first()?->treasuryTransaction?->payment_method ?? 'cash',
            'subtotal' => $subtotal,
            'discount_total' => max(0, round($subtotal - $grandTotal, 3)),
            'tax_total' => 0,
            'grand_total' => $grandTotal,
            'notes' => $purchase->notes,
        ]);
    }

    /**
     * Keep the invoice totals in sync after a single piece was edited or removed.
     */
    private function recalculateInvoice(Purchase $purchase): void
    {
        if (! $purchase->purchase_invoice_id) {
            return;
        }

        $invoice = PurchaseInvoice::find($purchase->purchase_invoice_id);

        if (! $invoice) {
            return;
        }

        $pieces = Purchase::where('purchase_invoice_id', $invoice->id)->get();
        $subtotal = round($pieces->sum(fn ($piece) => (float) ($piece->unit_price ?? $piece->price)), 3);
        $grandTotal = round($pieces->sum(fn ($piece) => (float) $piece->price), 3);
        $taxTotal = (float) $invoice->tax_total;

        $invoice->update([
            'subtotal' => $subtotal,
            'discount_total' => max(0, round($subtotal + $taxTotal - $grandTotal, 3)),
            'grand_total' => $grandTotal,
        ]);
    }

    private function invoiceGrandTotal(Purchase $purchase): float
    {
        if ($purchase->purchase_invoice_id) {
            return round((float) Purchase::where('purchase_invoice_id', $purchase->purchase_invoice_id)->sum('price'), 3);
        }

        return (float) $purchase->price;
    }

    private function normalizePaymentMethod(?string $paymentMethod): string
    {
        return in_array($paymentMethod, ['cash', 'cliq', 'cheque', 'credit'], true) ? $paymentMethod : 'cash';
    }
}
