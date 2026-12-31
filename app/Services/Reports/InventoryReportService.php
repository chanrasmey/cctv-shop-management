<?php

namespace App\Services\Reports;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class InventoryReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function products(array $filters = []): LengthAwarePaginator
    {
        return $this->query($filters)
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Product>
     */
    public function productsForPrint(array $filters = []): Collection
    {
        return $this->query($filters)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{products: int, stock_qty: float, inventory_cost: float, inventory_sale: float, low_stock: int, out_of_stock: int}
     */
    public function summary(array $filters = []): array
    {
        $products = $this->query($filters)->get();

        return [
            'products' => $products->count(),
            'stock_qty' => (float) $products->sum('stock'),
            'inventory_cost' => (float) $products->sum(
                fn (Product $product): float => (float) $product->stock * (float) $product->average_cost
            ),
            'inventory_sale' => (float) $products->sum(
                fn (Product $product): float => (float) $product->stock * (float) $product->sell_price
            ),
            'low_stock' => $products->filter(function (Product $product): bool {
                return (float) $product->stock <= (float) $product->minimum_stock;
            })->count(),
            'out_of_stock' => $products->where('stock', '<=', 0)->count(),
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
                fn (Builder $query) => $query->where('category_id', $filters['category_id'])
            )
            ->when(
                ! empty($filters['brand_id']),
                fn (Builder $query) => $query->where('brand_id', $filters['brand_id'])
            )
            ->when(
                ! empty($filters['supplier_id']),
                fn (Builder $query) => $query->where('supplier_id', $filters['supplier_id'])
            )
            ->when(
                ! empty($filters['keyword']),
                function (Builder $query) use ($filters): void {
                    $keyword = trim((string) $filters['keyword']);

                    $query->where(function (Builder $q) use ($keyword): void {
                        $q->where('product_name', 'like', "%{$keyword}%")
                            ->orWhere('sku', 'like', "%{$keyword}%")
                            ->orWhere('barcode', 'like', "%{$keyword}%");
                    });
                }
            )
            ->when(
                ! empty($filters['stock_status']),
                function (Builder $query) use ($filters): void {
                    switch ($filters['stock_status']) {
                        case 'in_stock':
                            $query->where('stock', '>', 0);
                            break;

                        case 'low_stock':
                            $query->whereColumn('stock', '<=', 'minimum_stock')
                                ->where('stock', '>', 0);
                            break;

                        case 'out_of_stock':
                            $query->where('stock', '<=', 0);
                            break;
                    }
                }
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

    /**
     * @return Collection<int, Supplier>
     */
    public function suppliers(): Collection
    {
        return Supplier::orderBy('company_name')->get();
    }

    public function company(): ?CompanySetting
    {
        return CompanySetting::first();
    }

    /**
     * Get stock status label for a product.
     */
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

    /**
     * Get stock status badge color.
     */
    public function stockStatusColor(Product $product): string
    {
        if ((float) $product->stock <= 0) {
            return 'danger';
        }

        if ((float) $product->stock <= (float) $product->minimum_stock) {
            return 'warning';
        }

        return 'success';
    }
}
