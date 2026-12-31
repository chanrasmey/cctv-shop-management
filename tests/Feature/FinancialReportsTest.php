<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\Inventory\CostService;
use App\Services\Purchases\PurchaseReturnService;
use App\Services\Purchases\PurchaseService;
use App\Services\Reports\BalanceSheetReportService;
use App\Services\Reports\ProfitLossReportService;
use App\Services\Sales\SaleService;
use App\Services\Sales\SalesReturnService;

function createFinancialTestFixtures(): array
{
    $supplier = Supplier::create([
        'supplier_code' => fake()->unique()->bothify('FIN-SUP-####'),
        'company_name' => fake()->company(),
        'status' => true,
    ]);

    $category = Category::create([
        'name' => 'Cameras',
        'code' => fake()->unique()->bothify('FIN-CAT-####'),
        'status' => true,
    ]);

    $brand = Brand::create([
        'name' => 'Hikvision',
        'code' => fake()->unique()->bothify('FIN-BR-####'),
        'status' => true,
    ]);

    $unit = Unit::create([
        'name' => 'Piece',
        'short_name' => fake()->unique()->bothify('fin-pc-###'),
        'status' => true,
    ]);

    $customer = Customer::create([
        'customer_code' => fake()->unique()->bothify('FIN-CUS-####'),
        'name' => fake()->name(),
        'status' => true,
    ]);

    return compact('supplier', 'category', 'brand', 'unit', 'customer');
}

function createCameraProduct(array $fixtures, array $overrides = []): Product
{
    return Product::create(array_merge([
        'category_id' => $fixtures['category']->id,
        'brand_id' => $fixtures['brand']->id,
        'unit_id' => $fixtures['unit']->id,
        'supplier_id' => $fixtures['supplier']->id,
        'sku' => fake()->unique()->bothify('CAM-####'),
        'product_name' => 'CCTV Camera',
        'buy_price' => 20,
        'average_cost' => 0,
        'sell_price' => 30,
        'minimum_stock' => 1,
        'stock' => 0,
        'status' => true,
    ], $overrides));
}

test('buying one camera for 20 and selling for 30 yields 10 profit and a balanced sheet', function () {
    $this->actingAs(User::factory()->admin()->create());

    $fixtures = createFinancialTestFixtures();
    $camera = createCameraProduct($fixtures);

    app(PurchaseService::class)->create([
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $fixtures['supplier']->id,
        'invoice_no' => 'PO-CAM-001',
        'status' => 'Completed',
        'subtotal' => 20,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'grand_total' => 20,
        'paid_amount' => 0,
        'balance' => 20,
        'product_id' => [$camera->id],
        'qty' => [1],
        'unit_cost' => [20],
        'discount_percent_item' => [0],
        'discount_amount_item' => [0],
        'subtotal_item' => [20],
    ]);

    app(SaleService::class)->store([
        'sale_date' => now()->toDateString(),
        'customer_id' => $fixtures['customer']->id,
        'status' => 'Completed',
        'payment_method' => 'Credit',
        'paid_amount' => 0,
        'items' => [
            [
                'product_id' => $camera->id,
                'qty' => 1,
                'unit_price' => 30,
                'discount_percent' => 0,
            ],
        ],
    ]);

    $pnl = app(ProfitLossReportService::class)->report();
    $balanceSheet = app(BalanceSheetReportService::class)->report();

    expect($pnl['sales_revenue'])->toBe(30.0)
        ->and($pnl['net_sales'])->toBe(30.0)
        ->and($pnl['cost_of_goods_sold'])->toBe(20.0)
        ->and($pnl['gross_profit'])->toBe(10.0)
        ->and($pnl['purchase_amount'])->toBe(20.0)
        ->and($pnl['net_profit'])->toBe(10.0)
        ->and($balanceSheet['cash'])->toBe(0.0)
        ->and($balanceSheet['inventory'])->toBe(0.0)
        ->and($balanceSheet['accounts_receivable'])->toBe(30.0)
        ->and($balanceSheet['total_assets'])->toBe(30.0)
        ->and($balanceSheet['accounts_payable'])->toBe(20.0)
        ->and($balanceSheet['owner_capital'])->toBe(0.0)
        ->and($balanceSheet['retained_earnings'])->toBe(10.0)
        ->and($balanceSheet['liabilities_and_equity'])->toBe(30.0)
        ->and($balanceSheet['balanced'])->toBeTrue();
});

