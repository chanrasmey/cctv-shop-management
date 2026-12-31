@push('js')
<script>

"use strict";

let itemIndex = 0;

//====================================================
// Initialize
//====================================================

$(document).ready(function () {

    initializeSelect2();

    bindEvents();

    renumberRows();

    calculateTotals();

    initializeExistingRows();

});

//====================================================
// Select2
//====================================================

function initializeSelect2()
{
    if (!$.fn.select2) {

        console.warn("Select2 is not loaded.");

        return;

    }

    $('#product_selector').select2({

        placeholder: 'Search SKU / Barcode / Product',

        allowClear: true,

        width: '100%'

    });

}

//====================================================
// Event Binding
//====================================================

function bindEvents()
{

    //--------------------------------------------------
    // Product Selection
    //--------------------------------------------------

    $('#product_selector').on('change', function () {

        const option = $(this).find('option:selected');

        if (!option.length || !option.val()) {

            return;

        }

        addProduct(option);

        $(this)
            .val(null)
            .trigger('change');

    });

    //--------------------------------------------------
    // Qty
    //--------------------------------------------------

    $(document).on('input', '.qty', function () {

        calculateRow($(this).closest('tr'));

    });

    //--------------------------------------------------
    // Price
    //--------------------------------------------------

    $(document).on('input', '.unit-price', function () {

        calculateRow($(this).closest('tr'));

    });

    //--------------------------------------------------
    // Line Discount
    //--------------------------------------------------

    $(document).on('input', '.discount-percent', function () {

        calculateRow($(this).closest('tr'));

    });

    //--------------------------------------------------
    // Remove Row
    //--------------------------------------------------

    $(document).on('click', '.btn-remove-item', function () {

        $(this)
            .closest('tr')
            .remove();

        renumberRows();

        toggleEmptyRow();

        calculateTotals();

    });

    //--------------------------------------------------
    // Invoice Discount
    //--------------------------------------------------

    $('#discount_percent,#discount_amount')
        .on('input', calculateTotals);

    //--------------------------------------------------
    // Tax
    //--------------------------------------------------

    $('#tax_percent,#tax_amount')
        .on('input', calculateTotals);

    //--------------------------------------------------
    // Payment
    //--------------------------------------------------

    $('#paid_amount')
        .on('input', calculatePayment);

}

//====================================================
// Add Product
//====================================================

function addProduct(option)
{
    const productId = String(option.data('id'));

    //--------------------------------------------------
    // Merge duplicate products
    //--------------------------------------------------

    let existingRow = null;

    $('#sale-items-body tr')
        .not('#empty-row')
        .each(function () {

            const currentId = String(
                $(this).find('.product-id').val()
            );

            if (currentId === productId) {

                existingRow = $(this);

                return false;

            }

        });

    if (existingRow) {

        const qtyInput = existingRow.find('.qty');

        qtyInput.val(
            parseInt(qtyInput.val() || 1, 10) + 1
        );

        calculateRow(existingRow);

        return;
    }

    //--------------------------------------------------
    // Hide Empty Row
    //--------------------------------------------------

    $('#empty-row').hide();

    //--------------------------------------------------
    // Clone Template
    //--------------------------------------------------

    const template = document
        .getElementById('sale-item-template')
        .content
        .cloneNode(true);

    const row = $(template).find('tr');

    //--------------------------------------------------
    // Product Information
    //--------------------------------------------------

    row.find('.sku')
        .text(option.data('sku'));

    row.find('.product-name')
        .text(option.data('name'));

    row.find('.barcode')
        .text(option.data('barcode'));

    row.find('.unit')
        .text(option.data('unit'));

    row.find('.stock')
        .text(option.data('stock'));

    //--------------------------------------------------
    // Hidden Values
    //--------------------------------------------------

    row.find('.product-id')
        .val(productId);

    row.find('.qty')
        .val(1);

    row.find('.unit-price')
        .val(
            parseFloat(option.data('price') || 0)
                .toFixed(2)
        );

    row.find('.discount-percent')
        .val(0);

    row.find('.discount-amount')
        .val(0);

    row.find('.subtotal')
        .val("0.00");

    //--------------------------------------------------
    // Append
    //--------------------------------------------------

    $('#sale-items-body').append(row);

    renumberRows();

    updateInputNames();

    calculateRow(
        $('#sale-items-body tr:last')
    );

}

//====================================================
// Renumber Rows
//====================================================

function renumberRows()
{
    let number = 1;

    $('#sale-items-body tr')
        .not('#empty-row')
        .each(function () {

            $(this)
                .find('.row-number')
                .text(number++);

        });

    itemIndex = number - 1;

    updateInputNames();

}

//====================================================
// Laravel Input Names
//====================================================

function updateInputNames()
{
    $('#sale-items-body tr')
        .not('#empty-row')
        .each(function (index) {

            $(this)
                .find('.product-id')
                .attr(
                    'name',
                    `items[${index}][product_id]`
                );

            $(this)
                .find('.qty')
                .attr(
                    'name',
                    `items[${index}][qty]`
                );

            $(this)
                .find('.unit-price')
                .attr(
                    'name',
                    `items[${index}][unit_price]`
                );

            $(this)
                .find('.discount-percent')
                .attr(
                    'name',
                    `items[${index}][discount_percent]`
                );

            $(this)
                .find('.discount-amount')
                .attr(
                    'name',
                    `items[${index}][discount_amount]`
                );

        });

}

