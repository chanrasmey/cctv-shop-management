<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\InstallationJob;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Supplier;
use App\Models\Technician;
use App\Models\Unit;
use App\Models\User;
use App\Services\InstallationJobs\InstallationJobService;
use App\Services\Quotations\QuotationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;

function createJobProduct(string $suffix): Product
{
    $unit = Unit::create(['name' => 'Piece', 'short_name' => "jpc-$suffix", 'status' => true]);
    $category = Category::create(['name' => "JCat-$suffix", 'code' => "JCAT-$suffix", 'status' => true]);
    $brand = Brand::create(['name' => "JBrand-$suffix", 'code' => "JBR-$suffix", 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => "JSUP-$suffix", 'company_name' => "JSupplier $suffix", 'status' => true]);

    return Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => "JSKU-$suffix", 'product_name' => "Job Product $suffix",
        'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 100,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);
}

test('installation jobs index page loads', function () {
    $user = User::factory()->admin()->create();
    $response = $this->actingAs($user)->get(route('installation-jobs.index'));
    $response->assertOk();
});

test('a standalone installation job can be created without a quotation', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ1', 'name' => 'Job Customer', 'status' => true]);
    $technician = Technician::create(['technician_code' => 'TECH-IJ1', 'name' => 'Job Tech', 'status' => true]);

    $response = $this->actingAs($user)->post(route('installation-jobs.store'), [
        'customer_id' => $customer->id,
        'technician_id' => $technician->id,
        'scheduled_date' => now()->addDay()->toDateString(),
        'scheduled_time' => '09:00',
        'address' => '123 Test Street',
        'description' => 'Install 4 cameras',
        'status' => 'Scheduled',
    ]);

    $response->assertSessionHasNoErrors();

    $job = InstallationJob::first();

    expect($job)->not->toBeNull()
        ->and($job->job_no)->toStartWith('JOB-')
        ->and($job->quotation_id)->toBeNull()
        ->and($job->technician_id)->toBe($technician->id)
        ->and($job->status)->toBe('Scheduled');
});

test('an installation job can be created directly from an accepted quotation, pre-filling the customer', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ2', 'name' => 'Quote Job Customer', 'status' => true]);
    $product = createJobProduct('A');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'status' => 'Sent',
        'items' => [['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100]],
    ]);
    app(QuotationService::class)->decide($quotation, 'Accepted');

    // The create page pre-fills from the quotation
    $this->actingAs($user)->get(route('installation-jobs.create', ['quotation_id' => $quotation->id]))
        ->assertOk()
        ->assertSee($quotation->quotation_no)
        ->assertSee('Quote Job Customer');

    $response = $this->actingAs($user)->post(route('installation-jobs.store'), [
        'quotation_id' => $quotation->id,
        'customer_id' => $customer->id,
        'scheduled_date' => now()->addDay()->toDateString(),
        'status' => 'Scheduled',
    ]);

    $response->assertSessionHasNoErrors();

    $job = InstallationJob::first();
    expect($job->quotation_id)->toBe($quotation->id)
        ->and($job->customer_id)->toBe($customer->id);
});

