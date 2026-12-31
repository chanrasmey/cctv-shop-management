<?php

namespace App\Services\Sales;

use App\Models\Product;
use App\Models\Sale;
use App\Services\Inventory\StockService;
use App\Services\Shared\NumberGeneratorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class SaleService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Generate the next sale number.
     */
    public function generateSaleNumber(): string
    {
        return NumberGeneratorService::generate(
            'SAL',
            Sale::class,
            'sale_no'
        );
    }

    /**
     * Generate the next invoice number.
     */
    public function generateInvoiceNumber(): string
    {
        return NumberGeneratorService::generate(
            'INV',
            Sale::class,
            'invoice_no'
        );
    }

    /**
     * Store a new sale.
     *
     * @param  array<string,mixed>  $data
     *
     * @throws Throwable
     */
    public function store(array $data): Sale
    {
        return DB::transaction(function () use ($data): Sale {

            $this->validateSale($data);

            $totals = $this->calculateTotals($data);

            $sale = Sale::create([
                'sale_no' => $this->generateSaleNumber(),

                'invoice_no' => $data['invoice_no']
                    ?? $this->generateInvoiceNumber(),

                'sale_date' => $data['sale_date'],

                'customer_id' => $data['customer_id'] ?? null,

                'subtotal' => $totals['subtotal'],

                'discount_percent' => $totals['discount_percent'],

                'discount_amount' => $totals['discount_amount'],

                'tax_percent' => $totals['tax_percent'],

                'tax_amount' => $totals['tax_amount'],

                'grand_total' => $totals['grand_total'],

                'paid_amount' => $totals['paid_amount'],

                'balance' => $totals['balance'],

                'change_amount' => $totals['change_amount'],

                'status' => $data['status'] ?? 'Draft',

                'payment_method' => $data['payment_method'] ?? 'Cash',

                'remark' => $data['remark'] ?? null,

                'created_by' => Auth::id(),
            ]);

            $this->createSaleDetails(
                $sale,
                $data
            );

            return $sale->fresh([
                'customer',
                'details.product.unit',
                'creator',
            ]);
        });
    }

    /**
     * Backward-compatible alias.
     *
     * @param  array<string,mixed>  $data
     */
    public function create(array $data): Sale
    {
        return $this->store($data);
    }

    /**
     * Update an existing sale.
     *
     * @param  array<string,mixed>  $data
     *
     * @throws Throwable
     */
    public function update(
        Sale $sale,
        array $data
    ): Sale {
        return DB::transaction(function () use (
            $sale,
            $data
        ): Sale {

            $sale->load([
                'details.product',
            ]);

            $this->validateEditable($sale);

            /*
             * Restore stock consumed by the old completed sale.
             */
            if ($sale->isCompleted()) {

                foreach ($sale->details as $detail) {

                    $product = Product::lockForUpdate()
                        ->findOrFail(
                            $detail->product_id
                        );

                    $this->stockService->saleReturn(
                        product: $product,
                        quantity: (float) $detail->qty,
                        referenceNo: $sale->sale_no,
                        referenceId: $sale->id,
                        unitCost: (float) $detail->unit_cost,
                        remark: 'Sale Update Rollback'
                    );
                }
            }

            /*
             * Validate the replacement items after the old
             * stock has been restored.
             */
            $this->validateSale($data);

            /*
             * Recalculate totals on the server.
             */
            $totals = $this->calculateTotals($data);

            /*
             * Remove old details.
             */
            $sale->details()->delete();

            /*
             * Update header.
             */
            $sale->update([
                'sale_date' => $data['sale_date'],

                'customer_id' => $data['customer_id'] ?? null,

                'subtotal' => $totals['subtotal'],

                'discount_percent' => $totals['discount_percent'],

                'discount_amount' => $totals['discount_amount'],

                'tax_percent' => $totals['tax_percent'],

                'tax_amount' => $totals['tax_amount'],

                'grand_total' => $totals['grand_total'],

                'paid_amount' => $totals['paid_amount'],

                'balance' => $totals['balance'],

                'change_amount' => $totals['change_amount'],

                'status' => $data['status'] ?? $sale->status,

                'payment_method' => $data['payment_method'] ?? $sale->payment_method,

                'remark' => $data['remark'] ?? null,
            ]);

            /*
             * Recreate details and inventory movement.
             */
            $this->createSaleDetails(
                $sale,
                $data
            );

            return $sale->fresh([
                'customer',
                'details.product.unit',
                'creator',
            ]);
        });
    }

    /**
     * Delete a sale.
     *
     * Completed sales restore their inventory first.
     *
     * @throws Throwable
     */
    public function delete(
        Sale $sale
    ): void {
        DB::transaction(function () use ($sale): void {

            $sale->load([
                'details.product',
            ]);

            if ($sale->isCompleted()) {

                foreach ($sale->details as $detail) {

                    $product = Product::lockForUpdate()
                        ->findOrFail(
                            $detail->product_id
                        );

                    $this->stockService->saleReturn(
                        product: $product,
                        quantity: (float) $detail->qty,
                        referenceNo: $sale->sale_no,
                        referenceId: $sale->id,
                        unitCost: (float) $detail->unit_cost,
                        remark: 'Sale Delete Rollback'
                    );
                }
            }

            $sale->details()->delete();

            $sale->delete();
        });
    }

    /**
     * Cancel a sale and restore stock if it was completed.
     *
     * @throws Throwable
     */
    public function cancel(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale): Sale {
            $lockedSale = Sale::query()
                ->lockForUpdate()
                ->findOrFail($sale->id);

            $lockedSale->load('details.product');

            if ($lockedSale->isCancelled()) {
                throw new InvalidArgumentException(
                    "Sale {$lockedSale->sale_no} is already cancelled."
                );
            }

            if ($lockedSale->salesReturns()->where('status', '!=', 'Cancelled')->exists()) {
                throw new InvalidArgumentException(
                    "Cannot cancel Sale {$lockedSale->sale_no} because it has active sales returns."
                );
            }

            if ($lockedSale->isCompleted()) {
                foreach ($lockedSale->details as $detail) {
                    $product = Product::query()
                        ->lockForUpdate()
                        ->findOrFail($detail->product_id);

                    $this->stockService->saleReturn(
                        product: $product,
                        quantity: (float) $detail->qty,
                        referenceNo: $lockedSale->sale_no,
                        referenceId: $lockedSale->id,
                        unitCost: (float) $detail->unit_cost,
                        remark: 'Sale Cancelled'
                    );
                }
            }

            $lockedSale->update([
                'status' => 'Cancelled',
            ]);

            $lockedSale->refresh();

            return $lockedSale->load([
                'customer',
                'details.product.unit',
                'creator',
            ]);
        });
    }

    /**
     * Validate sale before processing.
     *
     * @param  array<string,mixed>  $data
     */
    protected function validateSale(
        array $data
    ): void {
        if (
            ! isset($data['items']) ||
            ! is_array($data['items']) ||
            count($data['items']) === 0
        ) {
            throw ValidationException::withMessages([
                'items' => 'Please add at least one product.',
            ]);
        }

        foreach (
            $data['items'] as $index => $item
        ) {
            $productId =
                $item['product_id'] ?? null;

            $qty =
                (float) (
                    $item['qty'] ?? 0
                );

            if (! $productId) {
                throw ValidationException::withMessages([
                    "items.$index.product_id" => 'Please select a product.',
                ]);
            }

            $product = Product::lockForUpdate()
                ->find((int) $productId);

            if (! $product) {
                throw ValidationException::withMessages([
                    "items.$index.product_id" => 'The selected product does not exist.',
                ]);
            }

            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    "items.$index.qty" => 'Quantity must be greater than zero.',
                ]);
            }

            if (
                ($data['status'] ?? 'Draft')
                !== 'Completed'
            ) {
                continue;
            }

            if (
                (float) $product->stock < $qty
            ) {
                throw ValidationException::withMessages([
                    "items.$index.qty" => sprintf(
                        '%s only has %.2f %s in stock.',
                        $product->product_name,
                        $product->stock,
                        optional(
                            $product->unit
                        )->name ?? ''
                    ),
                ]);
            }
        }
    }

    /**
     * Prevent editing terminal sales.
     */
    protected function validateEditable(
        Sale $sale
    ): void {
        if ($sale->status === 'Cancelled') {
            throw new InvalidArgumentException(
                'Cancelled sales cannot be modified.'
            );
        }

        if ($sale->status === 'Returned') {
            throw new InvalidArgumentException(
                'Returned sales cannot be modified.'
            );
        }
    }

    /**
     * Calculate the complete sale totals from item data.
     *
     * The browser values are never trusted as the financial
     * source of truth.
     *
     * @param  array<string,mixed>  $data
     * @return array<string,float>
     */
    protected function calculateTotals(
        array $data
    ): array {
        $subtotal = 0.0;

        foreach ($data['items'] as $item) {

            $qty = round(
                (float) (
                    $item['qty'] ?? 0
                ),
                2
            );

            $unitPrice = round(
                (float) (
                    $item['unit_price'] ?? 0
                ),
                2
            );

            $discountPercent = min(
                max(
                    (float) (
                        $item['discount_percent']
                        ?? 0
                    ),
                    0
                ),
                100
            );

            $gross = round(
                $qty * $unitPrice,
                2
            );

            $discountAmount = round(
                $gross *
                ($discountPercent / 100),
                2
            );

            $lineSubtotal = max(
                round(
                    $gross - $discountAmount,
                    2
                ),
                0
            );

            $subtotal += $lineSubtotal;
        }

        $subtotal = round(
            $subtotal,
            2
        );

        $discountPercent = min(
            max(
                (float) (
                    $data['discount_percent']
                    ?? 0
                ),
                0
            ),
            100
        );

        $discountAmount = round(
            $subtotal *
            ($discountPercent / 100),
            2
        );

        $taxableAmount = max(
            round(
                $subtotal - $discountAmount,
                2
            ),
            0
        );

        $taxPercent = max(
            (float) (
                $data['tax_percent']
                ?? 0
            ),
            0
        );

        $taxAmount = round(
            $taxableAmount *
            ($taxPercent / 100),
            2
        );

        $grandTotal = round(
            $taxableAmount + $taxAmount,
            2
        );

        $paidAmount = max(
            round(
                (float) (
                    $data['paid_amount']
                    ?? 0
                ),
                2
            ),
            0
        );

        $balance = max(
            round(
                $grandTotal - $paidAmount,
                2
            ),
            0
        );

        $changeAmount = max(
            round(
                $paidAmount - $grandTotal,
                2
            ),
            0
        );

        return [
            'subtotal' => $subtotal,

            'discount_percent' => round(
                $discountPercent,
                2
            ),

            'discount_amount' => $discountAmount,

            'tax_percent' => round(
                $taxPercent,
                2
            ),

            'tax_amount' => $taxAmount,

            'grand_total' => $grandTotal,

            'paid_amount' => $paidAmount,

            'balance' => $balance,

            'change_amount' => $changeAmount,
        ];
    }

    /**
     * Create all sale details.
     *
     * @param  array<string,mixed>  $data
     */
    protected function createSaleDetails(
        Sale $sale,
        array $data
    ): void {
        foreach ($data['items'] as $item) {

            $product = Product::lockForUpdate()
                ->findOrFail(
                    (int) $item['product_id']
                );

            $qty = round(
                (float) $item['qty'],
                2
            );

            $unitPrice = round(
                (float) $item['unit_price'],
                2
            );

            $discountPercent = min(
                max(
                    (float) (
                        $item['discount_percent']
                        ?? 0
                    ),
                    0
                ),
                100
            );

            $gross = round(
                $qty * $unitPrice,
                2
            );

            $discountAmount = round(
                $gross *
                ($discountPercent / 100),
                2
            );

            $subtotal = max(
                round(
                    $gross - $discountAmount,
                    2
                ),
                0
            );

            $unitCost = round(
                (float) (
                    $product->average_cost
                    ?: $product->buy_price
                ),
                2
            );

            $profit = round(
                $subtotal -
                ($qty * $unitCost),
                2
            );

            $sale->details()->create([
                'product_id' => $product->id,

                'qty' => $qty,

                'unit_price' => $unitPrice,

                'unit_cost' => $unitCost,

                'discount_percent' => round(
                    $discountPercent,
                    2
                ),

                'discount_amount' => $discountAmount,

                'subtotal' => $subtotal,

                'profit' => $profit,

                'remark' => $item['remark'] ?? null,
            ]);

            /*
             * Only Completed sales consume stock.
             */
            if ($sale->isCompleted()) {

                $this->stockService->stockOut(
                    product: $product,
                    quantity: $qty,
                    referenceNo: $sale->sale_no,
                    referenceId: $sale->id,
                    unitCost: $unitCost,
                    movementType: 'Sale',
                    remark: 'Sales Stock Out'
                );
            }
        }
    }
}
