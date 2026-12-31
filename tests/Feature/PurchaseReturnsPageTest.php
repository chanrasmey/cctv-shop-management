<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;

test('purchase returns index with real data', function () {
    $user = User::factory()->admin()->create();
    $supplier = Supplier::create(['supplier_code' => 'SUP1', 'company_name' => 'Sup', 'status' => true]);
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'pc', 'status' => true]);
    $category = Category::create(['name' => 'Cam', 'code' => 'CAT1', 'status' => true]);
    $brand = Brand::create(['name' => 'B1', 'code' => 'BR1', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'SKU1', 'product_name' => 'Cam1', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);

    $purchase = Purchase::create([
        'purchase_no' => 'PUR-1', 'purchase_date' => now(), 'supplier_id' => $supplier->id,
        'subtotal' => 500, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 500,
        'paid_amount' => 500, 'balance' => 0, 'status' => 'Completed', 'created_by' => $user->id,
    ]);

    $return = PurchaseReturn::create([
        'return_no' => 'PRET-1', 'return_date' => now(), 'purchase_id' => $purchase->id, 'supplier_id' => $supplier->id,
        'subtotal' => 100, 'status' => 'Completed', 'created_by' => $user->id,
    ]);

    $response = $this->actingAs($user)->get(route('purchase-returns.index'));
    $response->assertOk();
    $response->assertSee('PRET-1');
});

test('purchase returns create/show/print pages render', function () {
    $user = User::factory()->admin()->create();
    $supplier = Supplier::create(['supplier_code' => 'SUP2', 'company_name' => 'Sup2', 'status' => true]);
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'pc2', 'status' => true]);
    $category = Category::create(['name' => 'Cam2', 'code' => 'CAT2', 'status' => true]);
    $brand = Brand::create(['name' => 'B2', 'code' => 'BR2', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'SKU2', 'product_name' => 'Cam2', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);

    $purchase = Purchase::create([
        'purchase_no' => 'PUR-2', 'purchase_date' => now(), 'supplier_id' => $supplier->id,
        'subtotal' => 500, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 500,
        'paid_amount' => 500, 'balance' => 0, 'status' => 'Completed', 'created_by' => $user->id,
    ]);

    PurchaseDetail::create([
        'purchase_id' => $purchase->id, 'product_id' => $product->id, 'qty' => 5, 'unit_cost' => 50, 'subtotal' => 250,
    ]);

    $this->actingAs($user)->get(route('purchases.returns.create', $purchase))->assertOk();

    $return = PurchaseReturn::create([
        'return_no' => 'PRET-2', 'return_date' => now(), 'purchase_id' => $purchase->id, 'supplier_id' => $supplier->id,
        'subtotal' => 100, 'status' => 'Completed', 'created_by' => $user->id,
    ]);

    $this->actingAs($user)->get(route('purchase-returns.show', $return))->assertOk();
    $this->actingAs($user)->get(route('purchase-returns.print', $return))->assertOk();
});
