<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\Purchases\PurchaseService;
use App\Services\Reports\StockValuationReportService;
use Database\Seeders\RolesAndPermissionsSeeder;
use PhpOffice\PhpSpreadsheet\IOFactory;

function seedCompletenessCatalog(): array
{
    $category = Category::create(['name' => 'IP Cameras', 'code' => 'CAT-IP', 'status' => true]);
    $brand = Brand::create(['name' => 'Hikvision', 'code' => 'BR-HIK', 'status' => true]);
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'pc', 'status' => true]);
    $supplier = Supplier::create([
        'supplier_code' => 'SUP-100',
        'company_name' => 'Vision Supply',
        'status' => true,
    ]);

    $product = Product::create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'unit_id' => $unit->id,
        'supplier_id' => $supplier->id,
        'sku' => 'CAM-IP-4MP',
        'barcode' => '880000001234',
        'product_name' => '4MP Turret Camera',
        'buy_price' => 30,
        'sell_price' => 55,
        'average_cost' => 30,
        'minimum_stock' => 2,
        'stock' => 5,
        'status' => true,
    ]);

    return compact('category', 'brand', 'unit', 'supplier', 'product');
}

test('purchase return store and cancel redirect to purchase-returns.show without route errors', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $catalog = seedCompletenessCatalog();

    $purchase = app(PurchaseService::class)->create([
        'supplier_id' => $catalog['supplier']->id,
        'purchase_date' => now()->toDateString(),
        'status' => 'Completed',
        'subtotal' => 60,
        'grand_total' => 60,
        'paid_amount' => 60,
        'balance' => 0,
        'product_id' => [$catalog['product']->id],
        'qty' => [2],
        'unit_cost' => [30],
        'subtotal_item' => [60],
    ]);

    $detail = $purchase->details()->firstOrFail();

    $storeResponse = $this->post(route('purchases.returns.store', $purchase), [
        'return_date' => now()->toDateString(),
        'purchase_id' => $purchase->id,
        'supplier_id' => $catalog['supplier']->id,
        'subtotal' => 30,
        'purchase_detail_id' => [$detail->id],
        'qty' => [1],
        'remark' => 'Defective lens',
    ]);

    $purchaseReturn = PurchaseReturn::firstOrFail();
    $storeResponse->assertRedirect(route('purchase-returns.show', $purchaseReturn));

    $cancelResponse = $this->patch(route('purchase-returns.cancel', $purchaseReturn));
    $cancelResponse->assertRedirect(route('purchase-returns.show', $purchaseReturn));
});

test('inventory report excel export downloads valid xlsx with real category, brand, and unit names', function () {
    $user = User::factory()->admin()->create();
    seedCompletenessCatalog();

    $response = $this->actingAs($user)->get(route('reports.inventory.excel'));

    $response->assertOk();

    $tempFile = tempnam(sys_get_temp_dir(), 'inv_xlsx_');
    file_put_contents($tempFile, $response->streamedContent());

    $spreadsheet = IOFactory::load($tempFile);
    $sheetText = collect($spreadsheet->getActiveSheet()->toArray())->flatten()->implode(' | ');
    @unlink($tempFile);

    expect($sheetText)->toContain('IP Cameras')
        ->toContain('Hikvision')
        ->toContain('Piece')
        ->toContain('4MP Turret Camera');
});

test('inventory and stock valuation reports display real category and brand names', function () {
    $user = User::factory()->admin()->create();
    seedCompletenessCatalog();

    $invHtml = $this->actingAs($user)->get(route('reports.inventory.index'))->assertOk()->getContent();
    expect($invHtml)->toContain('IP Cameras')
        ->toContain('Hikvision')
        ->toContain('Piece');

    $valuationService = app(StockValuationReportService::class);
    expect($valuationService->categorySummary()->pluck('category')->all())->toContain('IP Cameras')
        ->and($valuationService->brandSummary()->pluck('brand')->all())->toContain('Hikvision');
});

test('stock report pdf and excel endpoints generate valid documents and respect search filter', function () {
    $user = User::factory()->admin()->create();
    $catalog = seedCompletenessCatalog();

    Product::create([
        'category_id' => $catalog['category']->id,
        'brand_id' => $catalog['brand']->id,
        'unit_id' => $catalog['unit']->id,
        'supplier_id' => $catalog['supplier']->id,
        'sku' => 'NVR-8CH',
        'product_name' => '8CH NVR Recorder',
        'buy_price' => 100,
        'sell_price' => 150,
        'average_cost' => 100,
        'minimum_stock' => 1,
        'stock' => 2,
        'status' => true,
    ]);

    $pdfResponse = $this->actingAs($user)->get(route('reports.stock.pdf', ['search' => 'Turret']));
    $pdfResponse->assertOk();
    expect(substr($pdfResponse->getContent(), 0, 5))->toBe('%PDF-');

    $excelResponse = $this->actingAs($user)->get(route('reports.stock.excel', ['search' => 'Turret']));
    $excelResponse->assertOk();

    $tempFile = tempnam(sys_get_temp_dir(), 'stk_xlsx_');
    file_put_contents($tempFile, $excelResponse->streamedContent());

    $spreadsheet = IOFactory::load($tempFile);
    $sheetText = collect($spreadsheet->getActiveSheet()->toArray())->flatten()->implode(' | ');
    @unlink($tempFile);

    expect($sheetText)->toContain('4MP Turret Camera')
        ->not->toContain('8CH NVR Recorder');
});

test('first registered user automatically receives Admin role when roles are seeded', function () {
    (new RolesAndPermissionsSeeder)->run();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Create First Admin Account');

    $this->post('/register', [
        'name' => 'Shop Owner',
        'email' => 'owner@cctv.local',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertRedirect(route('dashboard', absolute: false));

    $owner = User::where('email', 'owner@cctv.local')->firstOrFail();
    expect($owner->hasRole('Admin'))->toBeTrue();

    auth()->logout();

    $this->post('/register', [
        'name' => 'Second User',
        'email' => 'staff@cctv.local',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertRedirect(route('dashboard', absolute: false));

    $staff = User::where('email', 'staff@cctv.local')->firstOrFail();
    expect($staff->hasRole('Admin'))->toBeFalse();
});

test('app:install command initializes permissions, company settings, and initial admin idempotently', function () {
    $this->artisan('app:install', [
        '--admin-name' => 'System Admin',
        '--admin-email' => 'admin@cctvshop.local',
        '--admin-password' => 'Secret@1234',
    ])->assertSuccessful();

    $admin = User::where('email', 'admin@cctvshop.local')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->hasRole('Admin'))->toBeTrue()
        ->and($admin->is_active)->toBeTrue()
        ->and(CompanySetting::query()->count())->toBe(1);

    // Running again should succeed cleanly without duplicating company settings.
    $this->artisan('app:install', [
        '--admin-name' => 'System Admin',
        '--admin-email' => 'admin@cctvshop.local',
    ])->assertSuccessful();

    expect(CompanySetting::query()->count())->toBe(1);
});
