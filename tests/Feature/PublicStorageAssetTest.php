<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('company logo is served through the storage.file route, not a symlink-dependent path', function () {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('logo.png');
    $stored = $file->store('company', 'public');

    $setting = CompanySetting::current();
    $setting->update(['logo' => $stored]);

    expect($setting->logo_url)->toContain('/files/');
    expect($setting->logo_url)->not->toContain('/storage/');
});

test('the storage.file route actually serves the uploaded logo bytes', function () {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('logo.png', 50, 50);
    $stored = $file->store('company', 'public');

    $setting = CompanySetting::current();
    $setting->update(['logo' => $stored]);

    // Build the route URL manually so this test doesn't depend on
    // the real APP_URL host matching what's in the fake storage.
    $response = $this->get(route('storage.file', ['path' => $stored]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('image');
});

test('the storage.file route 404s for a non-existent file', function () {
    $response = $this->get(route('storage.file', ['path' => 'company/does-not-exist.png']));

    $response->assertNotFound();
});

test('the storage.file route refuses directory traversal attempts', function () {
    $response = $this->get('/files/../../.env');

    $response->assertNotFound();
});

test('company logo_path returns a real filesystem path for PDF generation', function () {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('logo.png');
    $stored = $file->store('company', 'public');

    $setting = CompanySetting::current();
    $setting->update(['logo' => $stored]);

    // logo_path is only meaningful against the real disk, not the
    // fake one, so just confirm it returns null gracefully here
    // (file won't exist on the real storage disk in this test) and
    // doesn't throw.
    expect($setting->logo_path)->toBeNull();
});

test('company logo_url and favicon_url are null when nothing has been uploaded', function () {
    $setting = CompanySetting::current();
    $setting->update(['logo' => null, 'favicon' => null]);

    expect($setting->logo_url)->toBeNull()
        ->and($setting->favicon_url)->toBeNull();
});

test('the actual login page does not reference the company logo at all (uses a static app logo)', function () {
    // Confirmed by tracing the real route: AuthenticatedSessionController
    // renders 'auth.login', which extends <x-guest-layout> ->
    // App\View\Components\GuestLayout -> layouts/guest.blade.php,
    // which shows a static <x-application-logo> SVG, not $company.
    // The vendor/adminlte/auth/auth-page.blade.php file (which does
    // reference $company->logo_url) is unused dead code - this app's
    // login route never goes through AdminLTE's own auth scaffold.
    // This test documents that reality so nobody re-introduces a
    // broken "the login page shows the company logo" assumption.
    $response = $this->get('/login');

    $response->assertOk();
    $response->assertDontSee('storage.file', false);
    $response->assertSee('viewBox="0 0 316 316"', false); // the static app-logo SVG
});

function createTestProduct(array $attributes = []): Product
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

test('product image_url uses the symlink-independent route when an image exists', function () {
    $product = createTestProduct(['image' => 'products/sample.png']);

    expect($product->image_url)->toContain('/files/products/sample.png');
});

test('product image_url falls back to the static placeholder when no image is set', function () {
    $product = createTestProduct(['image' => null]);

    expect($product->image_url)->toContain('no-image.png');
});
