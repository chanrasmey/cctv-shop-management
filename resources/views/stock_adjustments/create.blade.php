@extends('adminlte::page')

@section('title', 'New Stock Adjustment')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">
            <i class="fas fa-sliders-h text-primary mr-2"></i>
            New Stock Adjustment
        </h1>

        <a href="{{ route('stock-adjustments.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i>
            Back
        </a>
    </div>
@stop

@section('content')

@if(session('error'))
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card card-primary">
    <div class="card-header">
        <h3 class="card-title">Adjustment Details ({{ $adjustmentNo }})</h3>
    </div>

    <form action="{{ route('stock-adjustments.store') }}" method="POST">
        @csrf

        <div class="card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="adjustment_date">Adjustment Date *</label>
                    <input type="date" name="adjustment_date" id="adjustment_date" class="form-control"
                           value="{{ old('adjustment_date', now()->toDateString()) }}" required>
                </div>

                <div class="col-md-4 form-group">
                    <label for="adjustment_type">Adjustment Type *</label>
                    <select name="adjustment_type" id="adjustment_type" class="form-control" required>
                        <option value="Increase" {{ old('adjustment_type', 'Increase') === 'Increase' ? 'selected' : '' }}>
                            Increase (+)
                        </option>
                        <option value="Decrease" {{ old('adjustment_type') === 'Decrease' ? 'selected' : '' }}>
                            Decrease (-)
                        </option>
                    </select>
                </div>

                <div class="col-md-4 form-group">
                    <label for="reason">Reason *</label>
                    <input type="text" name="reason" id="reason" class="form-control"
                           list="adjustment-reasons"
                           placeholder="e.g. Physical Count, Damaged, Lost"
                           value="{{ old('reason') }}" required>
                    <datalist id="adjustment-reasons">
                        <option value="Physical Stock Count">
                        <option value="Damaged / Defective">
                        <option value="Lost / Shrinkage">
                        <option value="Found / Unrecorded Stock">
                        <option value="Demo / Internal Use">
                    </datalist>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="product_id">Product *</label>
                    <select name="product_id" id="product_id" class="form-control" required>
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}"
                                    data-stock="{{ $product->stock }}"
                                    data-cost="{{ $product->average_cost > 0 ? $product->average_cost : $product->buy_price }}"
                                    {{ (string) old('product_id') === (string) $product->id ? 'selected' : '' }}>
                                {{ $product->product_name }} ({{ $product->sku }}) - Stock: {{ number_format((float) $product->stock, 2) }} {{ $product->unit?->short_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label for="qty">Quantity *</label>
                    <input type="number" name="qty" id="qty" class="form-control"
                           step="0.01" min="0.01" value="{{ old('qty', 1) }}" required>
                </div>

                <div class="col-md-3 form-group" id="unit_cost_group">
                    <label for="unit_cost">Unit Cost (optional, Increase only)</label>
                    <input type="number" name="unit_cost" id="unit_cost" class="form-control"
                           step="0.01" min="0" value="{{ old('unit_cost') }}"
                           placeholder="Uses current avg cost if blank">
                </div>
            </div>

            <div class="form-group">
                <label for="remark">Remark</label>
                <textarea name="remark" id="remark" rows="3" class="form-control"
                          placeholder="Optional notes...">{{ old('remark') }}</textarea>
            </div>
        </div>

        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i>
                Save Stock Adjustment
            </button>
        </div>
    </form>
</div>

@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('adjustment_type');
    const costInput = document.getElementById('unit_cost');

    function syncCostState() {
        const isDecrease = typeSelect.value === 'Decrease';
        costInput.disabled = isDecrease;
        if (isDecrease) {
            costInput.value = '';
        }
    }

    typeSelect.addEventListener('change', syncCostState);
    syncCostState();
});
</script>
@stop
