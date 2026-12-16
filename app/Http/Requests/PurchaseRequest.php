<?php

namespace App\Http\Requests;

use App\Enums\TransactionStatus;
use App\Models\TreasuryTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'from_party_id' => ['nullable'],
            'from_party_name' => ['nullable', 'string', 'max:255'],
            'representative' => ['nullable', 'string', 'max:255'],
            'to_party_id' => ['nullable'],
            'to_party_name' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', 'in:cash,cliq,cheque,credit'],
            'cheque_number' => ['nullable', 'string', 'max:100'],
            'cheque_due_date' => ['nullable', 'date'],
            'sell_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', new Enum(TransactionStatus::class)],
            'date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'invoice_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->boolean('deduct_from_treasury') && $this->input('treasury_payment_method') === 'cheque') {
                $chequeNumber = trim((string) $this->input('treasury_cheque_number'));
                if (! empty($chequeNumber)) {
                    $purchaseId = $this->route('purchase')?->id;
                    $exists = TreasuryTransaction::where('payment_method', 'cheque')
                        ->where('cheque_number', $chequeNumber)
                        ->where(function ($query) use ($purchaseId) {
                            $query->where('category', '!=', 'purchase')
                                ->orWhere('related_id', '!=', $purchaseId);
                        })
                        ->exists();

                    if ($exists) {
                        $validator->errors()->add(
                            'treasury_cheque_number',
                            __('safi.cheque_number_already_used', ['number' => $chequeNumber])
                        );
                    }
                }
            }
        });
    }
}
