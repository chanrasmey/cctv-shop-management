<?php

namespace App\Services\Finance;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class FinancialSummaryService
{
    /**
     * Total sales revenue.
     *
     * @param  array<string, mixed>  $filters
     */
    public function salesRevenue(array $filters = []): float
    {
        return round(
            (float) $this->salesQuery($filters)
                ->sum('grand_total'),
            2
        );
    }

    /**
     * Sales returns.
     *
     * Sales Return table stores subtotal only.
     *
     * @param  array<string, mixed>  $filters
     */
    public function salesReturns(array $filters = []): float
    {
        return round(
            (float) $this->salesReturnsQuery($filters)
                ->sum('subtotal'),
            2
        );
    }

    /**
     * Net sales.
     *
     * @param  array<string, mixed>  $filters
     */
    public function netSales(array $filters = []): float
    {
        return round(
            $this->salesRevenue($filters)
            - $this->salesReturns($filters),
            2
        );
    }

    /**
     * Purchase amount.
     *
     * @param  array<string, mixed>  $filters
     */
    public function purchaseAmount(array $filters = []): float
    {
        return round(
            (float) $this->purchaseQuery($filters)
                ->sum('grand_total'),
            2
        );
    }

    /**
     * Purchase Returns.
     *
     * Purchase Return table stores subtotal only.
     *
     * @param  array<string, mixed>  $filters
     */
    public function purchaseReturns(array $filters = []): float
    {
        return round(
            (float) $this->purchaseReturnsQuery($filters)
                ->sum('subtotal'),
            2
        );
    }

    /**
     * Net Purchases.
     *
     * @param  array<string, mixed>  $filters
     */
    public function netPurchases(array $filters = []): float
    {
        return round(
            $this->purchaseAmount($filters)
            - $this->purchaseReturns($filters),
            2
        );
    }

    /**
     * Inventory valuation.
     *
     * Sum(Product Stock × Average Cost)
     */
    public function inventoryValue(): float
    {
        return round(
            (float) Product::query()
                ->selectRaw(
                    'COALESCE(SUM(stock * average_cost),0) as total'
                )
                ->value('total'),
            2
        );
    }

    /**
     * Cost Of Goods Sold.
     *
     * @param  array<string, mixed>  $filters
     */
    public function costOfGoodsSold(array $filters = []): float
    {
        $salesCost = $this->salesQuery($filters)
            ->with('details')
            ->get()
            ->sum(function (Sale $sale): float {
                return (float) $sale->details->sum(function ($detail): float {
                    return ((float) $detail->unit_cost) * ((float) $detail->qty);
                });
            });

        $returnedCost = $this->salesReturnsQuery($filters)
            ->with('details')
            ->get()
            ->sum(function (SalesReturn $salesReturn): float {
                return (float) $salesReturn->details->sum(function ($detail): float {
                    return ((float) $detail->unit_cost) * ((float) $detail->qty);
                });
            });

        return round($salesCost - $returnedCost, 2);
    }

    /**
     * Gross Profit.
     *
     * @param  array<string, mixed>  $filters
     */
    public function grossProfit(array $filters = []): float
    {
        return round(
            $this->netSales($filters)
            - $this->costOfGoodsSold($filters),
            2
        );
    }

    /**
     * Net Profit.
     *
     * Future:
     * Operating Expense
     * Salary
     * Rent
     * Utility
     * Tax
     *
     * @param  array<string, mixed>  $filters
     */
    public function netProfit(array $filters = []): float
    {
        return $this->grossProfit($filters);
    }

    /**
     * Net Cash Balance (cash collected from sales minus cash paid for purchases).
     *
     * @param  array<string, mixed>  $filters
     */
    public function cashBalance(array $filters = []): float
    {
        $returnsBySale = $this->returnsBySale($filters);
        $returnsByPurchase = $this->returnsByPurchase($filters);

        $cashIn = $this->salesQuery($filters)
            ->get()
            ->sum(function (Sale $sale) use ($returnsBySale): float {
                $returned = $returnsBySale[$sale->id] ?? 0.0;

                return $this->saleSettlement($sale, $returned)['collected'];
            });

        $cashOut = $this->purchaseQuery($filters)
            ->get()
            ->sum(function (Purchase $purchase) use ($returnsByPurchase): float {
                $returned = $returnsByPurchase[$purchase->id] ?? 0.0;

                return $this->purchaseSettlement($purchase, $returned)['paid'];
            });

        return round($cashIn - $cashOut, 2);
    }

