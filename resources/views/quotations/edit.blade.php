@extends('adminlte::page')

@section('title', 'Edit Quotation')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <div>
        <h1 class="mb-1">
            <i class="fas fa-file-signature text-warning"></i>
            Edit Quotation {{ $quotation->quotation_no }}
        </h1>
    </div>

    <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left mr-1"></i>
        Back
    </a>

</div>
@stop

@section('content')

@if($errors->any())

    <div class="alert alert-danger">

        <strong>Please fix the following:</strong>

        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>

@endif

<form action="{{ route('quotations.update', $quotation) }}" method="POST" id="quotation-form">

    @csrf
    @method('PUT')

    <div class="row">

        <div class="col-lg-9">

            <div class="card card-outline card-primary">

                <div class="card-header">
                    <h3 class="card-title">Quotation Information</h3>
                </div>

                <div class="card-body">

                    <div class="row">

                        <div class="col-md-4">

                            <div class="form-group">

                                <label>Customer <span class="text-danger">*</span></label>

                                <select name="customer_id" class="form-control" required>

                                    <option value="">-- Select Customer --</option>

                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected(old('customer_id', $quotation->customer_id) == $customer->id)>
                                            {{ $customer->name }}
                                        </option>
                                    @endforeach

                                </select>

                            </div>

                        </div>

                        <div class="col-md-4">

                            <div class="form-group">

                                <label>Quotation Date <span class="text-danger">*</span></label>

                                <input type="date" name="quotation_date" class="form-control"
                                       value="{{ old('quotation_date', $quotation->quotation_date->toDateString()) }}" required>

                            </div>

                        </div>

                        <div class="col-md-4">

                            <div class="form-group">

                                <label>Valid Until</label>

                                <input type="date" name="valid_until" class="form-control"
                                       value="{{ old('valid_until', optional($quotation->valid_until)->toDateString()) }}">

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <div class="card card-outline card-success">

                <div class="card-header d-flex justify-content-between align-items-center">

                    <h3 class="card-title">Quotation Items</h3>

                    <div>

                        <button type="button" class="btn btn-sm btn-outline-primary" id="add-product-row">
                            <i class="fas fa-box"></i> Add Product
                        </button>

                        <button type="button" class="btn btn-sm btn-outline-info" id="add-service-row">
                            <i class="fas fa-concierge-bell"></i> Add Service
                        </button>

                    </div>

                </div>

                <div class="card-body table-responsive">

                    <table class="table table-bordered table-sm" id="items-table">

                        <thead class="thead-light">

                            <tr>
                                <th width="40">#</th>
                                <th width="90">Type</th>
                                <th>Item</th>
                                <th>Description</th>
                                <th width="90">Qty</th>
                                <th width="120">Unit Price</th>
                                <th width="120">Subtotal</th>
                                <th width="50"></th>
                            </tr>

                        </thead>

                        <tbody id="items-body">

                        </tbody>

                    </table>

                    <div id="no-items-msg" class="text-center text-muted py-3">
                        No items added yet. Use "Add Product" or "Add Service" above.
                    </div>

                </div>

            </div>

        </div>

        <div class="col-lg-3">

            <div class="card card-outline card-warning">

                <div class="card-header">
                    <h3 class="card-title">Summary</h3>
                </div>

                <div class="card-body">

                    <div class="form-group">
                        <label>Subtotal</label>
                        <input type="text" id="subtotal_display" class="form-control text-right" readonly value="0.00">
                    </div>

                    <div class="form-group">
                        <label>Discount (%)</label>
                        <input type="number" name="discount_percent" id="discount_percent"
                               class="form-control text-right" value="{{ old('discount_percent', $quotation->discount_percent) }}" min="0" max="100" step="0.01">
                    </div>

                    <div class="form-group">
                        <label>Tax (%)</label>
                        <input type="number" name="tax_percent" id="tax_percent"
                               class="form-control text-right" value="{{ old('tax_percent', $quotation->tax_percent) }}" min="0" max="100" step="0.01">
                    </div>

                    <hr>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Grand Total</label>
                        <input type="text" id="grand_total_display"
                               class="form-control form-control-lg text-right font-weight-bold bg-light" readonly value="0.00">
                    </div>

                </div>

            </div>

            <div class="card card-outline card-secondary">

                <div class="card-header">
                    <h3 class="card-title">Status & Remark</h3>
                </div>

                <div class="card-body">

                    <div class="form-group">

                        <label>Status</label>

                        <select name="status" class="form-control">
                            <option value="Draft" @selected(old('status', $quotation->status) == 'Draft')>Draft</option>
                            <option value="Sent" @selected(old('status', $quotation->status) == 'Sent')>Sent</option>
                        </select>

                    </div>

                    <div class="form-group mb-0">
                        <label>Remark</label>
                        <textarea name="remark" rows="3" class="form-control">{{ old('remark', $quotation->remark) }}</textarea>
                    </div>

                </div>

                <div class="card-footer">

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> Update Quotation
                    </button>

                </div>

            </div>

        </div>

    </div>

</form>

<script id="products-data" type="application/json">
{!! $products->map(fn($p) => [
    'id' => $p->id,
    'name' => $p->product_name,
    'sku' => $p->sku,
    'price' => (float) $p->sell_price,
])->values()->toJson() !!}
</script>

<script id="services-data" type="application/json">
{!! $services->map(fn($s) => [
    'id' => $s->id,
    'name' => $s->name,
    'price' => (float) $s->price,
])->values()->toJson() !!}
</script>

