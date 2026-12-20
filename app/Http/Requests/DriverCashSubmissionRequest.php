<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DriverCashSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A bank deposit of collected cash: no more than the cash the rider still
     * holds, with the bank, its transaction id and a photo of the receipt.
     */
    public function rules(): array
    {
        $claimable = auth()->user()?->driver?->claimableCashAmount() ?? 0;

        return [
            'amount' => "required|numeric|min:1|max:$claimable",
            'bank_name' => 'required|string|max:255',
            'transaction_id' => 'required|string|max:255',
            'receipt' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'note' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.max' => __('The amount cannot be more than the cash you are holding.'),
            'receipt.required' => __('Please attach a photo of the bank receipt.'),
        ];
    }
}