    /**
     * Accounts Receivable.
     *
     * @param  array<string, mixed>  $filters
     */
    public function accountsReceivable(array $filters = []): float
    {
        $returnsBySale = $this->returnsBySale($filters);

        return round(
            $this->salesQuery($filters)
                ->get()
                ->sum(function (Sale $sale) use ($returnsBySale): float {
                    $returned = $returnsBySale[$sale->id] ?? 0.0;

                    return $this->saleSettlement($sale, $returned)['receivable'];
                }),
            2
        );
    }

    /**
     * Accounts Payable.
     *
     * @param  array<string, mixed>  $filters
     */
    public function accountsPayable(array $filters = []): float
    {
        $returnsByPurchase = $this->returnsByPurchase($filters);

        return round(
            $this->purchaseQuery($filters)
                ->get()
                ->sum(function (Purchase $purchase) use ($returnsByPurchase): float {
                    $returned = $returnsByPurchase[$purchase->id] ?? 0.0;

                    return $this->purchaseSettlement($purchase, $returned)['payable'];
                }),
            2
        );
    }

    /**
     * Opening inventory capital contributed outside purchases.
     *
     * @param  array<string, mixed>  $filters
     */
    public function openingCapital(array $filters = []): float
    {
        $query = StockMovement::query()
            ->whereIn('movement_type', ['Opening Stock', 'Adjustment']);

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return round(
            (float) $query->selectRaw('COALESCE(SUM((qty_in - qty_out) * unit_cost), 0) as total')
                ->value('total'),
            2
        );
    }

    // ===== PART 2 =====
    /**
     * Dashboard Summary.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, float>
     */
    public function dashboard(array $filters = []): array
    {
        $salesRevenue = $this->salesRevenue($filters);
        $salesReturns = $this->salesReturns($filters);
        $netSales = $salesRevenue - $salesReturns;

        $purchaseAmount = $this->purchaseAmount($filters);
        $purchaseReturns = $this->purchaseReturns($filters);
        $netPurchases = $purchaseAmount - $purchaseReturns;

        $cogs = $this->costOfGoodsSold($filters);

        $grossProfit = $netSales - $cogs;

        return [

            'sales_revenue' => round($salesRevenue, 2),

            'sales_returns' => round($salesReturns, 2),

            'net_sales' => round($netSales, 2),

            'purchase_amount' => round($purchaseAmount, 2),

            'purchase_returns' => round($purchaseReturns, 2),

            'net_purchases' => round($netPurchases, 2),

            'inventory_value' => $this->inventoryValue(),

            'cost_of_goods_sold' => round($cogs, 2),

            'gross_profit' => round($grossProfit, 2),

            'net_profit' => round($this->netProfit($filters), 2),

            'cash_balance' => $this->cashBalance($filters),

            'accounts_receivable' => $this->accountsReceivable($filters),

            'accounts_payable' => $this->accountsPayable($filters),

        ];
    }

    /**
     * Backward-compatible dashboard summary.
     *
     * This alias preserves compatibility with services that still
     * call dashboardSummary() while the primary implementation
     * remains dashboard().
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, float>
     */
    public function dashboardSummary(array $filters = []): array
    {
        return $this->dashboard($filters);
    }

    /**
     * Dashboard cards.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, float>
     */
    public function summary(array $filters = []): array
    {
        return [
            'sales' => $this->salesRevenue($filters),
            'purchases' => $this->purchaseAmount($filters),
            'profit' => $this->grossProfit($filters),
            'inventory' => $this->inventoryValue(),
            'receivable' => $this->accountsReceivable($filters),
            'payable' => $this->accountsPayable($filters),
        ];
    }

    /**
     * Apply status filter, defaulting to Completed transactions.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function applyStatusFilter(Builder $query, array $filters = []): void
    {
        $status = ! empty($filters['status']) ? $filters['status'] : 'Completed';

        $query->where('status', $status);
    }

    /**
     * Completed sales return totals keyed by sale_id.
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, float>
     */
    protected function returnsBySale(array $filters = []): array
    {
        return $this->salesReturnsQuery($filters)
            ->selectRaw('sale_id, COALESCE(SUM(subtotal), 0) as total')
            ->groupBy('sale_id')
            ->pluck('total', 'sale_id')
            ->map(fn ($total): float => (float) $total)
            ->all();
    }

