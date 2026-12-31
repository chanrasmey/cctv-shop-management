<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'adjustment_date' => ['required', 'date'],
            'product_id' => ['required', 'exists:products,id'],
            'adjustment_type' => ['required', 'in:Increase,Decrease'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:150'],
            'remark' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Please select a product.',
            'qty.gt' => 'Adjustment quantity must be greater than zero.',
            'reason.required' => 'Please provide a reason for this stock adjustment.',
        ];
    }
}
