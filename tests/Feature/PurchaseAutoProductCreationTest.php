<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\Purchases\PurchaseService;

function seedPurchaseMasterData(): array
{
    $supplier = Supplier::create([
        'supplier_code' => fake()->unique()->bothify('SUP-####'),
        'company_name' => 'Hikvision Distributor',
        'status' => true,
    ]);

    $category = Category::create([
        'name' => 'IP Cameras',
        'code' => fake()->unique()->bothify('CAT-####'),
        'status' => true,
    ]);

    $brand = Brand::create([
        'name' => 'Hikvision',
        'code' => fake()->unique()->bothify('BR-####'),
        'status' => true,
    ]);

    $unit = Unit::create([
        'name' => 'Piece',
        'short_name' => fake()->unique()->bothify('pc-###'),
        'status' => true,
    ]);

    return compact('supplier', 'category', 'brand', 'unit');
}

test('completed purchase automatically creates new product entry and stocks it for sales', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $master = seedPurchaseMasterData();

    $response = $this->post(route('purchases.store'), [
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $master['supplier']->id,
        'invoice_no' => 'SUP-INV-100',
        'status' => 'Completed',
        'subtotal' => 240,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'grand_total' => 240,
        'paid_amount' => 240,
        'balance' => 0,
        'item_type' => ['new'],
        'product_id' => [''],
        'new_product_name' => ['4MP ColorVu Dome Camera'],
        'new_sku' => ['CAM-4MP-CV'],
        'new_category_id' => [$master['category']->id],
        'new_brand_id' => [$master['brand']->id],
        'new_unit_id' => [$master['unit']->id],
        'new_sell_price' => [75],
        'new_minimum_stock' => [2],
        'new_barcode' => ['885000112233'],
        'new_serial_number' => ['SN-CV-001'],
        'qty' => [4],
        'unit_cost' => [60],
        'discount_percent_item' => [0],
        'discount_amount_item' => [0],
        'subtotal_item' => [240],
    ]);

    $purchase = Purchase::firstOrFail();
    $response->assertRedirect(route('purchases.show', $purchase));

    $product = Product::where('sku', 'CAM-4MP-CV')->first();

    expect($product)->not->toBeNull()
        ->and($product->product_name)->toBe('4MP ColorVu Dome Camera')
        ->and((int) $product->supplier_id)->toBe($master['supplier']->id)
        ->and((float) $product->buy_price)->toBe(60.0)
        ->and((float) $product->average_cost)->toBe(60.0)
        ->and((float) $product->sell_price)->toBe(75.0)
        ->and((float) $product->stock)->toBe(4.0)
        ->and(StockMovement::where('product_id', $product->id)->where('movement_type', 'Purchase')->count())->toBe(1);

    // Product is now available on the Sales create screen.
    $salesPage = $this->get(route('sales.create'))->assertOk()->getContent();
    expect($salesPage)->toContain('4MP ColorVu Dome Camera');
});

test('new product created during purchase auto-generates unique SKU when blank', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $master = seedPurchaseMasterData();

    $purchase = app(PurchaseService::class)->create([
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $master['supplier']->id,
        'status' => 'Completed',
        'subtotal' => 100,
        'grand_total' => 100,
        'paid_amount' => 100,
        'balance' => 0,
        'item_type' => ['new'],
        'product_id' => [null],
        'new_product_name' => ['8CH NVR Recorder'],
        'new_sku' => [''],
        'new_category_id' => [$master['category']->id],
        'new_brand_id' => [$master['brand']->id],
        'new_unit_id' => [$master['unit']->id],
        'new_sell_price' => [140],
        'qty' => [2],
        'unit_cost' => [50],
        'subtotal_item' => [100],
    ]);

    $product = $purchase->details()->firstOrFail()->product;

    expect($product)->not->toBeNull()
        ->and($product->sku)->toStartWith('PRD-')
        ->and((float) $product->stock)->toBe(2.0);
});

