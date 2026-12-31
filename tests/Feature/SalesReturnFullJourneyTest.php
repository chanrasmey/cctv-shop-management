<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SalesReturn;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;

test('full sales return journey: create sale, submit return via store, appears in list, search finds it, cancel works', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'JCUST', 'name' => 'Journey Customer', 'status' => true]);

    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'jpc', 'status' => true]);
    $category = Category::create(['name' => 'JCat', 'code' => 'JCAT', 'status' => true]);
    $brand = Brand::create(['name' => 'JBrand', 'code' => 'JBR', 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => 'JSUP', 'company_name' => 'JSupplier', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'JSKU', 'product_name' => 'Journey Product', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);

    $sale = Sale::create([
        'sale_no' => 'SAL-J1', 'invoice_no' => 'INV-J1', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 160, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 160, 'paid_amount' => 160,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);
    $saleDetail = SaleDetail::create(['sale_id' => $sale->id, 'product_id' => $product->id, 'qty' => 2, 'unit_price' => 80, 'subtotal' => 160]);

    // Step 1: GET the create page - confirms the sale is selectable
    $this->actingAs($user)->get(route('sales-returns.create'))->assertOk()->assertSee('SAL-J1');

    // Step 2: Actually submit the return via the real store endpoint
    $storeResponse = $this->actingAs($user)->post(route('sales-returns.store'), [
        'return_date' => now()->toDateString(),
        'remark' => 'Customer changed mind',
        'sale_detail_id' => [$saleDetail->id],
        'qty' => [1],
        'sale_id' => $sale->id, 'reason' => ['Defective'],
    ]);

    $storeResponse->assertRedirect();
    $return = SalesReturn::first();
    expect($return)->not->toBeNull()
        ->and((float) $return->subtotal)->toBe(80.0);

    // Step 3: It shows up on the actual transactional list (not the report)
    $indexResponse = $this->actingAs($user)->get(route('sales-returns.index'));
    $indexResponse->assertOk()->assertSee($return->return_no)->assertSee('Journey Customer');

    // Step 4: Search by keyword actually finds it, on the SAME page (not redirected to the report)
    $searchResponse = $this->actingAs($user)->get(route('sales-returns.index', ['keyword' => 'Journey']));
    $searchResponse->assertOk()->assertSee($return->return_no);

    // Step 5: Search by return_no works too
    $this->actingAs($user)->get(route('sales-returns.index', ['keyword' => $return->return_no]))
        ->assertOk()->assertSee($return->return_no);

    // Step 6: The form's actual action attribute points back to itself, not the report
    $indexResponse->assertSee('action="'.route('sales-returns.index').'"', false);

    // Step 7: Cancel works
    $cancelResponse = $this->actingAs($user)->patch(route('sales-returns.cancel', $return));
    $cancelResponse->assertRedirect(route('sales-returns.index'));
    expect($return->fresh()->status)->toBe('Cancelled');
});

test('the create page has a properly closed content section, so hidden sale-item JSON actually renders into the DOM', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'SECC', 'name' => 'Section Cust', 'status' => true]);
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'secu', 'status' => true]);
    $category = Category::create(['name' => 'SecCat', 'code' => 'SECCAT', 'status' => true]);
    $brand = Brand::create(['name' => 'SecBrand', 'code' => 'SECBR', 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => 'SECSUP', 'company_name' => 'SecSupplier', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'SECSKU', 'product_name' => 'Section Test Product', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);
    $sale = Sale::create([
        'sale_no' => 'SAL-SEC1', 'invoice_no' => 'INV-SEC1', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 160, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 160, 'paid_amount' => 160,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);
    SaleDetail::create(['sale_id' => $sale->id, 'product_id' => $product->id, 'qty' => 2, 'unit_price' => 80, 'subtotal' => 160]);

    $response = $this->actingAs($user)->get(route('sales-returns.create'));
    $html = $response->getContent();

    // Exactly one full document (no duplicated layout/sidebar from a broken section).
    expect(substr_count($html, '<!DOCTYPE'))->toBe(1)
        ->and(substr_count($html, 'nav-sidebar'))->toBe(1);

    // The hidden per-sale JSON data actually made it into the DOM -
    // this is what the "Return Items" table reads from client-side.
    expect($html)->toContain('id="sale-data-'.$sale->id.'"')
        ->toContain('Section Test Product');
});

test('a sales return created through the real form data actually increases product stock', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'STKC2', 'name' => 'Stock Cust 2', 'status' => true]);
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'stku2', 'status' => true]);
    $category = Category::create(['name' => 'StkCat2', 'code' => 'STKCAT2', 'status' => true]);
    $brand = Brand::create(['name' => 'StkBrand2', 'code' => 'STKBR2', 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => 'STKSUP2', 'company_name' => 'StkSupplier2', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'STKSKU2', 'product_name' => 'Stock Product 2', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);
    $sale = Sale::create([
        'sale_no' => 'SAL-STK2', 'invoice_no' => 'INV-STK2', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 240, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 240, 'paid_amount' => 240,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);
    $saleDetail = SaleDetail::create(['sale_id' => $sale->id, 'product_id' => $product->id, 'qty' => 3, 'unit_price' => 80, 'subtotal' => 240]);

    expect($product->fresh()->stock)->toEqualWithDelta(20.0, 0.001);

    $this->actingAs($user)->post(route('sales-returns.store'), [
        'sale_id' => $sale->id,
        'return_date' => now()->toDateString(),
        'sale_detail_id' => [$saleDetail->id],
        'qty' => [2],
        'reason' => ['Defective'],
    ])->assertRedirect();

    expect($product->fresh()->stock)->toEqualWithDelta(22.0, 0.001);
});

test('returning multiple different line items with different quantities validates and increases stock for each', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MULTI1', 'name' => 'Multi Cust', 'status' => true]);
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'mltu', 'status' => true]);
    $category = Category::create(['name' => 'MltCat', 'code' => 'MLTCAT', 'status' => true]);
    $brand = Brand::create(['name' => 'MltBrand', 'code' => 'MLTBR', 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => 'MLTSUP', 'company_name' => 'MltSupplier', 'status' => true]);

    $productA = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'MLTSKUA', 'product_name' => 'Multi Product A', 'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);
    $productB = Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => 'MLTSKUB', 'product_name' => 'Multi Product B', 'buy_price' => 30, 'average_cost' => 30, 'sell_price' => 50,
        'minimum_stock' => 1, 'stock' => 15, 'status' => true,
    ]);

    $sale = Sale::create([
        'sale_no' => 'SAL-MULTI1', 'invoice_no' => 'INV-MULTI1', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 610, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 610, 'paid_amount' => 610,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);
    $detailA = SaleDetail::create(['sale_id' => $sale->id, 'product_id' => $productA->id, 'qty' => 5, 'unit_price' => 80, 'subtotal' => 400]);
    $detailB = SaleDetail::create(['sale_id' => $sale->id, 'product_id' => $productB->id, 'qty' => 5, 'unit_price' => 50, 'subtotal' => 250]);

    $response = $this->actingAs($user)->post(route('sales-returns.store'), [
        'sale_id' => $sale->id,
        'return_date' => now()->toDateString(),
        'sale_detail_id' => [$detailA->id, $detailB->id],
        'qty' => [3, 1], // deliberately different values, unrelated to the detail IDs
        'reason' => ['Defective', 'Wrong item'],
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    expect($productA->fresh()->stock)->toEqualWithDelta(23.0, 0.001) // 20 + 3
        ->and($productB->fresh()->stock)->toEqualWithDelta(16.0, 0.001); // 15 + 1
});
