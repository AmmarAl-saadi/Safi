<?php

use App\Models\Purchase;
use App\Models\PurchaseInvoice;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Ensure all purchases belong to a properly sequenced PurchaseInvoice
     * following the institutional standard: INV-YYMMDD-XXXX
     */
    public function up(): void
    {
        // 1. First, harmonize any unlinked purchases by assigning them to proper PurchaseInvoices
        $unlinkedPurchases = Purchase::whereNull('purchase_invoice_id')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($unlinkedPurchases as $purchase) {
            $purchaseDate = $purchase->date ? Carbon::parse($purchase->date) : now('Asia/Amman');

            // Create a proper PurchaseInvoice for this purchase
            $invoice = PurchaseInvoice::create([
                'invoice_no' => 'TEMP-PLACEHOLDER-'.$purchase->id,
                'from_party_id' => $purchase->from_party_id,
                'representative' => $purchase->representative,
                'date' => $purchaseDate->toDateString(),
                'payment_method' => 'cash',
                'subtotal' => $purchase->price,
                'discount_total' => 0,
                'tax_total' => 0,
                'grand_total' => $purchase->price,
                'notes' => $purchase->notes,
                'created_at' => $purchase->created_at ?? now(),
                'updated_at' => $purchase->updated_at ?? now(),
            ]);

            $purchase->update([
                'purchase_invoice_id' => $invoice->id,
            ]);
        }

        // 2. Renumber all PurchaseInvoices strictly and sequentially according to Date & Creation order
        // Using Option 2: INV-YYMMDD-XXXX
        $allInvoices = PurchaseInvoice::orderBy('date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $dailyCounters = [];

        foreach ($allInvoices as $invoice) {
            $date = Carbon::parse($invoice->date);
            $dateKey = $date->format('ymd');

            if (! isset($dailyCounters[$dateKey])) {
                $dailyCounters[$dateKey] = 1;
            } else {
                $dailyCounters[$dateKey]++;
            }

            $seqNumber = $dailyCounters[$dateKey];
            $invoiceNo = sprintf('INV-%s-%04d', $dateKey, $seqNumber);

            $invoice->update([
                'invoice_no' => $invoiceNo,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
