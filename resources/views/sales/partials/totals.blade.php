<div class="card card-primary">

    <div class="card-header">

        <h3 class="card-title">

            <i class="fas fa-calculator mr-2"></i>

            Sale Totals

        </h3>

    </div>

    <div class="card-body">

        <div class="form-group">

            <label>Subtotal</label>

            <input type="text"
                   class="form-control text-right"
                   id="subtotal_display"
                   value="{{ number_format(old('subtotal', $sale->subtotal ?? 0), 2, '.', '') }}"
                   readonly>

            <input type="hidden"
                   name="subtotal"
                   id="subtotal"
                   value="{{ old('subtotal', $sale->subtotal ?? 0) }}">

        </div>

        <div class="form-group">

            <label>Discount (%)</label>

            <input type="number"
                   class="form-control text-right"
                   name="discount_percent"
                   id="discount_percent"
                   value="{{ old('discount_percent', $sale->discount_percent ?? 0) }}"
                   min="0"
                   max="100"
                   step="0.01">

        </div>

        <div class="form-group">

            <label>Discount Amount</label>

            <input type="number"
                   class="form-control text-right"
                   name="discount_amount"
                   id="discount_amount"
                   value="{{ old('discount_amount', $sale->discount_amount ?? 0) }}"
                   min="0"
                   step="0.01"
                   readonly>

            <small class="form-text text-muted">
                Calculated automatically from Discount (%).
            </small>

        </div>

        <div class="form-group">

            <label>Tax (%)</label>

            <input type="number"
                   class="form-control text-right"
                   name="tax_percent"
                   id="tax_percent"
                   value="{{ old('tax_percent', $sale->tax_percent ?? 0) }}"
                   min="0"
                   max="100"
                   step="0.01">

        </div>

        <div class="form-group">

            <label>Tax Amount</label>

            <input type="number"
                   class="form-control text-right"
                   name="tax_amount"
                   id="tax_amount"
                   value="{{ old('tax_amount', $sale->tax_amount ?? 0) }}"
                   min="0"
                   step="0.01"
                   readonly>

            <small class="form-text text-muted">
                Calculated automatically from Tax (%).
            </small>

        </div>

        <hr>

        <div class="form-group mb-0">

            <label class="font-weight-bold">

                Grand Total

            </label>

            <input type="text"
                   class="form-control form-control-lg text-right font-weight-bold bg-warning"
                   id="grand_total_display"
                   value="{{ number_format(old('grand_total', $sale->grand_total ?? 0), 2, '.', '') }}"
                   readonly>

            <input type="hidden"
                   name="grand_total"
                   id="grand_total"
                   value="{{ old('grand_total', $sale->grand_total ?? 0) }}">

        </div>

    </div>

</div>