    /**
     * Completed purchase return totals keyed by purchase_id.
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, float>
     */
    protected function returnsByPurchase(array $filters = []): array
    {
        return $this->purchaseReturnsQuery($filters)
            ->selectRaw('purchase_id, COALESCE(SUM(subtotal), 0) as total')
            ->groupBy('purchase_id')
            ->pluck('total', 'purchase_id')
            ->map(fn ($total): float => (float) $total)
            ->all();
    }

    /**
     * Compute net cash collected and accounts receivable for a sale.
     *
     * @return array{collected: float, receivable: float}
     */
    protected function saleSettlement(Sale $sale, float $returned): array
    {
        $grandTotal = (float) $sale->grand_total;
        $collected = max(0.0, min($grandTotal, (float) $sale->paid_amount - (float) $sale->change_amount));
        $netTotal = max(0.0, $grandTotal - $returned);

        return [
            'collected' => min($collected, $netTotal),
            'receivable' => max(0.0, $netTotal - $collected),
        ];
    }

    /**
     * Compute net cash paid and accounts payable for a purchase.
     *
     * @return array{paid: float, payable: float}
     */
    protected function purchaseSettlement(Purchase $purchase, float $returned): array
    {
        $grandTotal = (float) $purchase->grand_total;
        $paid = max(0.0, min($grandTotal, (float) $purchase->paid_amount));
        $netTotal = max(0.0, $grandTotal - $returned);

        return [
            'paid' => min($paid, $netTotal),
            'payable' => max(0.0, $netTotal - $paid),
        ];
    }

    /**
     * Sales query.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Sale>
     */
    protected function salesQuery(array $filters = []): Builder
    {
        $query = Sale::query();

        if (! empty($filters['date_from'])) {
            $query->whereDate('sale_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('sale_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        $this->applyStatusFilter($query, $filters);

        return $query;
    }

    /**
     * Purchase query.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Purchase>
     */
    protected function purchaseQuery(array $filters = []): Builder
    {
        $query = Purchase::query();

        if (! empty($filters['date_from'])) {
            $query->whereDate('purchase_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('purchase_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        $this->applyStatusFilter($query, $filters);

        return $query;
    }

    /**
     * Purchase Return query.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<PurchaseReturn>
     */
    protected function purchaseReturnsQuery(array $filters = []): Builder
    {
        $query = PurchaseReturn::query();

        if (! empty($filters['date_from'])) {
            $query->whereDate('return_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('return_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        $this->applyStatusFilter($query, $filters);

        return $query;
    }

    // ===== PART 3 =====
    /**
     * Sales Return query.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<SalesReturn>
     */
    protected function salesReturnsQuery(array $filters = []): Builder
    {
        $query = SalesReturn::query();

        if (! empty($filters['date_from'])) {
            $query->whereDate('return_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('return_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        $this->applyStatusFilter($query, $filters);

        return $query;
    }

    /**
     * Products with stock.
     *
     * @return Collection<int, Product>
     */
    public function productsInStock(): Collection
    {
        return Product::query()
            ->where('stock', '>', 0)
            ->orderBy('product_name')
            ->get();
    }

    /**
     * Low stock products.
     *
     * @return Collection<int, Product>
     */
    public function lowStockProducts(): Collection
    {
        return Product::query()
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->orderBy('stock')
            ->get();
    }

    /**
     * Total stock quantity.
     */
    public function totalStock(): float
    {
        return round(
            (float) Product::query()->sum('stock'),
            2
        );
    }

    /**
     * Total SKU.
     */
    public function totalProducts(): int
    {
        return Product::query()->count();
    }

    /**
     * Average inventory cost.
     */
    public function averageInventoryCost(): float
    {
        $products = Product::query()
            ->where('stock', '>', 0)
            ->get();

        if ($products->isEmpty()) {
            return 0;
        }

        return round(
            (float) $products->avg('average_cost'),
            2
        );
    }

    /**
     * Inventory statistics.
     *
     * @return array<string, float|int>
     */
    public function inventoryStatistics(): array
    {
        return [
            'total_products' => $this->totalProducts(),
            'total_stock' => $this->totalStock(),
            'inventory_value' => $this->inventoryValue(),
            'average_cost' => $this->averageInventoryCost(),
            'low_stock_products' => $this->lowStockProducts()->count(),
        ];
    }
}
