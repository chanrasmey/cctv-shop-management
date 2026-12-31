<script>

document.addEventListener('DOMContentLoaded', function () {

    const tableBody = document.getElementById('purchaseItems');
    const addButton = document.getElementById('btnAddRow');
    const addNewProductButton = document.getElementById('btnAddNewProductRow');

    function renumberRows() {
        tableBody.querySelectorAll('tr.purchase-item-row').forEach((row, index) => {
            const cell = row.querySelector('.row-number');
            const hiddenType = row.querySelector('.item-type-input');
            const currentVal = hiddenType ? hiddenType.value : 'existing';
            cell.innerHTML = (index + 1) +
                `<input type="hidden" name="item_type[]" class="item-type-input" value="${currentVal}">`;
        });
    }

    function setRowMode(row, mode) {
        const isNew = mode === 'new';
        const typeInput = row.querySelector('.item-type-input');
        const existingBox = row.querySelector('.existing-product-box');
        const newBox = row.querySelector('.new-product-box');
        const badge = row.querySelector('.mode-badge');
        const toggleBtn = row.querySelector('.btnToggleMode');
        const select = row.querySelector('.product-select');
        const skuDisplay = row.querySelector('.sku');
        const stockDisplay = row.querySelector('.current-stock');

        if (typeInput) {
            typeInput.value = isNew ? 'new' : 'existing';
        }

        existingBox.style.display = isNew ? 'none' : '';
        newBox.style.display = isNew ? '' : 'none';

        if (isNew) {
            badge.className = 'badge badge-primary mode-badge';
            badge.innerText = 'New Product (Auto-Created)';
            toggleBtn.innerText = 'Select existing instead';
            select.removeAttribute('required');
            select.value = '';
            const customSku = row.querySelector('.new-sku').value.trim();
            skuDisplay.value = customSku !== '' ? customSku : 'Auto';
            stockDisplay.value = 'New';
        } else {
            badge.className = 'badge badge-secondary mode-badge';
            badge.innerText = 'Existing Product';
            toggleBtn.innerText = '+ Create new product';
            select.setAttribute('required', 'required');
            const option = select.options[select.selectedIndex];
            skuDisplay.value = option && option.dataset.sku ? option.dataset.sku : '';
            stockDisplay.value = option && option.dataset.stock ? option.dataset.stock : '';
        }

        row.querySelectorAll('.new-product-name, .new-category-id, .new-brand-id, .new-unit-id, .new-sell-price')
            .forEach(el => {
                if (isNew) {
                    el.setAttribute('required', 'required');
                } else {
                    el.removeAttribute('required');
                }
            });
    }

    function calculateRow(row) {
        const qty = parseFloat(row.querySelector('.qty').value) || 0;
        const cost = parseFloat(row.querySelector('.unit-cost').value) || 0;
        const discountPercent = parseFloat(row.querySelector('.discount-percent').value) || 0;
        const discountAmount = parseFloat(row.querySelector('.discount-amount').value) || 0;

        let total = qty * cost;
        total -= (total * discountPercent / 100);
        total -= discountAmount;

        if (total < 0) {
            total = 0;
        }

        row.querySelector('.subtotal').value = total.toFixed(2);
        calculateSummary();
    }

    function calculateSummary() {
        let subtotal = 0;

        document.querySelectorAll('.subtotal').forEach(item => {
            subtotal += parseFloat(item.value) || 0;
        });

        document.getElementById('subtotal').value = subtotal.toFixed(2);

        const discountPercent = parseFloat(document.getElementById('discount_percent').value) || 0;
        const discountAmount = parseFloat(document.getElementById('discount_amount').value) || 0;
        const taxPercent = parseFloat(document.getElementById('tax_percent').value) || 0;

        const invoiceDiscount = (subtotal * discountPercent / 100) + discountAmount;
        let afterDiscount = subtotal - invoiceDiscount;
        if (afterDiscount < 0) {
            afterDiscount = 0;
        }

        const taxAmount = afterDiscount * taxPercent / 100;
        document.getElementById('tax_amount').value = taxAmount.toFixed(2);

        const grandTotal = afterDiscount + taxAmount;
        document.getElementById('grand_total').value = grandTotal.toFixed(2);

        const paid = parseFloat(document.getElementById('paid_amount').value) || 0;
        const balance = grandTotal - paid;
        document.getElementById('balance').value = balance.toFixed(2);
    }

    function bindRow(row) {
        const select = row.querySelector('.product-select');
        select.addEventListener('change', function () {
            const option = this.options[this.selectedIndex];
            row.querySelector('.sku').value = option.dataset.sku || '';
            row.querySelector('.current-stock').value = option.dataset.stock || '';
            row.querySelector('.unit-cost').value = option.dataset.price || 0;
            calculateRow(row);
        });

        const newSkuInput = row.querySelector('.new-sku');
        if (newSkuInput) {
            newSkuInput.addEventListener('input', function () {
                if (row.querySelector('.item-type-input').value === 'new') {
                    row.querySelector('.sku').value = this.value.trim() !== '' ? this.value.trim() : 'Auto';
                }
            });
        }

        row.querySelector('.btnToggleMode').addEventListener('click', function () {
            const currentMode = row.querySelector('.item-type-input').value;
            setRowMode(row, currentMode === 'new' ? 'existing' : 'new');
        });

        row.querySelectorAll('.qty, .unit-cost, .discount-percent, .discount-amount').forEach(input => {
            input.addEventListener('input', function () {
                calculateRow(row);
            });
        });

        row.querySelector('.btnRemoveRow').addEventListener('click', function () {
            if (tableBody.querySelectorAll('tr.purchase-item-row').length === 1) {
                alert('At least one item is required.');
                return;
            }
            row.remove();
            renumberRows();
            calculateSummary();
        });
    }

    function appendClonedRow(mode) {
        const template = tableBody.querySelector('tr.purchase-item-row');
        const row = template.cloneNode(true);

        row.querySelectorAll('input').forEach(input => {
            if (input.classList.contains('qty')) {
                input.value = 1;
            } else if (input.classList.contains('new-minimum-stock') || input.classList.contains('new-sell-price')) {
                input.value = 0;
            } else if (input.classList.contains('item-type-input')) {
                input.value = mode;
            } else {
                input.value = '';
            }
        });

        row.querySelector('.unit-cost').value = 0;
        row.querySelector('.discount-percent').value = 0;
        row.querySelector('.discount-amount').value = 0;
        row.querySelector('.subtotal').value = 0;
        row.querySelector('.product-select').selectedIndex = 0;

        tableBody.appendChild(row);
        renumberRows();
        bindRow(row);
        setRowMode(row, mode);
        calculateRow(row);
    }

    tableBody.querySelectorAll('tr.purchase-item-row').forEach(row => {
        bindRow(row);
        setRowMode(row, row.querySelector('.item-type-input').value);
        calculateRow(row);
    });

    if (addButton) {
        addButton.addEventListener('click', () => appendClonedRow('existing'));
    }

    if (addNewProductButton) {
        addNewProductButton.addEventListener('click', () => appendClonedRow('new'));
    }

    document.getElementById('discount_percent').addEventListener('input', calculateSummary);
    document.getElementById('discount_amount').addEventListener('input', calculateSummary);
    document.getElementById('tax_percent').addEventListener('input', calculateSummary);
    document.getElementById('paid_amount').addEventListener('input', calculateSummary);

    calculateSummary();

});

</script>
