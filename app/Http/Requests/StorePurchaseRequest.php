<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class StorePurchaseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Validation Rules
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | Purchase Header
            |--------------------------------------------------------------------------
            */

            'purchase_date' => [
                'required',
                'date',
            ],

            'supplier_id' => [
                'required',
                'exists:suppliers,id',
            ],

            'invoice_no' => [
                'nullable',
                'string',
                'max:100',
            ],

            'status' => [
                'required',
                'in:Draft,Pending,Completed,Cancelled',
            ],

            'remark' => [
                'nullable',
                'string',
            ],

            /*
            |--------------------------------------------------------------------------
            | Purchase Summary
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

            /*
            |--------------------------------------------------------------------------
            | Purchase Items
            |--------------------------------------------------------------------------
            */

            'item_type' => [
                'nullable',
                'array',
            ],

            'item_type.*' => [
                'nullable',
                'in:existing,new',
            ],

            'product_id' => [
                'nullable',
                'array',
            ],

            'product_id.*' => [
                'nullable',
                'exists:products,id',
            ],

            'new_product_name' => [
                'nullable',
                'array',
            ],

            'new_product_name.*' => [
                'nullable',
                'string',
                'max:255',
            ],

            'new_sku' => [
                'nullable',
                'array',
            ],

            'new_sku.*' => [
                'nullable',
                'string',
                'max:50',
            ],

            'new_category_id' => [
                'nullable',
                'array',
            ],

            'new_category_id.*' => [
                'nullable',
                'exists:categories,id',
            ],

            'new_brand_id' => [
                'nullable',
                'array',
            ],

            'new_brand_id.*' => [
                'nullable',
                'exists:brands,id',
            ],

            'new_unit_id' => [
                'nullable',
                'array',
            ],

            'new_unit_id.*' => [
                'nullable',
                'exists:units,id',
            ],

            'new_sell_price' => [
                'nullable',
                'array',
            ],

            'new_sell_price.*' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'new_minimum_stock' => [
                'nullable',
                'array',
            ],

            'new_minimum_stock.*' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'new_barcode' => [
                'nullable',
                'array',
            ],

            'new_barcode.*' => [
                'nullable',
                'string',
                'max:100',
            ],

            'new_serial_number' => [
                'nullable',
                'array',
            ],

            'new_serial_number.*' => [
                'nullable',
                'string',
                'max:100',
            ],

            'new_description' => [
                'nullable',
                'array',
            ],

            'new_description.*' => [
                'nullable',
                'string',
            ],

            'qty' => [
                'required',
                'array',
                'min:1',
            ],

            'qty.*' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'unit_cost' => [
                'required',
                'array',
            ],

            'unit_cost.*' => [
                'required',
                'numeric',
                'min:0',
            ],

            'discount_percent_item' => [
                'nullable',
                'array',
            ],

            'discount_percent_item.*' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'discount_amount_item' => [
                'nullable',
                'array',
            ],

            'discount_amount_item.*' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'subtotal_item' => [
                'required',
                'array',
            ],

            'subtotal_item.*' => [
                'required',
                'numeric',
                'min:0',
            ],

        ];
    }

    /**
     * Additional business validation.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateArrayLengths($validator);
            $this->validatePurchaseItems($validator);
            $this->validateDuplicateProducts($validator);
        });
    }

    /**
     * Validate all item arrays contain the same number of elements.
     */
    private function validateArrayLengths(Validator $validator): void
    {
        $arrays = [
            'qty',
            'unit_cost',
            'discount_percent_item',
            'discount_amount_item',
            'subtotal_item',
        ];

        $expected = is_array($this->qty) ? count($this->qty) : null;

        foreach ($arrays as $field) {
            if (! is_array($this->$field)) {
                continue;
            }

            $count = count($this->$field);

            if ($expected === null) {
                $expected = $count;

                continue;
            }

            if ($count !== $expected) {
                $validator->errors()->add(
                    $field,
                    'Purchase item data is inconsistent.'
                );
            }
        }
    }

    /**
     * Validate each purchase row according to whether it references
     * an existing product or creates a new product on purchase.
     */
    private function validatePurchaseItems(Validator $validator): void
    {
        $qtys = is_array($this->qty) ? $this->qty : [];
        $itemTypes = is_array($this->item_type) ? $this->item_type : [];
        $productIds = is_array($this->product_id) ? $this->product_id : [];
        $newNames = is_array($this->new_product_name) ? $this->new_product_name : [];
        $newSkus = is_array($this->new_sku) ? $this->new_sku : [];
        $newCategories = is_array($this->new_category_id) ? $this->new_category_id : [];
        $newBrands = is_array($this->new_brand_id) ? $this->new_brand_id : [];
        $newUnits = is_array($this->new_unit_id) ? $this->new_unit_id : [];
        $newSellPrices = is_array($this->new_sell_price) ? $this->new_sell_price : [];

        $seenNewSkus = [];

        foreach (array_keys($qtys) as $index) {
            $type = $itemTypes[$index] ?? 'existing';
            $rowNum = is_int($index) ? $index + 1 : $index;

            if ($type === 'new') {
                if (trim((string) ($newNames[$index] ?? '')) === '') {
                    $validator->errors()->add(
                        "new_product_name.{$index}",
                        "Item #{$rowNum}: Product name is required for a new product."
                    );
                }

                if (empty($newCategories[$index])) {
                    $validator->errors()->add(
                        "new_category_id.{$index}",
                        "Item #{$rowNum}: Category is required for a new product."
                    );
                }

                if (empty($newBrands[$index])) {
                    $validator->errors()->add(
                        "new_brand_id.{$index}",
                        "Item #{$rowNum}: Brand is required for a new product."
                    );
                }

                if (empty($newUnits[$index])) {
                    $validator->errors()->add(
                        "new_unit_id.{$index}",
                        "Item #{$rowNum}: Unit is required for a new product."
                    );
                }

                if (! isset($newSellPrices[$index]) || $newSellPrices[$index] === '') {
                    $validator->errors()->add(
                        "new_sell_price.{$index}",
                        "Item #{$rowNum}: Sell price is required for a new product."
                    );
                }

                $sku = trim((string) ($newSkus[$index] ?? ''));
                if ($sku !== '') {
                    $normalizedSku = mb_strtolower($sku);
                    if (isset($seenNewSkus[$normalizedSku])) {
                        $validator->errors()->add(
                            "new_sku.{$index}",
                            "Item #{$rowNum}: Duplicate SKU '{$sku}' in this purchase."
                        );
                    }
                    $seenNewSkus[$normalizedSku] = true;

                    if (DB::table('products')->where('sku', $sku)->exists()) {
                        $validator->errors()->add(
                            "new_sku.{$index}",
                            "Item #{$rowNum}: SKU '{$sku}' already exists in products."
                        );
                    }
                }
            } elseif (empty($productIds[$index])) {
                $validator->errors()->add(
                    "product_id.{$index}",
                    "Item #{$rowNum}: Please select a product or switch to New Product."
                );
            }
        }
    }

    /**
     * Reject duplicate existing products.
     */
    private function validateDuplicateProducts(Validator $validator): void
    {
        if (! is_array($this->product_id)) {
            return;
        }

        $itemTypes = is_array($this->item_type) ? $this->item_type : [];
        $existingIds = [];

        foreach ($this->product_id as $index => $productId) {
            if (($itemTypes[$index] ?? 'existing') === 'new') {
                continue;
            }
            if ($productId !== null && $productId !== '') {
                $existingIds[] = (string) $productId;
            }
        }

        if (count($existingIds) !== count(array_unique($existingIds))) {
            $validator->errors()->add(
                'product_id',
                'Duplicate products are not allowed in the same purchase.'
            );
        }
    }

    /**
     * Custom Validation Messages
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [

            'supplier_id.required' => 'Please select a supplier.',

            'purchase_date.required' => 'Purchase date is required.',

            'qty.required' => 'Please add at least one product.',

            'qty.min' => 'Please add at least one product.',

            'qty.*.gt' => 'Quantity must be greater than zero.',

            'unit_cost.*.required' => 'Unit cost is required.',

            'subtotal.required' => 'Subtotal cannot be empty.',

            'grand_total.required' => 'Grand total cannot be empty.',

            'discount_percent.max' => 'Discount percentage cannot exceed 100%.',

            'tax_percent.max' => 'Tax percentage cannot exceed 100%.',

            'discount_percent_item.*.max' => 'Item discount percentage cannot exceed 100%.',

        ];
    }
}
