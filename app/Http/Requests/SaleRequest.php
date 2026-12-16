<?php

namespace App\Http\Requests;

use App\Enums\TransactionStatus;
use App\Models\Purchase;
use App\Models\TreasuryTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $saleId = $this->route('sale')?->id;

        return [
            'purchase_id' => [
                'required',
                'exists:purchases,id',
                Rule::unique('sales', 'purchase_id')->ignore($saleId),
            ],
            'price' => ['required', 'numeric', 'min:0'],
            'to_party_id' => ['nullable'],
            'to_party_name' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', 'in:cash,cliq,cheque,credit'],
            'cheque_number' => ['nullable', 'string', 'max:100'],
            'cheque_due_date' => ['nullable', 'date'],
            'status' => ['nullable', new Enum(TransactionStatus::class)],
            'date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->purchase_id && $this->date) {
                    $purchase = Purchase::find($this->purchase_id);
                    if ($purchase && $this->date < $purchase->date->format('Y-m-d')) {
                        $validator->errors()->add(
                            'date',
                            __('safi.sale_date_before_purchase', ['date' => $purchase->date->format('Y-m-d')])
                        );
                    }
                }

                if ($this->boolean('deposit_to_treasury') && $this->input('treasury_payment_method') === 'cheque') {
                    $chequeNumber = trim((string) $this->input('treasury_cheque_number'));
                    if (! empty($chequeNumber)) {
                        $saleId = $this->route('sale')?->id;
                        $exists = TreasuryTransaction::where('payment_method', 'cheque')
                            ->where('cheque_number', $chequeNumber)
                            ->where(function ($query) use ($saleId) {
                                $query->where('category', '!=', 'sale')
                                    ->orWhere('related_id', '!=', $saleId);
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
            },
        ];
    }
}
