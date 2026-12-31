<?php

namespace App\Services\Reports;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class StockReportService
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
     * @return array{products: int, stock_qty: int|float, stock_value: int|float}
     */
    public function summary(array $filters = []): array
    {
        $products = $this->query($filters)->get();

        return [
            'products' => $products->count(),
            'stock_qty' => $products->sum('stock'),
            'stock_value' => $products->sum(fn (Product $item): float => (float) $item->stock * (float) $item->average_cost),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    protected function query(array $filters = []): Builder
    {
        return Product::query()
            ->with(['category', 'brand', 'unit'])
            ->when(
                ! empty($filters['category_id']),
                fn (Builder $q): Builder => $q->where('category_id', $filters['category_id'])
            )
            ->when(
                ! empty($filters['brand_id']),
                fn (Builder $q): Builder => $q->where('brand_id', $filters['brand_id'])
            )
            ->when(
                ! empty($filters['search']),
                function (Builder $q) use ($filters): void {
                    $search = trim((string) $filters['search']);

                    $q->where(function (Builder $query) use ($search): void {
                        $query->where('product_name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%");
                    });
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

    public function company(): ?CompanySetting
    {
        return CompanySetting::first();
    }
}