test('draft purchase creates product with zero stock until purchase is completed', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $master = seedPurchaseMasterData();

    $purchase = app(PurchaseService::class)->create([
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $master['supplier']->id,
        'status' => 'Draft',
        'subtotal' => 90,
        'grand_total' => 90,
        'paid_amount' => 0,
        'balance' => 90,
        'item_type' => ['new'],
        'product_id' => [null],
        'new_product_name' => ['RG59 Coaxial Roll 100m'],
        'new_sku' => ['CBL-RG59-100'],
        'new_category_id' => [$master['category']->id],
        'new_brand_id' => [$master['brand']->id],
        'new_unit_id' => [$master['unit']->id],
        'new_sell_price' => [45],
        'qty' => [3],
        'unit_cost' => [30],
        'subtotal_item' => [90],
    ]);

    $product = Product::where('sku', 'CBL-RG59-100')->firstOrFail();

    expect((float) $product->stock)->toBe(0.0)
        ->and($product->hasStock())->toBeFalse();

    // Not yet available for sale while still Draft.
    $salesPageBefore = $this->get(route('sales.create'))->assertOk()->getContent();
    expect($salesPageBefore)->not->toContain('RG59 Coaxial Roll 100m');

    // Completing the purchase adds stock.
    $this->put(route('purchases.update', $purchase), [
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $master['supplier']->id,
        'status' => 'Completed',
        'subtotal' => 90,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'grand_total' => 90,
        'paid_amount' => 90,
        'balance' => 0,
        'item_type' => ['existing'],
        'product_id' => [$product->id],
        'qty' => [3],
        'unit_cost' => [30],
        'discount_percent_item' => [0],
        'discount_amount_item' => [0],
        'subtotal_item' => [90],
    ])->assertRedirect(route('purchases.show', $purchase));

    expect((float) $product->fresh()->stock)->toBe(3.0);
});

test('purchase request mixes existing and new products and rejects existing SKU collision', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $master = seedPurchaseMasterData();

    $existing = Product::create([
        'category_id' => $master['category']->id,
        'brand_id' => $master['brand']->id,
        'unit_id' => $master['unit']->id,
        'supplier_id' => $master['supplier']->id,
        'sku' => 'EXISTING-SKU',
        'product_name' => 'Existing Power Supply',
        'buy_price' => 10,
        'sell_price' => 20,
        'average_cost' => 10,
        'minimum_stock' => 1,
        'stock' => 2,
        'status' => true,
    ]);

    // Collision check
    $this->from(route('purchases.create'))
        ->post(route('purchases.store'), [
            'purchase_date' => now()->toDateString(),
            'supplier_id' => $master['supplier']->id,
            'status' => 'Completed',
            'subtotal' => 50,
            'grand_total' => 50,
            'item_type' => ['new'],
            'product_id' => [''],
            'new_product_name' => ['Duplicate SKU Product'],
            'new_sku' => ['EXISTING-SKU'],
            'new_category_id' => [$master['category']->id],
            'new_brand_id' => [$master['brand']->id],
            'new_unit_id' => [$master['unit']->id],
            'new_sell_price' => [60],
            'qty' => [1],
            'unit_cost' => [50],
            'subtotal_item' => [50],
        ])
        ->assertSessionHasErrors('new_sku.0');

    // Mixed purchase succeeds
    $this->post(route('purchases.store'), [
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $master['supplier']->id,
        'status' => 'Completed',
        'subtotal' => 70,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'grand_total' => 70,
        'paid_amount' => 70,
        'balance' => 0,
        'item_type' => ['existing', 'new'],
        'product_id' => [$existing->id, ''],
        'new_product_name' => ['', 'BNC Connector Pack'],
        'new_sku' => ['', 'ACC-BNC-10'],
        'new_category_id' => ['', $master['category']->id],
        'new_brand_id' => ['', $master['brand']->id],
        'new_unit_id' => ['', $master['unit']->id],
        'new_sell_price' => [0, 15],
        'qty' => [2, 5],
        'unit_cost' => [10, 10],
        'discount_percent_item' => [0, 0],
        'discount_amount_item' => [0, 0],
        'subtotal_item' => [20, 50],
    ])->assertSessionHasNoErrors();

    expect((float) $existing->fresh()->stock)->toBe(4.0)
        ->and((float) Product::where('sku', 'ACC-BNC-10')->firstOrFail()->stock)->toBe(5.0);
});
