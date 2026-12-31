<?php

namespace App\Services\Reports;

use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class SalesReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Sale>
     */
    public function sales(array $filters = []): LengthAwarePaginator
    {
        return $this->query($filters)
            ->latest('sale_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Sale>
     */
    public function salesForPrint(array $filters = []): Collection
    {
        return $this->query($filters)
            ->latest('sale_date')
            ->latest('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Sale>
     */
    protected function query(array $filters = []): Builder
    {
        return Sale::with([
            'customer',
            'details.product',
        ])
            ->when(
                ! empty($filters['date_from']),
                fn (Builder $q) => $q->whereDate('sale_date', '>=', $filters['date_from'])
            )
            ->when(
                ! empty($filters['date_to']),
                fn (Builder $q) => $q->whereDate('sale_date', '<=', $filters['date_to'])
            )
            ->when(
                ! empty($filters['customer_id']),
                fn (Builder $q) => $q->where('customer_id', $filters['customer_id'])
            )
            ->when(
                ! empty($filters['status']),
                fn (Builder $q) => $q->where('status', $filters['status'])
            );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{sales: float, paid: float, balance: float, profit: float}
     */
    public function summary(array $filters = []): array
    {
        $sales = $this->query($filters)->get();

        return [
            'sales' => (float) $sales->sum('grand_total'),
            'paid' => (float) $sales->sum('paid_amount'),
            'balance' => (float) $sales->sum('balance'),
            'profit' => (float) $sales->sum(
                fn (Sale $sale): float => (float) $sale->details->sum('profit')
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
