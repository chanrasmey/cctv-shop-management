<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Supplier;
use App\Models\Technician;
use App\Models\Unit;
use App\Models\User;
use App\Services\InstallationJobs\InstallationJobService;
use App\Services\Maintenance\MaintenanceScheduleService;
use App\Services\Quotations\QuotationService;
use App\Services\ServiceTickets\ServiceTicketService;

function createReportProduct(string $suffix): Product
{
    $unit = Unit::create(['name' => 'Piece', 'short_name' => "rpc-$suffix", 'status' => true]);
    $category = Category::create(['name' => "RCat-$suffix", 'code' => "RCAT-$suffix", 'status' => true]);
    $brand = Brand::create(['name' => "RBrand-$suffix", 'code' => "RBR-$suffix", 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => "RSUP-$suffix", 'company_name' => "RSupplier $suffix", 'status' => true]);

    return Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => "RSKU-$suffix", 'product_name' => "Report Product $suffix",
        'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 100,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);
}

test('service reports page loads with no data', function () {
    $user = User::factory()->admin()->create();
    $response = $this->actingAs($user)->get(route('service-reports.index'));
    $response->assertOk();
});

test('the report correctly aggregates quotations, jobs, tickets and maintenance within the date range', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'SR1', 'name' => 'Report Customer', 'status' => true]);
    $technician = Technician::create(['technician_code' => 'TECH-SR1', 'name' => 'Report Tech', 'status' => true]);
    $product = createReportProduct('A');

    $today = now()->toDateString();

    // One accepted quotation, one rejected
    $acceptedQuote = app(QuotationService::class)->store([
        'customer_id' => $customer->id, 'quotation_date' => $today, 'status' => 'Sent',
        'items' => [['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100]],
    ]);
    app(QuotationService::class)->decide($acceptedQuote, 'Accepted');

    $rejectedQuote = app(QuotationService::class)->store([
        'customer_id' => $customer->id, 'quotation_date' => $today, 'status' => 'Sent',
        'items' => [['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 50]],
    ]);
    app(QuotationService::class)->decide($rejectedQuote, 'Rejected');

    // One completed job, assigned to our technician
    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id, 'technician_id' => $technician->id, 'scheduled_date' => $today,
    ]);
    app(InstallationJobService::class)->complete($job);

    // One open ticket
    app(ServiceTicketService::class)->store([
        'customer_id' => $customer->id, 'subject' => 'Report test ticket', 'reported_date' => $today,
    ]);

    // One maintenance visit logged today
    $schedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id, 'frequency' => 'Quarterly',
        'start_date' => $today, 'next_due_date' => $today,
    ]);
    app(MaintenanceScheduleService::class)->logVisit($schedule, ['visit_date' => $today]);

    $response = $this->actingAs($user)->get(route('service-reports.index', [
        'date_from' => now()->startOfMonth()->toDateString(),
        'date_to' => now()->endOfMonth()->toDateString(),
    ]));

    $response->assertOk();

    // Conversion rate: 1 accepted / (1 accepted + 1 rejected) = 50%
    $response->assertSee('50%', false);

    // Technician workload and recent lists show the real records
    $response->assertSee('Report Tech')
        ->assertSee($job->job_no)
        ->assertSee('Report test ticket');
});

test('quotations outside the selected date range are excluded', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'SR2', 'name' => 'Out Of Range Customer', 'status' => true]);
    $product = createReportProduct('B');

    $oldQuote = app(QuotationService::class)->store([
        'customer_id' => $customer->id,
        'quotation_date' => now()->subYear()->toDateString(),
        'items' => [['item_type' => 'product', 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 100]],
    ]);

    $response = $this->actingAs($user)->get(route('service-reports.index', [
        'date_from' => now()->startOfMonth()->toDateString(),
        'date_to' => now()->endOfMonth()->toDateString(),
    ]));

    $response->assertOk()->assertDontSee($oldQuote->quotation_no);
});
