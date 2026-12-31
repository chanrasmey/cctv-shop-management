<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Quotation create request.
     *
     * The frontend submits:
     *
     * items[0][item_type]    ('product' or 'service')
     * items[0][product_id]   (required if item_type = product)
     * items[0][service_id]   (required if item_type = service)
     * items[0][description]  (optional override)
     * items[0][qty]
     * items[0][unit_price]
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [

            'customer_id' => [
                'required',
                'exists:customers,id',
            ],

            'quotation_date' => [
                'required',
                'date',
            ],

            'valid_until' => [
                'nullable',
                'date',
                'after_or_equal:quotation_date',
            ],

            'discount_percent' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'tax_percent' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'status' => [
                'nullable',
                'in:Draft,Sent',
            ],

            'remark' => [
                'nullable',
                'string',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.item_type' => [
                'required',
                'in:product,service',
            ],

            'items.*.product_id' => [
                'required_if:items.*.item_type,product',
                'nullable',
                'exists:products,id',
            ],

            'items.*.service_id' => [
                'required_if:items.*.item_type,service',
                'nullable',
                'exists:services,id',
            ],

            'items.*.description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'items.*.qty' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'items.*.unit_price' => [
                'required',
                'numeric',
                'min:0',
            ],

        ];
    }
}
