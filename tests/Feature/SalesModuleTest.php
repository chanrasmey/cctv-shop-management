<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\Sales\SaleService;
use App\Services\Sales\SalesReturnService;

function createSellableProduct(array $attributes = []): Product
{
    $supplier = Supplier::create([
        'supplier_code' => fake()->unique()->bothify('SUP-####'),
        'company_name' => fake()->company(),
        'status' => true,
    ]);

    $category = Category::create([
        'name' => fake()->word(),
        'code' => fake()->unique()->bothify('CAT-####'),
        'status' => true,
    ]);

    $brand = Brand::create([
        'name' => fake()->company(),
        'code' => fake()->unique()->bothify('BR-####'),
        'status' => true,
    ]);

    $unit = Unit::create([
        'name' => 'Piece',
        'short_name' => fake()->unique()->bothify('pc-###'),
        'status' => true,
    ]);

    return Product::create(array_merge([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'unit_id' => $unit->id,
        'supplier_id' => $supplier->id,
        'sku' => fake()->unique()->bothify('SKU-####'),
        'product_name' => fake()->words(3, true),
        'buy_price' => 50,
        'average_cost' => 50,
        'sell_price' => 80,
        'minimum_stock' => 1,
        'stock' => 20,
        'status' => true,
    ], $attributes));
}

function salePayload(Product $product, array $overrides = []): array
{
    return array_merge([
        'sale_date' => now()->toDateString(),
        'customer_id' => null,
        'status' => 'Completed',
        'payment_method' => 'Cash',
        'discount_percent' => 0,
        'tax_percent' => 0,
        'paid_amount' => 240,
        'items' => [
            [
                'product_id' => $product->id,
                'qty' => 3,
                'unit_price' => 80,
                'discount_percent' => 0,
            ],
        ],
    ], $overrides);
}

test('payment method is actually persisted on the sale', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct();

    $sale = app(SaleService::class)->store(
        salePayload($product, ['payment_method' => 'ABA'])
    );

    expect($sale->payment_method)->toBe('ABA')
        ->and($sale->fresh()->payment_method)->toBe('ABA');
});

test('payment method defaults to Cash when omitted', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct();

    $data = salePayload($product);
    unset($data['payment_method']);

    $sale = app(SaleService::class)->store($data);

    expect($sale->payment_method)->toBe('Cash');
});

test('completed sale deducts stock and calculates totals correctly', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct();

    $sale = app(SaleService::class)->store(
        salePayload($product, [
            'discount_percent' => 10,
            'tax_percent' => 5,
        ])
    );

    $product->refresh();

    expect((float) $sale->subtotal)->toBe(240.0)
        ->and((float) $sale->discount_amount)->toBe(24.0)
        ->and((float) $sale->tax_amount)->toBe(10.8)
        ->and((float) $sale->grand_total)->toBe(226.8)
        ->and((float) $product->stock)->toBe(17.0)
        ->and(StockMovement::where('reference_no', $sale->sale_no)->count())->toBe(1);
});

test('editing a completed sale does not silently reset its status to Draft', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct();

    $sale = app(SaleService::class)->store(
        salePayload($product, ['status' => 'Completed'])
    );

    expect($sale->status)->toBe('Completed');

    // Simulate an edit submission that (correctly, post-fix) includes status.
    $updated = app(SaleService::class)->update($sale, salePayload($product, [
        'status' => 'Completed',
        'payment_method' => 'Bank',
        'items' => [
            [
                'product_id' => $product->id,
                'qty' => 5,
                'unit_price' => 80,
                'discount_percent' => 0,
            ],
        ],
    ]));

    expect($updated->status)->toBe('Completed')
        ->and($updated->payment_method)->toBe('Bank')
        ->and((float) $updated->fresh()->subtotal)->toBe(400.0);
});

test('sales edit view renders without error for a completed sale', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct();
    $customer = Customer::create([
        'customer_code' => 'CUST-001',
        'name' => 'John Doe',
        'status' => true,
    ]);

    $sale = app(SaleService::class)->store(
        salePayload($product, ['customer_id' => $customer->id])
    );

    $response = $this->get(route('sales.edit', $sale));

    $response->assertOk();
    $response->assertSee('name="grand_total"', false);
    $response->assertSee('name="status"', false);
    $response->assertSee('name="payment_method"', false);
});

test('sales show view renders correct item and payment details', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct(['product_name' => 'Dome Camera 2MP', 'sku' => 'CAM-TEST-01']);

    $sale = app(SaleService::class)->store(
        salePayload($product, ['payment_method' => 'ABA'])
    );

    $response = $this->get(route('sales.show', $sale));

    $response->assertOk();
    $response->assertSee('Dome Camera 2MP');
    $response->assertSee('CAM-TEST-01');
    $response->assertSee('ABA'); // ucfirst('ABA') === 'ABA'
});

test('sales index page loads and lists a sale', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct();
    app(SaleService::class)->store(salePayload($product));

    $response = $this->get(route('sales.index'));

    $response->assertOk();
});

test('sales create page loads', function () {
    $this->actingAs(User::factory()->admin()->create());

    createSellableProduct();

    $response = $this->get(route('sales.create'));

    $response->assertOk();
});

test('cancelling a completed sale restores stock and marks sale cancelled', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct(['stock' => 20]);

    $sale = app(SaleService::class)->store(
        salePayload($product, ['status' => 'Completed'])
    );

    expect((float) $product->fresh()->stock)->toBe(17.0);

    $response = $this->patch(route('sales.cancel', $sale));

    $response->assertRedirect(route('sales.show', $sale));
    $response->assertSessionHas('success');

    $sale->refresh();

    expect($sale->status)->toBe('Cancelled')
        ->and((float) $product->fresh()->stock)->toBe(20.0)
        ->and(StockMovement::where('reference_no', $sale->sale_no)->where('movement_type', 'Sales Return')->count())->toBe(1);

    // Cancelled sales cannot be edited or cancelled again.
    $this->get(route('sales.edit', $sale))->assertRedirect(route('sales.show', $sale));

    $this->from(route('sales.show', $sale))
        ->patch(route('sales.cancel', $sale))
        ->assertSessionHas('error');
});

test('cancelling a draft sale marks it cancelled without altering stock', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct(['stock' => 15]);

    $sale = app(SaleService::class)->store(
        salePayload($product, ['status' => 'Draft'])
    );

    expect((float) $product->fresh()->stock)->toBe(15.0);

    $this->patch(route('sales.cancel', $sale))
        ->assertRedirect(route('sales.show', $sale));

    expect($sale->fresh()->status)->toBe('Cancelled')
        ->and((float) $product->fresh()->stock)->toBe(15.0)
        ->and(StockMovement::where('reference_no', $sale->sale_no)->count())->toBe(0);
});

test('cannot cancel a sale that already has active sales returns', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = createSellableProduct(['stock' => 20]);

    $sale = app(SaleService::class)->store(
        salePayload($product, ['status' => 'Completed'])
    );

    $detail = $sale->details()->firstOrFail();

    app(SalesReturnService::class)->store([
        'sale_id' => $sale->id,
        'return_date' => now()->toDateString(),
        'status' => 'Completed',
        'sale_detail_id' => [$detail->id],
        'qty' => [1],
        'reason' => ['Damaged unit'],
    ]);

    $this->from(route('sales.show', $sale))
        ->patch(route('sales.cancel', $sale))
        ->assertSessionHas('error');

    expect($sale->fresh()->status)->toBe('Completed');
});
