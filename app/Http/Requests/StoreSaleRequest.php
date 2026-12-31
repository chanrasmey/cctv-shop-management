<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Apply sane defaults before validation runs.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'payment_method' => $this->input('payment_method', 'Cash'),

            // A missing/blank date must never block a save - default to today.
            'sale_date' => $this->filled('sale_date')
                ? $this->input('sale_date')
                : now()->toDateString(),
        ]);
    }

    /**
     * Sales create request.
     *
     * The frontend submits:
     *
     * items[0][product_id]
     * items[0][qty]
     * items[0][unit_price]
     * items[0][discount_percent]
     * items[0][discount_amount]
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Header
            |--------------------------------------------------------------------------
            */

            'sale_date' => [
                'required',
                'date',
            ],

            'customer_id' => [
                'nullable',
                'exists:customers,id',
            ],

            'invoice_no' => [
                'nullable',
                'string',
                'max:100',
            ],

            'status' => [
                'required',
                'in:Draft,Pending,Completed',
            ],

            'payment_method' => [
                'nullable',
                'string',
                'in:Cash,ABA,Bank,Credit',
            ],

            'remark' => [
                'nullable',
                'string',
                'max:1000',
            ],

            /*
            |--------------------------------------------------------------------------
            | Totals
            |--------------------------------------------------------------------------
            */

            'subtotal' => [
                'required',
                'numeric',
                'min:0',
            ],

            'discount_percent' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'tax_percent' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'tax_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'grand_total' => [
                'required',
                'numeric',
                'min:0',
            ],

            'paid_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'balance' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'change_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            /*
            |--------------------------------------------------------------------------
            | Items
            |--------------------------------------------------------------------------
            */

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*' => [
                'required',
                'array',
            ],

            'items.*.product_id' => [
                'required',
                'integer',
                'exists:products,id',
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

            'items.*.discount_percent' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'items.*.discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'items.*.subtotal' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'items.*.remark' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * Additional business validation.
     */
    public function withValidator(
        Validator $validator
    ): void {
        $validator->after(
            function (Validator $validator): void {

                $this->validateDuplicateProducts(
                    $validator
                );

                $this->validateItemData(
                    $validator
                );
            }
        );
    }

    /**
     * Prevent duplicate products in one sale.
     */
    protected function validateDuplicateProducts(
        Validator $validator
    ): void {
        $items = $this->input('items', []);

        if (! is_array($items)) {
            return;
        }

        $productIds = [];

        foreach ($items as $index => $item) {

            if (
                ! is_array($item) ||
                ! array_key_exists('product_id', $item)
            ) {
                continue;
            }

            $productIds[] = (string) $item['product_id'];
        }

        if (
            count($productIds) !==
            count(array_unique($productIds))
        ) {
            $validator->errors()->add(
                'items',
                'The same product cannot be added more than once.'
            );
        }
    }

    /**
     * Validate consistency of each item.
     */
    protected function validateItemData(
        Validator $validator
    ): void {
        $items = $this->input('items', []);

        if (! is_array($items)) {
            return;
        }

        foreach ($items as $index => $item) {

            if (! is_array($item)) {
                continue;
            }

            $qty = (float) (
                $item['qty'] ?? 0
            );

            $unitPrice = (float) (
                $item['unit_price'] ?? 0
            );

            $discountPercent = (float) (
                $item['discount_percent'] ?? 0
            );

            if ($qty <= 0) {
                $validator->errors()->add(
                    "items.$index.qty",
                    'Quantity must be greater than zero.'
                );
            }

            if ($unitPrice < 0) {
                $validator->errors()->add(
                    "items.$index.unit_price",
                    'Unit price cannot be negative.'
                );
            }

            if (
                $discountPercent < 0 ||
                $discountPercent > 100
            ) {
                $validator->errors()->add(
                    "items.$index.discount_percent",
                    'Item discount must be between 0 and 100.'
                );
            }
        }
    }

    /**
     * Custom messages.
     */
    public function messages(): array
    {
        return [
            'sale_date.required' => 'Sale date is required.',

            'customer_id.exists' => 'The selected customer does not exist.',

            'status.required' => 'Sale status is required.',

            'status.in' => 'Invalid sale status.',

            'subtotal.required' => 'Subtotal is required.',

            'grand_total.required' => 'Grand total is required.',

            'items.required' => 'Please add at least one product.',

            'items.min' => 'Please add at least one product.',

            'items.*.product_id.required' => 'Please select a product.',

            'items.*.product_id.exists' => 'The selected product does not exist.',

            'items.*.qty.required' => 'Quantity is required.',

            'items.*.qty.gt' => 'Quantity must be greater than zero.',

            'items.*.unit_price.required' => 'Unit price is required.',

            'items.*.unit_price.min' => 'Unit price cannot be negative.',

            'items.*.discount_percent.max' => 'Item discount cannot exceed 100%.',
        ];
    }

    /**
     * Human-readable field names.
     */
    public function attributes(): array
    {
        return [
            'sale_date' => 'sale date',

            'customer_id' => 'customer',

            'invoice_no' => 'invoice number',

            'subtotal' => 'subtotal',

            'discount_percent' => 'invoice discount',

            'discount_amount' => 'invoice discount amount',

            'tax_percent' => 'tax',

            'tax_amount' => 'tax amount',

            'grand_total' => 'grand total',

            'paid_amount' => 'paid amount',

            'items.*.product_id' => 'product',

            'items.*.qty' => 'quantity',

            'items.*.unit_price' => 'unit price',

            'items.*.discount_percent' => 'item discount',

            'items.*.discount_amount' => 'item discount amount',

            'items.*.subtotal' => 'item subtotal',
        ];
    }
}