//====================================================
// Empty Row
//====================================================

function toggleEmptyRow()
{
    const hasRows =
        $('#sale-items-body tr')
            .not('#empty-row')
            .length > 0;

    $('#empty-row')
        .toggle(!hasRows);

}

//====================================================
// Calculate One Row
//====================================================

function calculateRow(row)
{
    let qty = parseInt(row.find('.qty').val(), 10);

    if (isNaN(qty) || qty < 1) {
        qty = 1;
    }

    row.find('.qty').val(qty);

    let price = parseFloat(row.find('.unit-price').val());

    if (isNaN(price) || price < 0) {
        price = 0;
    }

    row.find('.unit-price').val(price.toFixed(2));

    let discountPercent = parseFloat(
        row.find('.discount-percent').val()
    );

    if (isNaN(discountPercent) || discountPercent < 0) {
        discountPercent = 0;
    }

    if (discountPercent > 100) {
        discountPercent = 100;
    }

    row.find('.discount-percent')
        .val(discountPercent.toFixed(2));

    const gross = qty * price;

    const discountAmount =
        gross * (discountPercent / 100);

    const subtotal =
        gross - discountAmount;

    row.find('.discount-amount')
        .val(discountAmount.toFixed(2));

    row.find('.subtotal')
        .val(subtotal.toFixed(2));

    calculateTotals();
}

//====================================================
// Calculate Invoice Totals
//====================================================

function calculateTotals()
{
    let subtotal = 0;

    $('#sale-items-body tr')
        .not('#empty-row')
        .each(function () {

            subtotal +=
                parseFloat(
                    $(this)
                        .find('.subtotal')
                        .val()
                ) || 0;

        });

    subtotal = Number(subtotal.toFixed(2));

    $('#subtotal')
        .val(subtotal.toFixed(2));

    $('#subtotal_display')
        .val(subtotal.toFixed(2));

    //--------------------------------------------------
    // Invoice Discount
    //--------------------------------------------------

    let discountPercent =
        parseFloat($('#discount_percent').val()) || 0;

    if (discountPercent < 0) {
        discountPercent = 0;
    }

    if (discountPercent > 100) {
        discountPercent = 100;
    }

    $('#discount_percent')
        .val(discountPercent.toFixed(2));

    const discountAmount =
        subtotal * discountPercent / 100;

    $('#discount_amount')
        .val(discountAmount.toFixed(2));

    //--------------------------------------------------
    // After Discount
    //--------------------------------------------------

    const afterDiscount =
        subtotal - discountAmount;

    //--------------------------------------------------
    // Tax
    //--------------------------------------------------

    let taxPercent =
        parseFloat($('#tax_percent').val()) || 0;

    if (taxPercent < 0) {
        taxPercent = 0;
    }

    const taxAmount =
        afterDiscount * taxPercent / 100;

    $('#tax_amount')
        .val(taxAmount.toFixed(2));

    //--------------------------------------------------
    // Grand Total
    //--------------------------------------------------

    const grandTotal =
        afterDiscount + taxAmount;

    $('#grand_total')
        .val(grandTotal.toFixed(2));

    $('#grand_total_display')
        .val(grandTotal.toFixed(2));

    calculatePayment();
}

//====================================================
// Payment
//====================================================

function calculatePayment()
{
    const grandTotal =
        parseFloat($('#grand_total').val()) || 0;

    const paid =
        parseFloat($('#paid_amount').val()) || 0;

    const balance =
        Math.max(grandTotal - paid, 0);

    const change =
        Math.max(paid - grandTotal, 0);

    $('#balance')
        .val(balance.toFixed(2));

    $('#balance_display')
        .val(balance.toFixed(2));

    $('#change_amount')
        .val(change.toFixed(2));

    $('#change_display')
        .val(change.toFixed(2));
}

//====================================================
// Validate Before Submit
//====================================================

$('#sale-form').on('submit', function (e) {

    const rows = $('#sale-items-body tr').not('#empty-row');

    if (rows.length === 0) {

        e.preventDefault();

        Swal.fire({
            icon: 'warning',
            title: 'No Items',
            text: 'Please add at least one product.'
        });

        return false;
    }

    let valid = true;

    rows.each(function () {

        const qty =
            parseInt($(this).find('.qty').val(), 10) || 0;

        const stock =
            parseFloat($(this).find('.stock').text()) || 0;

        if (qty < 1) {

            valid = false;

            Swal.fire({
                icon: 'warning',
                title: 'Invalid Quantity',
                text: 'Quantity must be at least 1.'
            });

            return false;
        }

        if (qty > stock) {

            valid = false;

            Swal.fire({
                icon: 'warning',
                title: 'Insufficient Stock',
                text: 'Requested quantity exceeds available stock.'
            });

            return false;
        }

    });

    if (!valid) {

        e.preventDefault();

        return false;

    }

});

//====================================================
// Existing Rows (Edit)
//====================================================

function initializeExistingRows()
{
    $('#sale-items-body tr')
        .not('#empty-row')
        .each(function () {

            calculateRow($(this));

        });

    toggleEmptyRow();
}

</script>
@endpush