<script id="existing-items-data" type="application/json">
{!! $quotation->details->map(fn($d) => [
    'item_type' => $d->item_type,
    'item_id' => $d->item_type === 'product' ? $d->product_id : $d->service_id,
    'description' => $d->description,
    'qty' => (float) $d->qty,
    'unit_price' => (float) $d->unit_price,
])->values()->toJson() !!}
</script>

@stop

@section('js')

<script>

(function () {

    const products = JSON.parse(document.getElementById('products-data').textContent);
    const services = JSON.parse(document.getElementById('services-data').textContent);
    const existingItems = JSON.parse(document.getElementById('existing-items-data').textContent);

    const itemsBody = document.getElementById('items-body');
    const noItemsMsg = document.getElementById('no-items-msg');
    let rowIndex = 0;

    function catalogOptions(list) {

        return list.map(function (entry) {
            return '<option value="' + entry.id + '" data-price="' + entry.price + '" data-name="' + entry.name.replace(/"/g, '&quot;') + '">' +
                entry.name + (entry.sku ? ' (' + entry.sku + ')' : '') +
                '</option>';
        }).join('');

    }

    function addRow(type, existing) {

        const idx = rowIndex++;
        const catalog = type === 'product' ? products : services;
        const label = type === 'product' ? 'Product' : 'Service';

        const row = document.createElement('tr');
        row.dataset.index = idx;
        row.dataset.type = type;

        row.innerHTML =
            '<td class="row-number text-center">' + (itemsBody.children.length + 1) + '</td>' +
            '<td><span class="badge badge-' + (type === 'product' ? 'primary' : 'info') + '">' + label + '</span>' +
            '<input type="hidden" name="items[' + idx + '][item_type]" value="' + type + '"></td>' +
            '<td>' +
                '<select class="form-control form-control-sm item-select" name="items[' + idx + '][' + type + '_id]" required>' +
                '<option value="">-- Select ' + label + ' --</option>' +
                catalogOptions(catalog) +
                '</select>' +
            '</td>' +
            '<td><input type="text" class="form-control form-control-sm item-description" name="items[' + idx + '][description]" placeholder="Optional override"></td>' +
            '<td><input type="number" step="1" min="1" value="1" class="form-control form-control-sm item-qty" name="items[' + idx + '][qty]" required></td>' +
            '<td><input type="number" step="0.01" min="0" value="0" class="form-control form-control-sm item-price" name="items[' + idx + '][unit_price]" required></td>' +
            '<td><input type="text" class="form-control form-control-sm item-subtotal" readonly value="0.00"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-xs btn-danger remove-row"><i class="fas fa-trash"></i></button></td>';

        itemsBody.appendChild(row);

        if (existing) {

            row.querySelector('.item-select').value = existing.item_id;
            row.querySelector('.item-description').value = existing.description || '';
            row.querySelector('.item-qty').value = existing.qty;
            row.querySelector('.item-price').value = existing.unit_price;

        }

        toggleEmptyMessage();
        recalculateAll();
    }

    function toggleEmptyMessage() {
        noItemsMsg.style.display = itemsBody.children.length === 0 ? 'block' : 'none';
    }

    function renumberRows() {
        Array.from(itemsBody.children).forEach(function (row, i) {
            row.querySelector('.row-number').textContent = i + 1;
        });
    }

    function calculateRow(row) {

        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const price = parseFloat(row.querySelector('.item-price').value) || 0;
        const subtotal = qty * price;

        row.querySelector('.item-subtotal').value = subtotal.toFixed(2);

        return subtotal;
    }

    function recalculateAll() {

        let subtotal = 0;

        Array.from(itemsBody.children).forEach(function (row) {
            subtotal += calculateRow(row);
        });

        document.getElementById('subtotal_display').value = subtotal.toFixed(2);

        const discountPercent = parseFloat(document.getElementById('discount_percent').value) || 0;
        const discountAmount = subtotal * (discountPercent / 100);

        const taxable = subtotal - discountAmount;

        const taxPercent = parseFloat(document.getElementById('tax_percent').value) || 0;
        const taxAmount = taxable * (taxPercent / 100);

        const grandTotal = taxable + taxAmount;

        document.getElementById('grand_total_display').value = grandTotal.toFixed(2);
    }

    document.getElementById('add-product-row').addEventListener('click', function () {
        addRow('product');
    });

    document.getElementById('add-service-row').addEventListener('click', function () {
        addRow('service');
    });

    itemsBody.addEventListener('change', function (e) {

        if (e.target.classList.contains('item-select')) {

            const row = e.target.closest('tr');
            const selected = e.target.options[e.target.selectedIndex];

            if (selected && selected.value) {
                row.querySelector('.item-price').value = parseFloat(selected.dataset.price || 0).toFixed(2);
            }

        }

        recalculateAll();
    });

    itemsBody.addEventListener('input', function (e) {

        if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-price')) {
            recalculateAll();
        }

    });

    itemsBody.addEventListener('click', function (e) {

        const btn = e.target.closest('.remove-row');

        if (btn) {
            btn.closest('tr').remove();
            renumberRows();
            toggleEmptyMessage();
            recalculateAll();
        }

    });

    document.getElementById('discount_percent').addEventListener('input', recalculateAll);
    document.getElementById('tax_percent').addEventListener('input', recalculateAll);

    document.getElementById('quotation-form').addEventListener('submit', function (e) {

        if (itemsBody.children.length === 0) {
            e.preventDefault();
            alert('Please add at least one product or service.');
        }

    });

    // Pre-populate rows from the existing quotation's items.
    existingItems.forEach(function (item) {
        addRow(item.item_type, item);
    });

    toggleEmptyMessage();

})();

</script>

@stop
