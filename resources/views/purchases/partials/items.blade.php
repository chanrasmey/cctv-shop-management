@php
    $isEdit = isset($purchase);
    $oldQtys = old('qty');
    $rows = [];
    $defaultItemType = (! $isEdit && $products->isEmpty()) ? 'new' : 'existing';

    if (is_array($oldQtys)) {
        foreach ($oldQtys as $index => $qty) {
            $rows[] = [
                'item_type' => old('item_type.'.$index, 'existing'),
                'product_id' => old('product_id.'.$index, ''),
                'new_product_name' => old('new_product_name.'.$index, ''),
                'new_sku' => old('new_sku.'.$index, ''),
                'new_category_id' => old('new_category_id.'.$index, ''),
                'new_brand_id' => old('new_brand_id.'.$index, ''),
                'new_unit_id' => old('new_unit_id.'.$index, ''),
                'new_sell_price' => old('new_sell_price.'.$index, '0'),
                'new_minimum_stock' => old('new_minimum_stock.'.$index, '0'),
                'new_barcode' => old('new_barcode.'.$index, ''),
                'new_serial_number' => old('new_serial_number.'.$index, ''),
                'qty' => $qty,
                'unit_cost' => old('unit_cost.'.$index, 0),
                'discount_percent' => old('discount_percent_item.'.$index, 0),
                'discount_amount' => old('discount_amount_item.'.$index, 0),
                'subtotal' => old('subtotal_item.'.$index, 0),
            ];
        }
    } elseif ($isEdit) {
        foreach ($purchase->details as $detail) {
            $rows[] = [
                'item_type' => 'existing',
                'product_id' => $detail->product_id,
                'new_product_name' => '',
                'new_sku' => '',
                'new_category_id' => '',
                'new_brand_id' => '',
                'new_unit_id' => '',
                'new_sell_price' => '0',
                'new_minimum_stock' => '0',
                'new_barcode' => '',
                'new_serial_number' => '',
                'qty' => $detail->qty,
                'unit_cost' => $detail->unit_cost,
                'discount_percent' => $detail->discount_percent,
                'discount_amount' => $detail->discount_amount,
                'subtotal' => $detail->subtotal,
            ];
        }
    }

    if (count($rows) === 0) {
        $rows[] = [
            'item_type' => $defaultItemType,
            'product_id' => '',
            'new_product_name' => '',
            'new_sku' => '',
            'new_category_id' => $categories->first()?->id ?? '',
            'new_brand_id' => $brands->first()?->id ?? '',
            'new_unit_id' => $units->first()?->id ?? '',
            'new_sell_price' => '0',
            'new_minimum_stock' => '0',
            'new_barcode' => '',
            'new_serial_number' => '',
            'qty' => 1,
            'unit_cost' => 0,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'subtotal' => 0,
        ];
    }
@endphp

