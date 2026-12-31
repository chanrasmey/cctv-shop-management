<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SalesReturn;
use App\Models\SalesReturnDetail;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\Reports\PurchaseReturnReportService;
use App\Services\Reports\SalesReturnReportService;

function reportTestProduct(string $suffix): Product
{
    $unit = Unit::create(['name' => 'Piece', 'short_name' => "pc-$suffix", 'status' => true]);
    $category = Category::create(['name' => "Cat-$suffix", 'code' => "CAT-$suffix", 'status' => true]);
    $brand = Brand::create(['name' => "Brand-$suffix", 'code' => "BR-$suffix", 'status' => true]);
    $supplier = Supplier::create(['supplier_code' => "SUP-$suffix", 'company_name' => "Supplier $suffix", 'status' => true]);

    return Product::create([
        'category_id' => $category->id, 'brand_id' => $brand->id, 'unit_id' => $unit->id, 'supplier_id' => $supplier->id,
        'sku' => "SKU-$suffix", 'product_name' => "Product $suffix",
        'buy_price' => 50, 'average_cost' => 50, 'sell_price' => 80,
        'minimum_stock' => 1, 'stock' => 20, 'status' => true,
    ]);
}

test('sales return report index/print/pdf/excel all render with real data', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'RCUST1', 'name' => 'Report Customer', 'status' => true]);
    $product = reportTestProduct('SR1');

    $sale = Sale::create([
        'sale_no' => 'SAL-R1', 'invoice_no' => 'INV-R1', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 80, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 80, 'paid_amount' => 80,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);
    $saleDetail = SaleDetail::create(['sale_id' => $sale->id, 'product_id' => $product->id, 'qty' => 1, 'unit_price' => 80, 'subtotal' => 80]);

    $return = SalesReturn::create([
        'return_no' => 'RET-R1', 'return_date' => now(), 'sale_id' => $sale->id, 'customer_id' => $customer->id,
        'subtotal' => 40, 'status' => 'Completed', 'created_by' => $user->id,
    ]);
    SalesReturnDetail::create([
        'sales_return_id' => $return->id, 'sale_detail_id' => $saleDetail->id, 'product_id' => $product->id,
        'qty' => 1, 'unit_price' => 40, 'unit_cost' => 50, 'subtotal' => 40,
    ]);

    $this->actingAs($user)->get(route('reports.sales_returns'))->assertOk()->assertSee('RET-R1');
    $this->actingAs($user)->get(route('reports.sales_returns.print'))->assertOk()->assertSee('RET-R1');
    $this->actingAs($user)->get(route('reports.sales_returns.pdf'))->assertOk();
    $this->actingAs($user)->get(route('reports.sales_returns.excel'))->assertOk();
});

test('sales return report summary computes real, non-zero refund correctly', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'RCUST2', 'name' => 'Summary Customer', 'status' => true]);
    $product = reportTestProduct('SR2');

    $sale = Sale::create([
        'sale_no' => 'SAL-R2', 'invoice_no' => 'INV-R2', 'sale_date' => now(), 'customer_id' => $customer->id,
        'subtotal' => 160, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 160, 'paid_amount' => 160,
        'balance' => 0, 'change_amount' => 0, 'status' => 'Completed', 'payment_method' => 'Cash', 'created_by' => $user->id,
    ]);
    $saleDetail = SaleDetail::create(['sale_id' => $sale->id, 'product_id' => $product->id, 'qty' => 2, 'unit_price' => 80, 'subtotal' => 160]);

    $return = SalesReturn::create([
        'return_no' => 'RET-R2', 'return_date' => now(), 'sale_id' => $sale->id, 'customer_id' => $customer->id,
        'subtotal' => 80, 'status' => 'Completed', 'created_by' => $user->id,
    ]);
    SalesReturnDetail::create([
        'sales_return_id' => $return->id, 'sale_detail_id' => $saleDetail->id, 'product_id' => $product->id,
        'qty' => 2, 'unit_price' => 40, 'unit_cost' => 50, 'subtotal' => 80,
    ]);

    $service = app(SalesReturnReportService::class);
    $summary = $service->summary([]);

    expect($summary['returns'])->toBe(1)
        ->and($summary['refund'])->toBe(80.0)
        ->and($summary['items'])->toBe(2.0);
});

test('purchase return report index/print/pdf/excel all render with real data', function () {
    $user = User::factory()->admin()->create();
    $product = reportTestProduct('PR1');
    $supplier = $product->supplier;

    $purchase = Purchase::create([
        'purchase_no' => 'PUR-R1', 'purchase_date' => now(), 'supplier_id' => $supplier->id,
        'subtotal' => 500, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 500,
        'paid_amount' => 500, 'balance' => 0, 'status' => 'Completed', 'created_by' => $user->id,
    ]);
    PurchaseDetail::create(['purchase_id' => $purchase->id, 'product_id' => $product->id, 'qty' => 5, 'unit_cost' => 50, 'subtotal' => 250]);

    $return = PurchaseReturn::create([
        'return_no' => 'PRET-R1', 'return_date' => now(), 'purchase_id' => $purchase->id, 'supplier_id' => $supplier->id,
        'subtotal' => 100, 'status' => 'Completed', 'created_by' => $user->id,
    ]);

    $this->actingAs($user)->get(route('reports.purchase_returns'))->assertOk()->assertSee('PRET-R1');
    $this->actingAs($user)->get(route('reports.purchase_returns.print'))->assertOk()->assertSee('PRET-R1');
    $this->actingAs($user)->get(route('reports.purchase_returns.pdf'))->assertOk();
    $this->actingAs($user)->get(route('reports.purchase_returns.excel'))->assertOk();
});

test('purchase return report summary computes real, non-zero values correctly', function () {
    $user = User::factory()->admin()->create();
    $product = reportTestProduct('PR2');
    $supplier = $product->supplier;

    $purchase = Purchase::create([
        'purchase_no' => 'PUR-R2', 'purchase_date' => now(), 'supplier_id' => $supplier->id,
        'subtotal' => 500, 'discount_amount' => 0, 'tax_amount' => 0, 'grand_total' => 500,
        'paid_amount' => 500, 'balance' => 0, 'status' => 'Completed', 'created_by' => $user->id,
    ]);
    PurchaseDetail::create(['purchase_id' => $purchase->id, 'product_id' => $product->id, 'qty' => 5, 'unit_cost' => 50, 'subtotal' => 250]);

    PurchaseReturn::create([
        'return_no' => 'PRET-R2', 'return_date' => now(), 'purchase_id' => $purchase->id, 'supplier_id' => $supplier->id,
        'subtotal' => 150, 'status' => 'Completed', 'created_by' => $user->id,
    ]);

    $service = app(PurchaseReturnReportService::class);
    $summary = $service->summary([]);

    expect($summary['returns'])->toBe(1)
        ->and($summary['subtotal'])->toBe(150.0)
        ->and($summary['grand_total'])->toBe(150.0)
        ->and($summary['refund'])->toBe(150.0)
        ->and($summary['discount'])->toBe(0)
        ->and($summary['tax'])->toBe(0);
});
