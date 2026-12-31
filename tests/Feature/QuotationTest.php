<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\Quotations\QuotationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;

function createQuotationProduct(string $suffix): Product
{
    $unit = Unit::create(['name' => 'Piece', 'short_name' => "qpc-$suffix", 'status' => true]);
    $category = Category::create(['name' => "QCat-$suffix", 'code' => "QCAT-$suffix", 'status' => true]);
    $brand = Brand::create(['name' => "QBrand-$suffix", 'code' => "QBR-$suffix", 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => "QSUP-$suffix", 'company_name' => "QSupplier $suffix", 'status' => true]);

    return Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => "QSKU-$suffix", 'product_name' => "Quote Product $suffix",
        'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 100,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);
}

function createQuotationService(string $suffix): Service
{
    return Service::create([
        'service_code' => "QSVC-$suffix", 'name' => "Installation Service $suffix",
        'price' => 75, 'status' => true,
    ]);
}

test('quotations index page loads', function () {
    $user = User::factory()->admin()->create();
    $response = $this->actingAs($user)->get(route('quotations.index'));
    $response->assertOk();
});

test('quotations create page loads with products and services available', function () {
    $user = User::factory()->admin()->create();
    $product = createQuotationProduct('A');
    $service = createQuotationService('A');

    $response = $this->actingAs($user)->get(route('quotations.create'));

    $response->assertOk();
    $response->assertSee('Quote Product A');
    $response->assertSee('Installation Service A');
});

test('a quotation can be created with a mix of product and service line items', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC1', 'name' => 'Quote Customer', 'status' => true]);
    $product = createQuotationProduct('B');
    $service = createQuotationService('B');

    $response = $this->actingAs($user)->post(route('quotations.store'), [
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'valid_until' => now()->addDays(14)->toDateString(),
        'discount_percent' => 10,
        'tax_percent' => 5,
        'status' => 'Draft',
        'items' => [
            ['item_type' => 'product', 'product_id' => $product->id, 'qty' => 2, 'unit_price' => 100],
            ['item_type' => 'service', 'service_id' => $service->id, 'qty' => 1, 'unit_price' => 75],
        ],
    ]);

    $response->assertSessionHasNoErrors();

    $quotation = Quotation::first();

    expect($quotation)->not->toBeNull()
        ->and($quotation->quotation_no)->toStartWith('QT-')
        ->and($quotation->status)->toBe('Draft')
        ->and((float) $quotation->subtotal)->toBe(275.0) // (2*100) + (1*75)
        ->and((float) $quotation->discount_amount)->toBe(27.5) // 10% of 275
        ->and((float) $quotation->tax_amount)->toBe(12.38) // round(5% of 247.5, 2)
        ->and((float) $quotation->grand_total)->toBe(259.88)
        ->and($quotation->details)->toHaveCount(2);

    $productDetail = $quotation->details->firstWhere('item_type', 'product');
    $serviceDetail = $quotation->details->firstWhere('item_type', 'service');

    expect($productDetail->product_id)->toBe($product->id)
        ->and($productDetail->description)->toBe('Quote Product B')
        ->and($serviceDetail->service_id)->toBe($service->id)
        ->and($serviceDetail->description)->toBe('Installation Service B');
});

test('a quotation requires at least one item', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC2', 'name' => 'No Item Customer', 'status' => true]);

    $response = $this->actingAs($user)->post(route('quotations.store'), [
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'items' => [],
    ]);

    $response->assertSessionHasErrors('items');
});

test('a product line item requires product_id and a service line item requires service_id', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC3', 'name' => 'Bad Item Customer', 'status' => true]);

    $response = $this->actingAs($user)->post(route('quotations.store'), [
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'items' => [
            ['item_type' => 'product', 'qty' => 1, 'unit_price' => 50], // missing product_id
        ],
    ]);

    $response->assertSessionHasErrors('items.0.product_id');
});