test('creating product with opening stock initializes average cost and keeps reports balanced', function () {
    $this->actingAs(User::factory()->admin()->create());

    $fixtures = createFinancialTestFixtures();

    $response = $this->post(route('products.store'), [
        'category_id' => $fixtures['category']->id,
        'brand_id' => $fixtures['brand']->id,
        'unit_id' => $fixtures['unit']->id,
        'supplier_id' => $fixtures['supplier']->id,
        'sku' => 'CAM-OPEN-100',
        'product_name' => 'Camera Opening Stock',
        'buy_price' => 20,
        'sell_price' => 30,
        'minimum_stock' => 5,
        'stock' => 100,
        'status' => 1,
    ]);

    $response->assertRedirect(route('products.index'));

    $camera = Product::where('sku', 'CAM-OPEN-100')->firstOrFail();

    expect((float) $camera->average_cost)->toBe(20.0)
        ->and(StockMovement::where('product_id', $camera->id)->where('movement_type', 'Opening Stock')->count())->toBe(1);

    app(PurchaseService::class)->create([
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $fixtures['supplier']->id,
        'invoice_no' => 'PO-OPEN-001',
        'status' => 'Completed',
        'subtotal' => 20,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'grand_total' => 20,
        'paid_amount' => 0,
        'balance' => 20,
        'product_id' => [$camera->id],
        'qty' => [1],
        'unit_cost' => [20],
        'discount_percent_item' => [0],
        'discount_amount_item' => [0],
        'subtotal_item' => [20],
    ]);

    app(SaleService::class)->store([
        'sale_date' => now()->toDateString(),
        'customer_id' => $fixtures['customer']->id,
        'status' => 'Completed',
        'payment_method' => 'Credit',
        'paid_amount' => 0,
        'items' => [
            [
                'product_id' => $camera->id,
                'qty' => 1,
                'unit_price' => 30,
                'discount_percent' => 0,
            ],
        ],
    ]);

    $pnl = app(ProfitLossReportService::class)->report();
    $balanceSheet = app(BalanceSheetReportService::class)->report();

    expect($pnl['cost_of_goods_sold'])->toBe(20.0)
        ->and($pnl['gross_profit'])->toBe(10.0)
        ->and($pnl['net_profit'])->toBe(10.0)
        ->and($balanceSheet['inventory'])->toBe(2000.0)
        ->and($balanceSheet['accounts_receivable'])->toBe(30.0)
        ->and($balanceSheet['total_assets'])->toBe(2030.0)
        ->and($balanceSheet['accounts_payable'])->toBe(20.0)
        ->and($balanceSheet['owner_capital'])->toBe(2000.0)
        ->and($balanceSheet['retained_earnings'])->toBe(10.0)
        ->and($balanceSheet['liabilities_and_equity'])->toBe(2030.0)
        ->and($balanceSheet['balanced'])->toBeTrue();
});

test('cost service falls back to buy price when existing stock has zero average cost', function () {
    $fixtures = createFinancialTestFixtures();
    $camera = createCameraProduct($fixtures, [
        'stock' => 100,
        'buy_price' => 20,
        'average_cost' => 0,
    ]);

    app(CostService::class)->updatePurchaseCost($camera, 1, 20);

    expect((float) $camera->fresh()->average_cost)->toBe(20.0);
});

test('cash balance nets cash paid for purchases and ignores change given on sales', function () {
    $this->actingAs(User::factory()->admin()->create());

    $fixtures = createFinancialTestFixtures();
    $camera = createCameraProduct($fixtures);

    app(PurchaseService::class)->create([
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $fixtures['supplier']->id,
        'invoice_no' => 'PO-CASH-001',
        'status' => 'Completed',
        'subtotal' => 20,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'grand_total' => 20,
        'paid_amount' => 20,
        'balance' => 0,
        'product_id' => [$camera->id],
        'qty' => [1],
        'unit_cost' => [20],
        'discount_percent_item' => [0],
        'discount_amount_item' => [0],
        'subtotal_item' => [20],
    ]);

    app(SaleService::class)->store([
        'sale_date' => now()->toDateString(),
        'customer_id' => $fixtures['customer']->id,
        'status' => 'Completed',
        'payment_method' => 'Cash',
        'paid_amount' => 50, // customer hands $50 for a $30 sale ($20 change)
        'items' => [
            [
                'product_id' => $camera->id,
                'qty' => 1,
                'unit_price' => 30,
                'discount_percent' => 0,
            ],
        ],
    ]);

    $balanceSheet = app(BalanceSheetReportService::class)->report();

    expect($balanceSheet['cash'])->toBe(10.0)
        ->and($balanceSheet['accounts_receivable'])->toBe(0.0)
        ->and($balanceSheet['accounts_payable'])->toBe(0.0)
        ->and($balanceSheet['total_assets'])->toBe(10.0)
        ->and($balanceSheet['retained_earnings'])->toBe(10.0)
        ->and($balanceSheet['balanced'])->toBeTrue();
});

