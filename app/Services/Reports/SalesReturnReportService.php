<?php

namespace App\Services\Reports;

use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\SalesReturn;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class SalesReturnReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SalesReturn>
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
     * @return Collection<int, SalesReturn>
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
     * @return Builder<SalesReturn>
     */
    protected function query(array $filters = []): Builder
    {
        return SalesReturn::with([
            'customer',
            'sale',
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
                ! empty($filters['customer_id']),
                fn (Builder $q) => $q->where(
                    'customer_id',
                    $filters['customer_id']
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
     * @return array{returns: int, refund: float, items: float}
     */
    public function summary(array $filters = []): array
    {
        $returns = $this->query($filters)->get();

        $subtotal = (float) $returns->sum('subtotal');

        /*
         * SalesReturn only ever tracks a single 'subtotal' column -
         * there is no discount/tax breakdown or separate
         * grand_total/refund_amount captured at the return level.
         * grand_total/refund both equal subtotal, rather than
         * silently evaluating to 0 via a reference to columns that
         * were never added to the schema.
         */
        return [
            'returns' => $returns->count(),
            'refund' => $subtotal,
            'items' => (float) $returns->sum(
                fn (SalesReturn $return): float => (float) $return->details->sum('qty')
            ),
        ];
    }

    /**
     * @return Collection<int, Customer>
     */
    public function customers(): Collection
    {
        return Customer::orderBy('name')->get();
    }

    /**
     * @return list<string>
     */
    public function statuses(): array
    {
        return [
            'Draft',
            'Completed',
            'Cancelled',
        ];
    }

    public function company(): CompanySetting
    {
        return CompanySetting::current();
    }
}
