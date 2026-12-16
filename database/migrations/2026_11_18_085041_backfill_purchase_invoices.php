<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Group the existing purchase rows into invoices.
     *
     * Rows that were inserted by the old "one row per unit" bulk importer share the
     * same supplier/item/price/status and were created within a couple of seconds,
     * so they are collapsed back into a single invoice document.
     */
    public function up(): void
    {
        $purchases = DB::table('purchases')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        $groups = [];
        $currentIndex = -1;

        foreach ($purchases as $purchase) {
            $fingerprint = $this->fingerprint($purchase);
            $startsWithNewInvoice = true;

            if ($currentIndex >= 0) {
                $previousItems = $groups[$currentIndex]['items'];
                $previous = $previousItems[array_key_last($previousItems)];

                $startsWithNewInvoice = $groups[$currentIndex]['fingerprint'] !== $fingerprint
                    || $previous->created_at === null
                    || $purchase->created_at === null
                    || abs(strtotime($purchase->created_at) - strtotime($previous->created_at)) > 2;
            }

            if ($startsWithNewInvoice) {
                $groups[] = ['fingerprint' => $fingerprint, 'items' => []];
                $currentIndex++;
            }

            $groups[$currentIndex]['items'][] = $purchase;
        }

        foreach ($groups as $group) {
            $this->createInvoiceFor($group['items']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }

    /**
     * @param  array<int, object>  $items
     */
    private function createInvoiceFor(array $items): void
    {
        $first = $items[0];
        $pieceIds = array_column($items, 'id');
        $subtotal = round(array_sum(array_column($items, 'price')), 3);

        $treasuryTransactions = DB::table('treasury_transactions')
            ->where('category', 'purchase')
            ->whereNull('deleted_at')
            ->whereIn('related_id', $pieceIds)
            ->orderBy('id')
            ->get();

        $payment = $treasuryTransactions->first();
        $invoiceNo = 'INV-'.str_pad((string) $first->id, 5, '0', STR_PAD_LEFT);

        $invoiceId = DB::table('purchase_invoices')->insertGetId([
            'invoice_no' => $invoiceNo,
            'from_party_id' => $first->from_party_id,
            'date' => $first->date,
            'payment_method' => $payment->payment_method ?? 'cash',
            'cheque_number' => $payment->cheque_number ?? null,
            'cheque_due_date' => $payment->cheque_due_date ?? null,
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'tax_total' => 0,
            'grand_total' => $subtotal,
            'notes' => $this->firstNotes($items),
            'created_at' => $first->created_at,
            'updated_at' => now(),
        ]);

        DB::table('purchases')
            ->whereIn('id', $pieceIds)
            ->update([
                'purchase_invoice_id' => $invoiceId,
                'unit_price' => DB::raw('price'),
            ]);

        if ($treasuryTransactions->isEmpty()) {
            return;
        }

        // Collapse the duplicated payment rows into a single invoice payment.
        DB::table('treasury_transactions')
            ->where('id', $treasuryTransactions->first()->id)
            ->update([
                'related_id' => $first->id,
                'amount' => $subtotal,
                'notes' => 'فاتورة مشتريات '.$invoiceNo.' - طريقة الدفع: '.($payment->payment_method ?? 'cash'),
            ]);

        DB::table('treasury_transactions')
            ->whereIn('id', $treasuryTransactions->skip(1)->pluck('id'))
            ->update(['deleted_at' => now()]);
    }

    private function fingerprint(object $purchase): string
    {
        return implode('|', [
            $purchase->from_party_id,
            $purchase->date,
            $purchase->item,
            $purchase->price,
            $purchase->status,
        ]);
    }

    /**
     * @param  array<int, object>  $items
     */
    private function firstNotes(array $items): ?string
    {
        foreach ($items as $item) {
            if ($item->notes !== null && trim((string) $item->notes) !== '') {
                return $item->notes;
            }
        }

        return null;
    }
};
