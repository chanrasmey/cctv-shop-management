<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\Reports\BalanceSheetReportService;

function createAdjustmentProduct(array $overrides = []): Product
{
    $supplier = Supplier::create([
        'supplier_code' => fake()->unique()->bothify('ADJ-SUP-####'),
        'company_name' => fake()->company(),
        'status' => true,
    ]);

    $category = Category::create([
        'name' => 'Cameras',
        'code' => fake()->unique()->bothify('ADJ-CAT-####'),
        'status' => true,
    ]);

    $brand = Brand::create([
        'name' => 'Hikvision',
        'code' => fake()->unique()->bothify('ADJ-BR-####'),
        'status' => true,
    ]);

    $unit = Unit::create([
        'name' => 'Piece',
        'short_name' => fake()->unique()->bothify('adj-pc-###'),
        'status' => true,
    ]);

    return Product::create(array_merge([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'unit_id' => $unit->id,
        'supplier_id' => $supplier->id,
        'sku' => fake()->unique()->bothify('ADJ-SKU-####'),
        'product_name' => '4MP Bullet Camera',
        'buy_price' => 25,
        'average_cost' => 25,
        'sell_price' => 40,
        'minimum_stock' => 2,
        'stock' => 10,
        'status' => true,
    ], $overrides));
}

test('stock adjustment index and create pages render cleanly', function () {
    $this->actingAs(User::factory()->admin()->create());
    createAdjustmentProduct();

    $this->get(route('stock-adjustments.index'))->assertOk();
    $this->get(route('stock-adjustments.create'))->assertOk();
});

test('increase stock adjustment updates stock, records movement, and keeps balance sheet balanced', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = createAdjustmentProduct(['stock' => 0, 'average_cost' => 0, 'buy_price' => 25]);

    $response = $this->post(route('stock-adjustments.store'), [
        'adjustment_date' => now()->toDateString(),
        'product_id' => $product->id,
        'adjustment_type' => 'Increase',
        'qty' => 4,
        'unit_cost' => 30,
        'reason' => 'Physical Stock Count',
        'remark' => 'Found extra box in warehouse',
    ]);

    $adjustment = StockAdjustment::firstOrFail();
    $response->assertRedirect(route('stock-adjustments.show', $adjustment));

    $product->refresh();

    expect((float) $product->stock)->toBe(4.0)
        ->and((float) $product->average_cost)->toBe(30.0)
        ->and((float) $adjustment->before_stock)->toBe(0.0)
        ->and((float) $adjustment->after_stock)->toBe(4.0)
        ->and(StockMovement::where('reference_no', $adjustment->adjustment_no)->where('movement_type', 'Adjustment')->count())->toBe(1);

    $balanceSheet = app(BalanceSheetReportService::class)->report();
    expect($balanceSheet['inventory'])->toBe(120.0)
        ->and($balanceSheet['owner_capital'])->toBe(120.0)
        ->and($balanceSheet['balanced'])->toBeTrue();

    $this->get(route('stock-adjustments.show', $adjustment))
        ->assertOk()
        ->assertSee($adjustment->adjustment_no)
        ->assertSee('Physical Stock Count');
});

test('decrease stock adjustment reduces stock and keeps balance sheet balanced', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = createAdjustmentProduct(['stock' => 10, 'average_cost' => 25, 'buy_price' => 25]);

    // Seed matching opening movement so balance sheet starts balanced.
    StockMovement::create([
        'product_id' => $product->id,
        'movement_type' => 'Opening Stock',
        'reference_no' => 'OPEN-1',
        'reference_id' => $product->id,
        'qty_in' => 10,
        'qty_out' => 0,
        'balance' => 10,
        'unit_cost' => 25,
        'remark' => 'Opening Stock',
        'created_by' => auth()->id(),
    ]);

    $this->post(route('stock-adjustments.store'), [
        'adjustment_date' => now()->toDateString(),
        'product_id' => $product->id,
        'adjustment_type' => 'Decrease',
        'qty' => 3,
        'reason' => 'Damaged / Defective',
    ])->assertRedirect();

    expect((float) $product->fresh()->stock)->toBe(7.0);

    $balanceSheet = app(BalanceSheetReportService::class)->report();
    expect($balanceSheet['inventory'])->toBe(175.0)
        ->and($balanceSheet['owner_capital'])->toBe(175.0)
        ->and($balanceSheet['balanced'])->toBeTrue();
});

test('decrease stock adjustment rejects quantity exceeding available stock', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = createAdjustmentProduct(['stock' => 2]);

    $this->from(route('stock-adjustments.create'))
        ->post(route('stock-adjustments.store'), [
            'adjustment_date' => now()->toDateString(),
            'product_id' => $product->id,
            'adjustment_type' => 'Decrease',
            'qty' => 5,
            'reason' => 'Lost / Shrinkage',
        ])
        ->assertSessionHas('error');

    expect((float) $product->fresh()->stock)->toBe(2.0)
        ->and(StockAdjustment::count())->toBe(0);
});

test('stock adjustment index filters by search and type', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = createAdjustmentProduct(['stock' => 10]);

    $this->post(route('stock-adjustments.store'), [
        'adjustment_date' => now()->toDateString(),
        'product_id' => $product->id,
        'adjustment_type' => 'Increase',
        'qty' => 2,
        'reason' => 'Found Stock',
    ]);

    $this->post(route('stock-adjustments.store'), [
        'adjustment_date' => now()->toDateString(),
        'product_id' => $product->id,
        'adjustment_type' => 'Decrease',
        'qty' => 1,
        'reason' => 'Damaged Camera',
    ]);

    $this->get(route('stock-adjustments.index', ['adjustment_type' => 'Decrease']))
        ->assertOk()
        ->assertSee('Damaged Camera')
        ->assertDontSee('Found Stock');
});