<div class="card">

    <div class="card-header bg-success d-flex align-items-center">

        <h3 class="card-title mb-0">
            <i class="fas fa-box"></i>
            Purchase Items
        </h3>

        <div class="card-tools ml-auto">

            <button
                type="button"
                class="btn btn-primary btn-sm mr-1"
                id="btnAddNewProductRow">

                <i class="fas fa-plus-circle"></i>

                Add New Product

            </button>

            <button
                type="button"
                class="btn btn-light btn-sm"
                id="btnAddRow">

                <i class="fas fa-plus"></i>

                Add Existing Product

            </button>

        </div>

    </div>

    <div class="card-body p-0">

        <div class="table-responsive">

            <table class="table table-bordered table-hover mb-0" id="purchaseTable">

                <thead>

                <tr>

                    <th width="40">#</th>

                    <th width="120">SKU</th>

                    <th style="min-width: 340px;">Product / New Product Entry</th>

                    <th width="85">Stock</th>

                    <th width="90">Qty</th>

                    <th width="115">Unit Cost</th>

                    <th width="90">Disc %</th>

                    <th width="105">Disc Amt</th>

                    <th width="125">Subtotal</th>

                    <th width="55"></th>

                </tr>

                </thead>

                <tbody id="purchaseItems">

                @foreach($rows as $row)
                    @php
                        $isNew = ($row['item_type'] ?? 'existing') === 'new';
                        $selectedProduct = ! $isNew ? $products->firstWhere('id', (int) $row['product_id']) : null;
                    @endphp

                    <tr class="purchase-item-row">

                        <td class="row-number text-center align-middle">
                            {{ $loop->iteration }}
                            <input type="hidden" name="item_type[]" class="item-type-input" value="{{ $isNew ? 'new' : 'existing' }}">
                        </td>

                        <td class="align-middle">

                            <input
                                type="text"
                                class="form-control form-control-sm sku"
                                value="{{ $isNew ? ($row['new_sku'] ?: 'Auto') : $selectedProduct?->sku }}"
                                readonly>

                        </td>

                        <td class="align-middle">

                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge {{ $isNew ? 'badge-primary' : 'badge-secondary' }} mode-badge">
                                    {{ $isNew ? 'New Product (Auto-Created)' : 'Existing Product' }}
                                </span>
                                <button type="button" class="btn btn-link btn-xs p-0 btnToggleMode">
                                    {{ $isNew ? 'Select existing instead' : '+ Create new product' }}
                                </button>
                            </div>

                            <div class="existing-product-box" style="{{ $isNew ? 'display:none;' : '' }}">
                                <select
                                    name="product_id[]"
                                    class="form-control form-control-sm product-select"
                                    {{ $isNew ? '' : 'required' }}>

                                    <option value="">Select Product</option>

                                    @foreach($products as $product)

                                        <option
                                            value="{{ $product->id }}"
                                            data-sku="{{ $product->sku }}"
                                            data-stock="{{ $product->stock }}"
                                            data-price="{{ $product->buy_price }}"
                                            {{ (string) $row['product_id'] === (string) $product->id ? 'selected' : '' }}>

                                            {{ $product->product_name }} ({{ $product->sku }})

                                        </option>

                                    @endforeach

                                </select>
                            </div>

                            <div class="new-product-box border rounded p-2 bg-light" style="{{ $isNew ? '' : 'display:none;' }}">
                                <div class="form-row mb-1">
                                    <div class="col-md-5 mb-1">
                                        <input
                                            type="text"
                                            name="new_product_name[]"
                                            class="form-control form-control-sm new-product-name"
                                            placeholder="Product Name *"
                                            value="{{ $row['new_product_name'] }}"
                                            {{ $isNew ? 'required' : '' }}>
                                    </div>
                                    <div class="col-md-4 mb-1">
                                        <input
                                            type="text"
                                            name="new_sku[]"
                                            class="form-control form-control-sm new-sku"
                                            placeholder="SKU (auto if blank)"
                                            value="{{ $row['new_sku'] }}">
                                    </div>
                                    <div class="col-md-3 mb-1">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="new_sell_price[]"
                                            class="form-control form-control-sm new-sell-price"
                                            placeholder="Sell Price *"
                                            value="{{ $row['new_sell_price'] }}"
                                            {{ $isNew ? 'required' : '' }}>
                                    </div>
                                </div>
                                <div class="form-row mb-1">
                                    <div class="col-md-4 mb-1">
                                        <select
                                            name="new_category_id[]"
                                            class="form-control form-control-sm new-category-id"
                                            {{ $isNew ? 'required' : '' }}>
                                            <option value="">Category *</option>
                                            @foreach($categories as $category)
                                                <option value="{{ $category->id }}" {{ (string) $row['new_category_id'] === (string) $category->id ? 'selected' : '' }}>
                                                    {{ $category->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-1">
                                        <select
                                            name="new_brand_id[]"
                                            class="form-control form-control-sm new-brand-id"
                                            {{ $isNew ? 'required' : '' }}>
                                            <option value="">Brand *</option>
                                            @foreach($brands as $brand)
                                                <option value="{{ $brand->id }}" {{ (string) $row['new_brand_id'] === (string) $brand->id ? 'selected' : '' }}>
                                                    {{ $brand->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-1">
                                        <select
                                            name="new_unit_id[]"
                                            class="form-control form-control-sm new-unit-id"
                                            {{ $isNew ? 'required' : '' }}>
                                            <option value="">Unit *</option>
                                            @foreach($units as $unit)
                                                <option value="{{ $unit->id }}" {{ (string) $row['new_unit_id'] === (string) $unit->id ? 'selected' : '' }}>
                                                    {{ $unit->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-4">
                                        <input
                                            type="number"
                                            min="0"
                                            name="new_minimum_stock[]"
                                            class="form-control form-control-sm new-minimum-stock"
                                            placeholder="Min Stock"
                                            value="{{ $row['new_minimum_stock'] }}">
                                    </div>
                                    <div class="col-md-4">
                                        <input
                                            type="text"
                                            name="new_barcode[]"
                                            class="form-control form-control-sm new-barcode"
                                            placeholder="Barcode"
                                            value="{{ $row['new_barcode'] }}">
                                    </div>
                                    <div class="col-md-4">
                                        <input
                                            type="text"
                                            name="new_serial_number[]"
                                            class="form-control form-control-sm new-serial-number"
                                            placeholder="Serial No"
                                            value="{{ $row['new_serial_number'] }}">
                                    </div>
                                </div>
                            </div>

                        </td>

                        <td class="align-middle">

                            <input
                                class="form-control form-control-sm current-stock text-center"
                                value="{{ $isNew ? 'New' : $selectedProduct?->stock }}"
                                readonly>

                        </td>

                        <td class="align-middle">

                            <input
                                type="number"
                                name="qty[]"
                                class="form-control form-control-sm qty text-end"
                                value="{{ $row['qty'] }}"
                                min="1">

                        </td>

                        <td class="align-middle">

                            <input
                                type="number"
                                name="unit_cost[]"
                                class="form-control form-control-sm unit-cost text-end"
                                value="{{ $row['unit_cost'] }}"
                                min="0"
                                step="0.01">

                        </td>

                        <td class="align-middle">

                            <input
                                type="number"
                                name="discount_percent_item[]"
                                class="form-control form-control-sm discount-percent text-end"
                                value="{{ $row['discount_percent'] }}"
                                min="0"
                                max="100"
                                step="0.01">

                        </td>

                        <td class="align-middle">

                            <input
                                type="number"
                                name="discount_amount_item[]"
                                class="form-control form-control-sm discount-amount text-end"
                                value="{{ $row['discount_amount'] }}"
                                min="0"
                                step="0.01">

                        </td>

                        <td class="align-middle">

                            <input
                                type="number"
                                name="subtotal_item[]"
                                class="form-control form-control-sm subtotal text-end"
                                value="{{ $row['subtotal'] }}"
                                readonly>

                        </td>

                        <td class="text-center align-middle">

                            <button
                                type="button"
                                class="btn btn-danger btn-sm btnRemoveRow">

                                <i class="fas fa-trash"></i>

                            </button>

                        </td>

                    </tr>
                @endforeach

                </tbody>

            </table>

        </div>

    </div>

</div>
