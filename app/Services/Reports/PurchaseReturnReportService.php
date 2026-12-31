<?php

namespace App\Services\Reports;

use App\Models\CompanySetting;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PurchaseReturnReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, PurchaseReturn>
     */
    public function returns(array $filters = []): LengthAwarePaginator
    {
        return $this->query($filters)
            ->latest('return_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, PurchaseReturn>
     */
    public function returnsForPrint(array $filters = []): Collection
    {
        return $this->query($filters)
            ->latest('return_date')
            ->latest('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<PurchaseReturn>
     */
    protected function query(array $filters = []): Builder
    {
        return PurchaseReturn::with([
            'supplier',
            'purchase',
            'details.product',
        ])
            ->when(
                ! empty($filters['date_from']),
                fn (Builder $q) => $q->whereDate(
                    'return_date',
                    '>=',
                    $filters['date_from']
                )
            )
            ->when(
                ! empty($filters['date_to']),
                fn (Builder $q) => $q->whereDate(
                    'return_date',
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
     * @return array{returns: int, items: float, subtotal: float, discount: int, tax: int, grand_total: float, refund: float}
     */
    public function summary(array $filters = []): array
    {
        $returns = $this->query($filters)->get();

        $subtotal = (float) $returns->sum('subtotal');

        /*
         * PurchaseReturn only ever tracks a single 'subtotal' column
         * - there is no discount/tax breakdown captured at the
         * return level. discount/tax are explicitly 0 (accurate: no
         * discount or tax is ever applied to a return), and
         * grand_total/refund both equal subtotal, rather than
         * silently evaluating to 0 via a reference to columns that
         * were never added to the schema.
         */
        return [
            'returns' => $returns->count(),
            'items' => (float) $returns->sum(
                fn (PurchaseReturn $return): float => (float) $return->details->sum('qty')
            ),
            'subtotal' => $subtotal,
            'discount' => 0,
            'tax' => 0,
            'grand_total' => $subtotal,
            'refund' => $subtotal,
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
