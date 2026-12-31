<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SalesReturn;
use App\Models\SalesReturnDetail;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;

test('sales returns index with real data and search/filters', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'C1', 'name' => 'Alice', 'status' => true]);

    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'pc', 'status' => true]);
    $category = Category::create(['name' => 'Cam', 'code' => 'CAT1', 'status' => true]);
    $brand = Brand::create(['name' => 'B1', 'code' => 'BR1', 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => 'SUP1', 'company_name' => 'Sup', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'SKU1', 'product_name' => 'Cam1', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);

    $sale = Sale::create([
        'sale_no' => 'SAL-1', 'invoice_no' => 'INV-1', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 80, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 80, 'paid_amount' => 80,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);

    $return = SalesReturn::create([
        'return_no' => 'RET-1', 'return_date' => now(), 'sale_id' => $sale->id, 'customer_id' => $customer->id,
        'subtotal' => 40, 'status' => 'Completed', 'created_by' => $user->id,
    ]);

    $saleDetail = SaleDetail::create([
        'sale_id' => $sale->id, 'product_id' => $product->id,
        'qty' => 1, 'unit_price' => 80, 'subtotal' => 80,
    ]);

    SalesReturnDetail::create([
        'sales_return_id' => $return->id, 'sale_detail_id' => $saleDetail->id, 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 40, 'unit_cost' => 50, 'subtotal' => 40,
    ]);

    // Plain index
    $this->actingAs($user)->get(route('sales-returns.index'))->assertOk()->assertSee('RET-1');

    // Keyword search
    $this->actingAs($user)->get(route('sales-returns.index', ['keyword' => 'Alice']))->assertOk()->assertSee('RET-1');

    // Customer filter
    $this->actingAs($user)->get(route('sales-returns.index', ['customer_id' => $customer->id]))->assertOk();

    // Status filter
    $this->actingAs($user)->get(route('sales-returns.index', ['status' => 'Completed']))->assertOk();

    // Date range filter
    $this->actingAs($user)->get(route('sales-returns.index', [
        'date_from' => now()->subDay()->toDateString(),
        'date_to' => now()->addDay()->toDateString(),
    ]))->assertOk();
});

test('sales returns create/show/print pages render', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'C2', 'name' => 'Bob', 'status' => true]);

    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'pc3', 'status' => true]);
    $category = Category::create(['name' => 'Cam3', 'code' => 'CAT3', 'status' => true]);
    $brand = Brand::create(['name' => 'B3', 'code' => 'BR3', 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => 'SUP3', 'company_name' => 'Sup3', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'SKU3', 'product_name' => 'Cam3', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);

    $sale = Sale::create([
        'sale_no' => 'SAL-2', 'invoice_no' => 'INV-2', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 80, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 80, 'paid_amount' => 80,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);
    $saleDetail = SaleDetail::create([
        'sale_id' => $sale->id, 'product_id' => $product->id,
        'qty' => 1, 'unit_price' => 80, 'subtotal' => 80,
    ]);

    $this->actingAs($user)->get(route('sales-returns.create'))->assertOk();

    $return = SalesReturn::create([
        'return_no' => 'RET-2', 'return_date' => now(), 'sale_id' => $sale->id, 'customer_id' => $customer->id,
        'subtotal' => 40, 'status' => 'Completed', 'created_by' => $user->id,
    ]);
    SalesReturnDetail::create([
        'sales_return_id' => $return->id, 'sale_detail_id' => $saleDetail->id, 'product_id' => $product->id,
        'qty' => 1, 'unit_price' => 40, 'unit_cost' => 50, 'subtotal' => 40,
    ]);

    $this->actingAs($user)->get(route('sales-returns.show', $return))->assertOk();
    $this->actingAs($user)->get(route('sales-returns.print', $return))->assertOk();
});
