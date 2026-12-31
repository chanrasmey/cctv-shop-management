<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;

test('sales return create page uses step=1 for the qty input, matching the Sale form convention', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'STEP1', 'name' => 'Step Customer', 'status' => true]);
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'stp', 'status' => true]);
    $category = Category::create(['name' => 'StepCat', 'code' => 'STEPCAT', 'status' => true]);
    $brand = Brand::create(['name' => 'StepBrand', 'code' => 'STEPBR', 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => 'STEPSUP', 'company_name' => 'StepSupplier', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'STEPSKU', 'product_name' => 'HARDDISK WESTERN DIGITAL 1TB', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 75,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);
    $sale = Sale::create([
        'sale_no' => 'SAL-STEP1', 'invoice_no' => 'INV-STEP1', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 375, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 375, 'paid_amount' => 375,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);
    SaleDetail::create(['sale_id' => $sale->id, 'product_id' => $product->id, 'qty' => 5, 'unit_price' => 75, 'subtotal' => 375]);

    $response = $this->actingAs($user)->get(route('sales-returns.create'));

    $response->assertOk();
    $html = $response->getContent();

    // The qty spinner input must step by whole numbers, matching sales/partials/items.blade.php
    expect($html)->toContain('step="1"')
        ->toContain('name="qty[]"');

    // The old buggy 0.01 step for this specific input must be gone.
    // (0.01 may legitimately appear elsewhere for currency fields, so
    // check it's specifically not attached to the qty input template.)
    $qtyInputBlock = substr($html, strpos($html, 'name="qty[]"') - 200, 250);
    expect($qtyInputBlock)->not->toContain('step="0.01"');
});