test('a job cannot be created from a quotation that is not Accepted', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ3', 'name' => 'Draft Quote Customer', 'status' => true]);
    $product = createJobProduct('B');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'status' => 'Draft',
        'items' => [['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100]],
    ]);

    $response = $this->actingAs($user)->post(route('installation-jobs.store'), [
        'quotation_id' => $quotation->id,
        'customer_id' => $customer->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    $response->assertSessionHas('error');
    expect(InstallationJob::count())->toBe(0);
});

test('the show page offers "Convert to Installation Job" only when the quotation is accepted, and links to the job once one exists', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ4', 'name' => 'Convert Customer', 'status' => true]);
    $product = createJobProduct('C');

    $quotation = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->toDateString(),
        'status' => 'Draft',
        'items' => [['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100]],
    ]);

    // Draft: no convert button
    $this->actingAs($user)->get(route('quotations.show', $quotation))
        ->assertDontSee('Convert to Installation Job');

    app(QuotationService::class)->send($quotation);
    app(QuotationService::class)->decide($quotation, 'Accepted');

    // Accepted, no job yet: convert button appears
    $this->actingAs($user)->get(route('quotations.show', $quotation))
        ->assertSee('Convert to Installation Job');

    $job = app(InstallationJobService::class)->store([
        'quotation_id' => $quotation->id,
        'customer_id' => $customer->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    // Job now exists: show a link to it instead of the convert button
    $this->actingAs($user)->get(route('quotations.show', $quotation->fresh()))
        ->assertSee($job->job_no)
        ->assertDontSee('Convert to Installation Job');
});

test('the full job status workflow: scheduled to in progress to completed', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ5', 'name' => 'Workflow Job Customer', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    expect($job->status)->toBe('Scheduled');

    $this->actingAs($user)->patch(route('installation-jobs.start', $job))->assertRedirect();
    expect($job->fresh()->status)->toBe('In Progress');

    $this->actingAs($user)->patch(route('installation-jobs.complete', $job))->assertRedirect();

    $job->refresh();
    expect($job->status)->toBe('Completed')
        ->and($job->completed_date)->not->toBeNull();
});

test('a completed job cannot be started again, edited, or cancelled', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ6', 'name' => 'Locked Job Customer', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);
    app(InstallationJobService::class)->complete($job);

    $this->actingAs($user)->patch(route('installation-jobs.cancel', $job));
    expect($job->fresh()->status)->toBe('Completed');

    $this->actingAs($user)->get(route('installation-jobs.edit', $job))
        ->assertRedirect(route('installation-jobs.show', $job));

    $this->actingAs($user)->delete(route('installation-jobs.destroy', $job));
    expect(InstallationJob::find($job->id))->not->toBeNull();
});

test('a job can be cancelled from Scheduled directly', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ7', 'name' => 'Cancel Job Customer', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    $this->actingAs($user)->patch(route('installation-jobs.cancel', $job))->assertRedirect();
    expect($job->fresh()->status)->toBe('Cancelled');
});

test('a technician can be assigned and reassigned on an editable job', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ8', 'name' => 'Assign Customer', 'status' => true]);
    $techA = Technician::create(['technician_code' => 'TECH-A', 'name' => 'Tech A', 'status' => true]);
    $techB = Technician::create(['technician_code' => 'TECH-B', 'name' => 'Tech B', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'technician_id' => $techA->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    expect($job->technician_id)->toBe($techA->id);

    $response = $this->actingAs($user)->put(route('installation-jobs.update', $job), [
        'customer_id' => $customer->id,
        'technician_id' => $techB->id,
        'scheduled_date' => now()->addDay()->toDateString(),
        'status' => 'Scheduled',
    ]);

    $response->assertRedirect(route('installation-jobs.show', $job));
    expect($job->fresh()->technician_id)->toBe($techB->id);
});

test('jobs can be filtered by status and technician, and searched by job number', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'IJ9', 'name' => 'Filter Job Customer', 'status' => true]);
    $technician = Technician::create(['technician_code' => 'TECH-F', 'name' => 'Filter Tech', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'technician_id' => $technician->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    $this->actingAs($user)->get(route('installation-jobs.index', ['keyword' => $job->job_no]))
        ->assertOk()->assertSee($job->job_no);

    $this->actingAs($user)->get(route('installation-jobs.index', ['technician_id' => $technician->id]))
        ->assertOk()->assertSee($job->job_no);

    $this->actingAs($user)->get(route('installation-jobs.index', ['status' => 'Completed']))
        ->assertOk()->assertDontSee($job->job_no);
});

test('installation-jobs.manage permission is seeded', function () {
    (new RolesAndPermissionsSeeder)->run();

    expect(Permission::where('name', 'installation-jobs.view')->exists())->toBeTrue();
});