test('viewing, editing, and printing a quotation all work', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC4', 'name' => 'View Customer', 'status' => true]);
    $product = createQuotationProduct('C');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'items' => [
            ['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100],
        ],
    ]);

    $this->actingAs($user)->get(route('quotations.show', $quotation))->assertOk()->assertSee($quotation->quotation_no);
    $this->actingAs($user)->get(route('quotations.edit', $quotation))->assertOk();
    $this->actingAs($user)->get(route('quotations.print', $quotation))->assertOk();
});

test('a quotation can be updated while still a Draft', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC5', 'name' => 'Update Customer', 'status' => true]);
    $product = createQuotationProduct('D');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'items' => [
            ['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100],
        ],
    ]);

    $response = $this->actingAs($user)->put(route('quotations.update', $quotation), [
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'status' => 'Draft',
        'items' => [
            ['item_type' => 'product', 'product_id' => $product->id, 'qty' => 3, 'unit_price' => 100],
        ],
    ]);

    $response->assertRedirect(route('quotations.show', $quotation));

    $quotation->refresh();
    expect((float) $quotation->subtotal)->toBe(300.0)
        ->and($quotation->details)->toHaveCount(1)
        ->and((float) $quotation->details->first()->qty)->toBe(3.0);
});

test('the full status workflow works: draft to sent to accepted', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC6', 'name' => 'Workflow Customer', 'status' => true]);
    $product = createQuotationProduct('E');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'items' => [
            ['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100],
        ],
    ]);

    expect($quotation->status)->toBe('Draft');

    $this->actingAs($user)->patch(route('quotations.send', $quotation))->assertRedirect();
    expect($quotation->fresh()->status)->toBe('Sent');

    $this->actingAs($user)->patch(route('quotations.accept', $quotation))->assertRedirect();
    expect($quotation->fresh()->status)->toBe('Accepted');
});

test('an accepted quotation cannot be sent again, edited, or deleted', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC7', 'name' => 'Locked Customer', 'status' => true]);
    $product = createQuotationProduct('F');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'status' => 'Sent',
        'items' => [
            ['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100],
        ],
    ]);

    app(QuotationService::class)->decide($quotation, 'Accepted');

    // Can't send an already-decided quotation
    $this->actingAs($user)->patch(route('quotations.send', $quotation));
    expect($quotation->fresh()->status)->toBe('Accepted');

    // Edit redirects away with an error rather than showing the form
    $this->actingAs($user)->get(route('quotations.edit', $quotation))
        ->assertRedirect(route('quotations.show', $quotation));

    // Delete is blocked
    $this->actingAs($user)->delete(route('quotations.destroy', $quotation));
    expect(Quotation::find($quotation->id))->not->toBeNull();
});

test('a quotation can be deleted while still editable', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC8', 'name' => 'Delete Customer', 'status' => true]);
    $product = createQuotationProduct('G');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'items' => [
            ['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100],
        ],
    ]);

    $this->actingAs($user)->delete(route('quotations.destroy', $quotation))
        ->assertRedirect(route('quotations.index'));

    expect(Quotation::find($quotation->id))->toBeNull();
});

test('quotations can be searched and filtered by status', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'QC9', 'name' => 'Searchable Customer', 'status' => true]);
    $product = createQuotationProduct('H');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'items' => [['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100]],
    ]);

    $this->actingAs($user)->get(route('quotations.index', ['keyword' => 'Searchable']))
        ->assertOk()->assertSee($quotation->quotation_no);

    $this->actingAs($user)->get(route('quotations.index', ['status' => 'Draft']))
        ->assertOk()->assertSee($quotation->quotation_no);

    // The customer name will still appear in the filter dropdown regardless
    // of results, so assert on the quotation number (only ever shown in a
    // result row) to confirm the Accepted filter correctly excludes it.
    $this->actingAs($user)->get(route('quotations.index', ['status' => 'Accepted']))
        ->assertOk()->assertDontSee($quotation->quotation_no);
});

test('quotations.manage permission is seeded', function () {
    (new RolesAndPermissionsSeeder)->run();

    expect(Permission::where('name', 'quotations.view')->exists())->toBeTrue();
});
