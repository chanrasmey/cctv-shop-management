<?php

namespace App\Services\Reports;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class StockCardReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{opening: float, stock_in: float, stock_out: float, closing: float, movements: int}
     */
    public function summary(array $filters = []): array
    {
        $movements = $this->query($filters)->get();

        $opening = $this->openingBalance($filters);

        $stockIn = (float) $movements->sum('qty_in');

        $stockOut = (float) $movements->sum('qty_out');

        $balance = $opening + $stockIn - $stockOut;

        return [
            'opening' => round($opening, 2),
            'stock_in' => round($stockIn, 2),
            'stock_out' => round($stockOut, 2),
            'closing' => round($balance, 2),
            'movements' => $movements->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<StockMovement>
     */
    protected function query(array $filters = []): Builder
    {
        return StockMovement::query()
            ->with([
                'product.category',
                'product.brand',
                'product.unit',
                'product.supplier',
                'creator',
            ])
            ->when(
                ! empty($filters['product_id']),
                fn (Builder $query) => $query->where('product_id', $filters['product_id'])
            )
            ->when(
                ! empty($filters['category_id']),
                function (Builder $query) use ($filters): void {
                    $query->whereHas('product', function (Builder $q) use ($filters): void {
                        $q->where('category_id', $filters['category_id']);
                    });
                }
            )
            ->when(
                ! empty($filters['brand_id']),
                function (Builder $query) use ($filters): void {
                    $query->whereHas('product', function (Builder $q) use ($filters): void {
                        $q->where('brand_id', $filters['brand_id']);
                    });
                }
            )
            ->when(
                ! empty($filters['supplier_id']),
                function (Builder $query) use ($filters): void {
                    $query->whereHas('product', function (Builder $q) use ($filters): void {
                        $q->where('supplier_id', $filters['supplier_id']);
                    });
                }
            )
            ->when(
                ! empty($filters['date_from']),
                fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['date_from'])
            )
            ->when(
                ! empty($filters['date_to']),
                fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['date_to'])
            )
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        return Product::orderBy('product_name')->get();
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
     * Calculate running balance for stock movements.
     *
     * @param  SupportCollection<int, StockMovement>  $movements
     * @return SupportCollection<int, StockMovement>
     */
    public function runningBalance(SupportCollection $movements, int|float $opening = 0): SupportCollection
    {
        $balance = (float) $opening;

        return $movements->map(function (StockMovement $movement) use (&$balance): StockMovement {
            $balance = round($balance + (float) $movement->qty_in - (float) $movement->qty_out, 2);

            $movement->running_balance = $balance;

            return $movement;
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, StockMovement>
     */
    public function movements(array $filters = []): LengthAwarePaginator
    {
        $paginator = $this->query($filters)
            ->paginate(50)
            ->withQueryString();

        $paginator->setCollection(
            $this->runningBalance(
                $paginator->getCollection(),
                $this->openingBalance($filters)
            )
        );

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return SupportCollection<int, StockMovement>
     */
    public function movementsForPrint(array $filters = []): SupportCollection
    {
        return $this->runningBalance(
            $this->query($filters)->get(),
            $this->openingBalance($filters)
        );
    }

    /**
     * Calculate opening balance before the selected period.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function openingBalance(array $filters = []): float
    {
        if (empty($filters['product_id']) || empty($filters['date_from'])) {
            return 0.0;
        }

        $query = StockMovement::query()
            ->where('product_id', $filters['product_id'])
            ->whereDate('created_at', '<', $filters['date_from']);

        $opening = 0.0;

        foreach ($query->orderBy('created_at')->orderBy('id')->get() as $movement) {
            $opening += (float) $movement->qty_in - (float) $movement->qty_out;
        }

        return round($opening, 2);
    }
}
