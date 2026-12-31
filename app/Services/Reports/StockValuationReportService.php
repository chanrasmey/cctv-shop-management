<?php

namespace App\Services\Reports;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class StockValuationReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function items(array $filters = []): LengthAwarePaginator
    {
        return $this->query($filters)
            ->paginate(50)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Product>
     */
    public function itemsForPrint(array $filters = []): Collection
    {
        return $this->query($filters)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total_products: int, total_qty: float, cost_value: float, selling_value: float, gross_profit: float}
     */
    public function summary(array $filters = []): array
    {
        $items = $this->query($filters)->get();

        $totalQty = (float) $items->sum('stock');

        $totalCostValue = (float) $items->sum(
            fn (Product $item): float => (float) $item->stock * (float) $item->average_cost
        );

        $totalSellValue = (float) $items->sum(
            fn (Product $item): float => (float) $item->stock * (float) $item->sell_price
        );

        return [
            'total_products' => $items->count(),
            'total_qty' => $totalQty,
            'cost_value' => $totalCostValue,
            'selling_value' => $totalSellValue,
            'gross_profit' => $totalSellValue - $totalCostValue,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    protected function query(array $filters = []): Builder
    {
        return Product::query()
            ->with([
                'category',
                'brand',
                'unit',
                'supplier',
            ])
            ->when(
                ! empty($filters['category_id']),
                fn (Builder $query) => $query->where(
                    'category_id',
                    $filters['category_id']
                )
            )
            ->when(
                ! empty($filters['brand_id']),
                fn (Builder $query) => $query->where(
                    'brand_id',
                    $filters['brand_id']
                )
            )
            ->orderBy('product_name');
    }

    /**
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        return Category::orderBy('name')->get();
    }

    /**
     * @return Collection<int, Brand>
     */
    public function brands(): Collection
    {
        return Brand::orderBy('name')->get();
    }

    public function company(): ?CompanySetting
    {
        return CompanySetting::first();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return SupportCollection<int, array{category: string, products: int<0, max>, qty: float, cost_value: float, selling_value: float, gross_profit: float}>
     */
    public function categorySummary(array $filters = []): SupportCollection
    {
        return $this->query($filters)
            ->get()
            ->groupBy(fn (Product $item): string => $item->category->name ?? 'Uncategorized')
            ->map(function (Collection $items, string $category): array {
                $qty = (float) $items->sum('stock');

                $costValue = (float) $items->sum(
                    fn (Product $item): float => (float) $item->stock * (float) $item->average_cost
                );

                $sellValue = (float) $items->sum(
                    fn (Product $item): float => (float) $item->stock * (float) $item->sell_price
                );

                return [
                    'category' => $category,
                    'products' => $items->count(),
                    'qty' => $qty,
                    'cost_value' => $costValue,
                    'selling_value' => $sellValue,
                    'gross_profit' => $sellValue - $costValue,
                ];
            })
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return SupportCollection<int, array{brand: string, products: int<0, max>, qty: float, cost_value: float, selling_value: float, gross_profit: float}>
     */
    public function brandSummary(array $filters = []): SupportCollection
    {
        return $this->query($filters)
            ->get()
            ->groupBy(fn (Product $item): string => $item->brand->name ?? 'No Brand')
            ->map(function (Collection $items, string $brand): array {
                $qty = (float) $items->sum('stock');

                $costValue = (float) $items->sum(
                    fn (Product $item): float => (float) $item->stock * (float) $item->average_cost
                );

                $sellValue = (float) $items->sum(
                    fn (Product $item): float => (float) $item->stock * (float) $item->sell_price
                );

                return [
                    'brand' => $brand,
                    'products' => $items->count(),
                    'qty' => $qty,
                    'cost_value' => $costValue,
                    'selling_value' => $sellValue,
                    'gross_profit' => $sellValue - $costValue,
                ];
            })
            ->values();
    }

    public function stockStatus(Product $product): string
    {
        if ((float) $product->stock <= 0) {
            return 'Out of Stock';
        }

        if ((float) $product->stock <= (float) $product->minimum_stock) {
            return 'Low Stock';
        }

        return 'In Stock';
    }

    public function stockStatusColor(Product $product): string
    {
        return match ($this->stockStatus($product)) {
            'Out of Stock' => 'danger',
            'Low Stock' => 'warning',
            default => 'success',
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Product>
     */
    public function lowStockItems(array $filters = []): Collection
    {
        return $this->query($filters)
            ->get()
            ->filter(fn (Product $product): bool => (float) $product->stock <= (float) $product->minimum_stock)
            ->values();
    }
}