test('draft and cancelled transactions are excluded from profit loss and balance sheet', function () {
    $this->actingAs(User::factory()->admin()->create());

    $fixtures = createFinancialTestFixtures();
    $camera = createCameraProduct($fixtures);

    app(PurchaseService::class)->create([
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $fixtures['supplier']->id,
        'invoice_no' => 'PO-DRAFT-001',
        'status' => 'Draft',
        'subtotal' => 20,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'grand_total' => 20,
        'paid_amount' => 0,
        'balance' => 20,
        'product_id' => [$camera->id],
        'qty' => [1],
        'unit_cost' => [20],
        'discount_percent_item' => [0],
        'discount_amount_item' => [0],
        'subtotal_item' => [20],
    ]);

    app(SaleService::class)->store([
        'sale_date' => now()->toDateString(),
        'customer_id' => $fixtures['customer']->id,
        'status' => 'Draft',
        'payment_method' => 'Cash',
        'paid_amount' => 0,
        'items' => [
            [
                'product_id' => $camera->id,
                'qty' => 1,
                'unit_price' => 30,
                'discount_percent' => 0,
            ],
        ],
    ]);

    $pnl = app(ProfitLossReportService::class)->report();
    $balanceSheet = app(BalanceSheetReportService::class)->report();

    expect($pnl['sales_revenue'])->toBe(0.0)
        ->and($pnl['purchase_amount'])->toBe(0.0)
        ->and($pnl['cost_of_goods_sold'])->toBe(0.0)
        ->and($pnl['net_profit'])->toBe(0.0)
        ->and($balanceSheet['total_assets'])->toBe(0.0)
        ->and($balanceSheet['total_liabilities'])->toBe(0.0)
        ->and($balanceSheet['balanced'])->toBeTrue();
});

test('sales returns and purchase returns adjust cogs, receivables, payables, and keep balance sheet balanced', function () {
    $this->actingAs(User::factory()->admin()->create());

    $fixtures = createFinancialTestFixtures();
    $camera = createCameraProduct($fixtures);

    $purchase = app(PurchaseService::class)->create([
        'purchase_date' => now()->toDateString(),
        'supplier_id' => $fixtures['supplier']->id,
        'invoice_no' => 'PO-RET-001',
        'status' => 'Completed',
        'subtotal' => 40,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'grand_total' => 40,
        'paid_amount' => 0,
        'balance' => 40,
        'product_id' => [$camera->id],
        'qty' => [2],
        'unit_cost' => [20],
        'discount_percent_item' => [0],
        'discount_amount_item' => [0],
        'subtotal_item' => [40],
    ]);

    $sale = app(SaleService::class)->store([
        'sale_date' => now()->toDateString(),
        'customer_id' => $fixtures['customer']->id,
        'status' => 'Completed',
        'payment_method' => 'Credit',
        'paid_amount' => 0,
        'items' => [
            [
                'product_id' => $camera->id,
                'qty' => 2,
                'unit_price' => 30,
                'discount_percent' => 0,
            ],
        ],
    ]);

    $saleDetail = $sale->details()->firstOrFail();

    app(SalesReturnService::class)->store([
        'sale_id' => $sale->id,
        'return_date' => now()->toDateString(),
        'status' => 'Completed',
        'sale_detail_id' => [$saleDetail->id],
        'qty' => [1],
        'reason' => ['Customer changed mind'],
    ]);

    $purchaseDetail = $purchase->details()->firstOrFail();

    app(PurchaseReturnService::class)->create($purchase, [
        'return_date' => now()->toDateString(),
        'purchase_detail_id' => [$purchaseDetail->id],
        'qty' => [1],
        'reason' => ['Excess stock'],
    ]);

    $pnl = app(ProfitLossReportService::class)->report();
    $balanceSheet = app(BalanceSheetReportService::class)->report();

    expect($pnl['sales_revenue'])->toBe(60.0)
        ->and($pnl['sales_returns'])->toBe(30.0)
        ->and($pnl['net_sales'])->toBe(30.0)
        ->and($pnl['cost_of_goods_sold'])->toBe(20.0)
        ->and($pnl['gross_profit'])->toBe(10.0)
        ->and($pnl['net_purchases'])->toBe(20.0)
        ->and($balanceSheet['inventory'])->toBe(0.0)
        ->and($balanceSheet['accounts_receivable'])->toBe(30.0)
        ->and($balanceSheet['accounts_payable'])->toBe(20.0)
        ->and($balanceSheet['retained_earnings'])->toBe(10.0)
        ->and($balanceSheet['balanced'])->toBeTrue();
});
