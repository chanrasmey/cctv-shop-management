{{-- ==========================================================
| Sales Items
| Shared by:
| - resources/views/sales/create.blade.php
| - resources/views/sales/edit.blade.php
========================================================== --}}

<div class="card card-outline card-success">

    <div class="card-header">

        <h3 class="card-title">

            <i class="fas fa-shopping-cart mr-2"></i>

            Sale Items

        </h3>

    </div>

    <div class="card-body">

        <div class="row mb-3">

            <div class="col-md-12">

                <label for="product_selector">

                    Search Product

                </label>

                <select
                    id="product_selector"
                    class="form-control select2"
                    style="width:100%;">

                    <option value="">

                        -- Search Product --

                    </option>

                    @foreach($products as $product)

                        <option
                            value="{{ $product->id }}"
                            data-id="{{ $product->id }}"
                            data-sku="{{ $product->sku }}"
                            data-name="{{ $product->product_name }}"
                            data-barcode="{{ $product->barcode }}"
                            data-unit="{{ optional($product->unit)->name }}"
                            data-stock="{{ $product->stock }}"
                            data-price="{{ $product->sell_price }}">

                            {{ $product->sku }}
                            |
                            {{ $product->product_name }}
                            |
                            Stock :
                            {{ number_format($product->stock,2) }}

                        </option>

                    @endforeach

                </select>

            </div>

        </div>

        <div class="table-responsive">

            <table
                id="sale-items-table"
                class="table table-bordered table-striped table-hover">

                <thead class="thead-light">

                    <tr>

                        <th width="45">#</th>

                        <th width="120">SKU</th>

                        <th>Product</th>

                        <th width="150">Barcode</th>

                        <th width="80">Unit</th>

                        <th width="90" class="text-center">Stock</th>

                        <th width="90">Qty</th>

                        <th width="130">Unit Price</th>

                        <th width="90">Disc %</th>

                        <th width="140">Line Total</th>

                        <th width="60">Action</th>

                    </tr>

                </thead>

                <tbody id="sale-items-body">

                @if(isset($sale))

                    @foreach($sale->details as $index => $detail)

                        <tr>

                            <td class="row-number text-center">

                                {{ $loop->iteration }}

                            </td>

                            <td class="sku">

                                {{ $detail->product->sku }}

                            </td>

                            <td class="product-name">

                                <strong>

                                    {{ $detail->product->product_name }}

                                </strong>

                            </td>

                            <td class="barcode">

                                {{ $detail->product->barcode }}

                            </td>

                            <td class="unit">

                                {{ optional($detail->product->unit)->name }}

                            </td>

                            <td class="stock text-center">

                                {{ number_format($detail->product->stock + $detail->qty,2,'.','') }}

                            </td>

                            <td>

                                <input
                                    type="number"
                                    class="form-control qty text-center"
                                    min="1"
                                    step="1"
                                    name="items[{{ $index }}][qty]"
                                    value="{{ old("items.$index.qty", $detail->qty) }}">

                                <input
                                    type="hidden"
                                    class="product-id"
                                    name="items[{{ $index }}][product_id]"
                                    value="{{ $detail->product_id }}">

                            </td>

                            <td>

                                <input
                                    type="number"
                                    class="form-control unit-price text-right"
                                    min="0"
                                    step="0.01"
                                    name="items[{{ $index }}][unit_price]"
                                    value="{{ old("items.$index.unit_price", $detail->unit_price) }}">

                            </td>

                            <td>

                                <input
                                    type="number"
                                    class="form-control discount-percent text-right"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    name="items[{{ $index }}][discount_percent]"
                                    value="{{ old("items.$index.discount_percent", $detail->discount_percent) }}">

                                <input
                                    type="hidden"
                                    class="discount-amount"
                                    name="items[{{ $index }}][discount_amount]"
                                    value="{{ old("items.$index.discount_amount", $detail->discount_amount) }}">

                            </td>

                            <td>

                                <input
                                    type="text"
                                    class="form-control subtotal text-right"
                                    value="{{ number_format($detail->subtotal,2,'.','') }}"
                                    readonly>

                            </td>

                            <td class="text-center">

                                <button
                                    type="button"
                                    class="btn btn-danger btn-sm btn-remove-item">

                                    <i class="fas fa-trash"></i>

                                </button>

                            </td>

                        </tr>

                    @endforeach
                @endif

                    <tr id="empty-row"
                        @if(isset($sale) && $sale->details->count())
                            style="display:none;"
                        @endif>

                        <td colspan="11"
                            class="text-center text-muted py-4">

                            <i class="fas fa-shopping-cart fa-2x mb-2"></i>

                            <br>

                            No sale items added.

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </div>

</div>

{{-- ==========================================================
| Template Row
| Used by JavaScript when adding new items.
========================================================== --}}

<template id="sale-item-template">

    <tr>

        <td class="row-number text-center"></td>

        <td class="sku"></td>

        <td class="product-name"></td>

        <td class="barcode"></td>

        <td class="unit text-center"></td>

        <td class="stock text-center"></td>

        <td>

            <input
                type="number"
                class="form-control qty text-center"
                min="1"
                step="1"
                value="1">

            <input
                type="hidden"
                class="product-id">

        </td>

        <td>

            <input
                type="number"
                class="form-control unit-price text-right"
                min="0"
                step="0.01"
                value="0.00">

        </td>

        <td>

            <input
                type="number"
                class="form-control discount-percent text-right"
                min="0"
                max="100"
                step="0.01"
                value="0">

            <input
                type="hidden"
                class="discount-amount"
                value="0">

        </td>

        <td>

            <input
                type="text"
                class="form-control subtotal text-right"
                value="0.00"
                readonly>

        </td>

        <td class="text-center">

            <button
                type="button"
                class="btn btn-danger btn-sm btn-remove-item">

                <i class="fas fa-trash"></i>

            </button>

        </td>

    </tr>

</template>


@push('css')
<style>

/* Wide enough that nothing is squeezed; the wrapper scrolls on small screens. */
#sale-items-table{
    min-width:1100px;
    table-layout:auto;
}

#sale-items-table th,
#sale-items-table td{
    vertical-align:middle;
}

#sale-items-table th:nth-child(1){ width:45px;  }   /* #          */
#sale-items-table th:nth-child(2){ width:110px; }   /* SKU        */
#sale-items-table th:nth-child(3){ min-width:240px; } /* Product  */
#sale-items-table th:nth-child(4){ width:130px; }   /* Barcode    */
#sale-items-table th:nth-child(5){ width:70px;  }   /* Unit       */
#sale-items-table th:nth-child(6){ width:90px;  }   /* Stock      */
#sale-items-table th:nth-child(7){ width:110px; }   /* Qty        */
#sale-items-table th:nth-child(8){ width:140px; }   /* Unit Price */
#sale-items-table th:nth-child(9){ width:100px; }   /* Disc %     */
#sale-items-table th:nth-child(10){ width:150px; }  /* Line Total */
#sale-items-table th:nth-child(11){ width:70px; }   /* Action     */

#sale-items-table input.form-control{
    width:100%;
    min-width:0;
}

#sale-items-table .subtotal{
    text-align:right;
    font-weight:bold;
}

</style>
@endpush
