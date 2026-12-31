@extends('adminlte::page')

@section('title', 'Sales Returns')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-undo text-danger mr-2"></i>
        Sales Returns
    </h1>

    <div>

        <a href="{{ route('sales-returns.create') }}"
           class="btn btn-primary">

            <i class="fas fa-plus"></i>
            New Return

        </a>

        <a href="{{ route('reports.sales_returns') }}"
           class="btn btn-secondary">

            <i class="fas fa-chart-bar"></i>
            View Report

        </a>

    </div>

</div>
@stop

@section('content')

@if(session('success'))

    <div class="alert alert-success">
        {{ session('success') }}
    </div>

@endif

@if(session('error'))

    <div class="alert alert-danger">
        {{ session('error') }}
    </div>

@endif

<div class="card card-outline card-danger">

    <div class="card-header">

        <h3 class="card-title">
            <i class="fas fa-filter mr-1"></i>
            Filter
        </h3>

    </div>

    <form method="GET"
          action="{{ route('sales-returns.index') }}">

        <div class="card-body">

            <div class="row">

                <div class="col-md-3">

                    <label>Search</label>

                    <input
                        type="text"
                        name="keyword"
                        class="form-control"
                        placeholder="Return No or Customer"
                        value="{{ request('keyword') }}">

                </div>

                <div class="col-md-2">

                    <label>Date From</label>

                    <input
                        type="date"
                        name="date_from"
                        class="form-control"
                        value="{{ request('date_from') }}">

                </div>

                <div class="col-md-2">

                    <label>Date To</label>

                    <input
                        type="date"
                        name="date_to"
                        class="form-control"
                        value="{{ request('date_to') }}">

                </div>

                <div class="col-md-2">

                    <label>Customer</label>

                    <select
                        name="customer_id"
                        class="form-control">

                        <option value="">
                            All Customers
                        </option>

                        @foreach($customers as $customer)

                            <option
                                value="{{ $customer->id }}"
                                @selected(request('customer_id') == $customer->id)>

                                {{ $customer->name }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-md-2">

                    <label>Status</label>

                    <select
                        name="status"
                        class="form-control">

                        <option value="">
                            All
                        </option>

                        @foreach($statuses as $status)

                            <option
                                value="{{ $status }}"
                                @selected(request('status') == $status)>

                                {{ $status }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-md-1 d-flex align-items-end">

                    <button class="btn btn-primary btn-block">
                        <i class="fas fa-search"></i>
                    </button>

                </div>

            </div>

        </div>

        @if(request()->anyFilled(['keyword', 'date_from', 'date_to', 'customer_id', 'status']))

            <div class="card-footer">

                <a href="{{ route('sales-returns.index') }}"
                   class="btn btn-sm btn-secondary">

                    <i class="fas fa-sync-alt"></i>
                    Reset Filters

                </a>

            </div>

        @endif

    </form>

</div>

<div class="row">

    <div class="col-lg-4">

        <div class="small-box bg-danger">

            <div class="inner">

                <h3>{{ number_format($summary['returns']) }}</h3>

                <p>Total Return</p>

            </div>

            <div class="icon">

                <i class="fas fa-undo"></i>

            </div>

        </div>

    </div>

    <div class="col-lg-4">

        <div class="small-box bg-warning">

            <div class="inner">

                <h3>{{ number_format($summary['refund'],2) }}</h3>

                <p>Total Refund</p>

            </div>

            <div class="icon">

                <i class="fas fa-money-bill-wave"></i>

            </div>

        </div>

    </div>

    <div class="col-lg-4">

        <div class="small-box bg-info">

            <div class="inner">

                <h3>{{ number_format($summary['items']) }}</h3>

                <p>Returned Qty</p>

            </div>

            <div class="icon">

                <i class="fas fa-box-open"></i>

            </div>

        </div>

    </div>

</div>

<div class="card card-outline card-primary">

    <div class="card-header">

        <h3 class="card-title">

            Sales Return List

        </h3>

        <div class="card-tools">

            <span class="badge badge-primary">

                {{ $returns->total() }} Record(s)

            </span>

        </div>

    </div>

    <div class="card-body table-responsive p-0">

        <table class="table table-hover table-striped">

            <thead>

            <tr>

                <th>Date</th>
                <th>Return No</th>
                <th>Invoice</th>
                <th>Customer</th>
                <th class="text-center">Items</th>
                <th class="text-right">Refund</th>
                <th class="text-center">Status</th>
                <th class="text-center" width="140">Action</th>

            </tr>

            </thead>

            <tbody>

            @forelse($returns as $return)

                <tr>

                    <td>{{ $return->return_date->format('Y-m-d') }}</td>

                    <td>{{ $return->return_no }}</td>

                    <td>{{ optional($return->sale)->invoice_no }}</td>

                    <td>{{ optional($return->customer)->name ?? 'Walk-in Customer' }}</td>

                    <td class="text-center">

                        {{ $return->details->count() }}

                    </td>

                    <td class="text-right">

                        {{ number_format($return->subtotal,2) }}

                    </td>

                    <td class="text-center">

                        <span class="badge badge-{{ $return->status == 'Completed' ? 'success' : ($return->status == 'Cancelled' ? 'danger' : 'secondary') }}">

                            {{ $return->status }}

                        </span>

                    </td>

                    <td class="text-center">

                        <a href="{{ route('sales-returns.show', $return) }}"
                           class="btn btn-xs btn-info"
                           title="View">

                            <i class="fas fa-eye"></i>

                        </a>

                        <a href="{{ route('sales-returns.print', $return) }}"
                           target="_blank"
                           class="btn btn-xs btn-secondary"
                           title="Print">

                            <i class="fas fa-print"></i>

                        </a>

                        @if($return->status !== 'Cancelled')

                            <form action="{{ route('sales-returns.cancel', $return) }}"
                                  method="POST"
                                  style="display:inline"
                                  onsubmit="return confirm('Cancel this sales return? This will reverse the refund and restock any returned items.');">

                                @csrf
                                @method('PATCH')

                                <button class="btn btn-xs btn-danger"
                                        title="Cancel">

                                    <i class="fas fa-times"></i>

                                </button>

                            </form>

                        @endif

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="8"
                        class="text-center text-muted py-4">

                        No sales returns found.

                    </td>

                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

    @if($returns->hasPages())

        <div class="card-footer">

            {{ $returns->withQueryString()->links() }}

        </div>

    @endif

</div>

@stop
