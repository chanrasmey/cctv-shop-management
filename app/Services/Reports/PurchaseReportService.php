<?php

namespace App\Services\Reports;

use App\Models\CompanySetting;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PurchaseReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Purchase>
     */
    public function purchases(array $filters = []): LengthAwarePaginator
    {
        return $this->query($filters)
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Purchase>
     */
    public function purchasesForPrint(array $filters = []): Collection
    {
        return $this->query($filters)
            ->latest('purchase_date')
            ->latest('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Purchase>
     */
    protected function query(array $filters = []): Builder
    {
        return Purchase::with([
            'supplier',
            'returns',
            'details.product',
        ])
            ->when(
                ! empty($filters['date_from']),
                fn (Builder $q) => $q->whereDate(
                    'purchase_date',
                    '>=',
                    $filters['date_from']
                )
            )
            ->when(
                ! empty($filters['date_to']),
                fn (Builder $q) => $q->whereDate(
                    'purchase_date',
                    '<=',
                    $filters['date_to']
                )
            )
            ->when(
                ! empty($filters['supplier_id']),
                fn (Builder $q) => $q->where(
                    'supplier_id',
                    $filters['supplier_id']
                )
            )
            ->when(
                ! empty($filters['status']),
                fn (Builder $q) => $q->where(
                    'status',
                    $filters['status']
                )
            );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{purchase_count: int, subtotal: float, discount: float, tax: float, grand_total: float, paid: float, balance: float, return_total: float, net_total: float}
     */
    public function summary(array $filters = []): array
    {
        $purchases = $this->query($filters)->get();

        $returnTotal = (float) $purchases->sum(function (Purchase $purchase): float {
            return (float) $purchase->returns
                ->where('status', 'Completed')
                ->sum('subtotal');
        });

        $grandTotal = (float) $purchases->sum('grand_total');

        return [
            'purchase_count' => $purchases->count(),
            'subtotal' => (float) $purchases->sum('subtotal'),
            'discount' => (float) $purchases->sum('discount_amount'),
            'tax' => (float) $purchases->sum('tax_amount'),
            'grand_total' => $grandTotal,
            'paid' => (float) $purchases->sum('paid_amount'),
            'balance' => (float) $purchases->sum('balance'),
            'return_total' => $returnTotal,
            'net_total' => $grandTotal - $returnTotal,
        ];
    }

    /**
     * @return Collection<int, Supplier>
     */
    public function suppliers(): Collection
    {
        return Supplier::orderBy('company_name')->get();
    }

    /**
     * @return list<string>
     */
    public function statuses(): array
    {
        return [
            'Draft',
            'Pending',
            'Completed',
            'Cancelled',
        ];
    }

    public function company(): ?CompanySetting
    {
        return CompanySetting::first();
    }
}
