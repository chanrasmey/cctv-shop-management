@extends('adminlte::page')

@section('title', 'Adjustment '.$adjustment->adjustment_no)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">
            <i class="fas fa-sliders-h text-primary mr-2"></i>
            Stock Adjustment {{ $adjustment->adjustment_no }}
        </h1>

        <a href="{{ route('stock-adjustments.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i>
            Back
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

<div class="card card-primary">
    <div class="card-header">
        <h3 class="card-title">Adjustment Record</h3>
    </div>

    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <strong>Adjustment No</strong>
                <p>{{ $adjustment->adjustment_no }}</p>
            </div>
            <div class="col-md-3">
                <strong>Date</strong>
                <p>{{ $adjustment->adjustment_date->format('Y-m-d') }}</p>
            </div>
            <div class="col-md-3">
                <strong>Type</strong>
                <p>
                    @if($adjustment->isIncrease())
                        <span class="badge badge-success">Increase (+)</span>
                    @else
                        <span class="badge badge-danger">Decrease (-)</span>
                    @endif
                </p>
            </div>
            <div class="col-md-3">
                <strong>Recorded By</strong>
                <p>{{ $adjustment->creator?->name }}</p>
            </div>
        </div>

        <hr>

        <div class="row">
            <div class="col-md-4">
                <strong>Product</strong>
                <p>
                    {{ $adjustment->product?->product_name }}
                    <br>
                    <small class="text-muted">SKU: {{ $adjustment->product?->sku }}</small>
                </p>
            </div>
            <div class="col-md-2">
                <strong>Before Stock</strong>
                <p>{{ number_format((float) $adjustment->before_stock, 2) }}</p>
            </div>
            <div class="col-md-2">
                <strong>Adjusted Qty</strong>
                <p class="font-weight-bold">
                    {{ $adjustment->isIncrease() ? '+' : '-' }}{{ number_format((float) $adjustment->qty, 2) }}
                </p>
            </div>
            <div class="col-md-2">
                <strong>After Stock</strong>
                <p class="font-weight-bold">{{ number_format((float) $adjustment->after_stock, 2) }}</p>
            </div>
            <div class="col-md-2">
                <strong>Unit Cost</strong>
                <p>{{ number_format((float) $adjustment->unit_cost, 2) }}</p>
            </div>
        </div>

        <hr>

        <div class="row">
            <div class="col-md-4">
                <strong>Reason</strong>
                <p>{{ $adjustment->reason }}</p>
            </div>
            <div class="col-md-8">
                <strong>Remark</strong>
                <p>{{ $adjustment->remark ?? '-' }}</p>
            </div>
        </div>
    </div>
</div>

@stop
