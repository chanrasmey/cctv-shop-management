@extends('adminlte::page')

@section('title', 'Stock Adjustments')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">
            <i class="fas fa-sliders-h text-primary mr-2"></i>
            Stock Adjustments
        </h1>

        <a href="{{ route('stock-adjustments.create') }}" class="btn btn-primary">
            <i class="fas fa-plus-circle mr-1"></i>
            New Adjustment
        </a>
    </div>
@stop

@section('content')

@if(session('success'))
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ session('error') }}
    </div>
@endif

<div class="row">
    <div class="col-md-4">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ number_format($totalCount) }}</h3>
                <p>Total Adjustments</p>
            </div>
            <div class="icon">
                <i class="fas fa-sliders-h"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ number_format($increaseCount) }}</h3>
                <p>Stock Increases</p>
            </div>
            <div class="icon">
                <i class="fas fa-arrow-up"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>{{ number_format($decreaseCount) }}</h3>
                <p>Stock Decreases</p>
            </div>
            <div class="icon">
                <i class="fas fa-arrow-down"></i>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form method="GET" action="{{ route('stock-adjustments.index') }}" class="form-row align-items-end">
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small mb-1">Search</label>
                <input type="text" name="search" class="form-control form-control-sm"
                       placeholder="Adj #, product, SKU, reason..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small mb-1">Type</label>
                <select name="adjustment_type" class="form-control form-control-sm">
                    <option value="">All Types</option>
                    <option value="Increase" {{ request('adjustment_type') === 'Increase' ? 'selected' : '' }}>Increase</option>
                    <option value="Decrease" {{ request('adjustment_type') === 'Decrease' ? 'selected' : '' }}>Decrease</option>
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small mb-1">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small mb-1">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-info btn-sm mr-1">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="{{ route('stock-adjustments.index') }}" class="btn btn-secondary btn-sm">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-bordered table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>Adj No</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Type</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Before</th>
                    <th class="text-right">After</th>
                    <th>Reason</th>
                    <th>By</th>
                    <th width="80">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($adjustments as $adjustment)
                    <tr>
                        <td><strong>{{ $adjustment->adjustment_no }}</strong></td>
                        <td>{{ $adjustment->adjustment_date->format('Y-m-d') }}</td>
                        <td>
                            {{ $adjustment->product?->product_name }}
                            <br>
                            <small class="text-muted">{{ $adjustment->product?->sku }}</small>
                        </td>
                        <td>
                            @if($adjustment->isIncrease())
                                <span class="badge badge-success">Increase (+)</span>
                            @else
                                <span class="badge badge-danger">Decrease (-)</span>
                            @endif
                        </td>
                        <td class="text-right font-weight-bold">{{ number_format((float) $adjustment->qty, 2) }}</td>
                        <td class="text-right">{{ number_format((float) $adjustment->before_stock, 2) }}</td>
                        <td class="text-right">{{ number_format((float) $adjustment->after_stock, 2) }}</td>
                        <td>{{ $adjustment->reason }}</td>
                        <td>{{ $adjustment->creator?->name }}</td>
                        <td class="text-center">
                            <a href="{{ route('stock-adjustments.show', $adjustment) }}" class="btn btn-info btn-sm" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            No stock adjustments found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex justify-content-between align-items-center">
        <div>
            Showing {{ $adjustments->firstItem() ?? 0 }} - {{ $adjustments->lastItem() ?? 0 }} of {{ $adjustments->total() }} record(s)
        </div>
        <div>
            {{ $adjustments->links() }}
        </div>
    </div>
</div>

@stop
