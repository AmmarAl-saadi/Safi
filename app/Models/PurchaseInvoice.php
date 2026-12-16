<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseInvoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_no',
        'from_party_id',
        'representative',
        'date',
        'payment_method',
        'cheque_number',
        'cheque_due_date',
        'subtotal',
        'discount_total',
        'tax_total',
        'grand_total',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:3',
        'discount_total' => 'decimal:3',
        'tax_total' => 'decimal:3',
        'grand_total' => 'decimal:3',
        'date' => 'date:Y-m-d',
        'cheque_due_date' => 'date:Y-m-d',
    ];

    public function fromParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'from_party_id')->withTrashed();
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'purchase_invoice_id');
    }

    public function purchasePayment(): ?TreasuryTransaction
    {
        return TreasuryTransaction::where('category', 'purchase')
            ->whereIn('related_id', $this->purchases->pluck('id'))
            ->first();
    }

    /**
     * Group the given pieces into invoice lines: same item and same unit price.
     *
     * @param  iterable<int, Purchase>  $purchases
     * @return array<int, array{item: string, quantity: int, unit_price: float, amount: float}>
     */
    public static function groupIntoLines(iterable $purchases): array
    {
        $lines = [];

        foreach ($purchases as $purchase) {
            $unitPrice = (float) ($purchase->unit_price ?? $purchase->price);
            $cleanNotes = trim((string) ($purchase->notes ?? ''));
            $key = $purchase->item.'|'.number_format($unitPrice, 3, '.', '').'|'.$cleanNotes;

            if (! isset($lines[$key])) {
                $lines[$key] = [
                    'item' => $purchase->item,
                    'quantity' => 0,
                    'unit_price' => $unitPrice,
                    'amount' => 0.0,
                    'notes' => $cleanNotes,
                ];
            }

            $lines[$key]['quantity']++;
            $lines[$key]['amount'] = round($lines[$key]['quantity'] * $unitPrice, 3);
        }

        return array_values($lines);
    }

    /**
     * Invoice lines grouped for display: each line carries its quantity and unit price.
     *
     * Line amounts are calculated from the quantity and the unit price, so the lines
     * always add up to the invoice sub-total (the invoice totals then apply the
     * discount and the tax on top of it).
     *
     * @return array<int, array{item: string, quantity: int, unit_price: float, amount: float}>
     */
    public function lines(): array
    {
        return self::groupIntoLines($this->purchases);
    }

    /**
     * Pieces that have not been sold yet.
     */
    public function unsoldPurchases()
    {
        return $this->purchases()->doesntHave('sale')->orderBy('id');
    }
}
