<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\Shared\NumberGeneratorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService
{
    public function __construct(
        protected StockService $stockService,
        protected CostService $costService
    ) {}

    /**
     * Generate the next stock adjustment reference number.
     */
    public function generateAdjustmentNumber(): string
    {
        return NumberGeneratorService::generate(
            'ADJ',
            StockAdjustment::class,
            'adjustment_no'
        );
    }

    /**
     * Record a stock adjustment and synchronize product stock, average cost, and movement ledger.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): StockAdjustment
    {
        return DB::transaction(function () use ($data): StockAdjustment {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['product_id']);

            $type = (string) $data['adjustment_type'];
            $qty = round((float) $data['qty'], 2);

            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    'qty' => 'Adjustment quantity must be greater than zero.',
                ]);
            }

            $beforeStock = round((float) $product->stock, 2);

            if ($type === 'Decrease' && $beforeStock < $qty) {
                throw ValidationException::withMessages([
                    'qty' => sprintf(
                        '%s only has %.2f remaining in stock.',
                        $product->product_name,
                        $beforeStock
                    ),
                ]);
            }

            $signedQty = $type === 'Increase' ? $qty : -$qty;
            $afterStock = round($beforeStock + $signedQty, 2);

            $defaultCost = round((float) ($product->average_cost ?: $product->buy_price), 2);
            if ($type === 'Increase' && isset($data['unit_cost']) && $data['unit_cost'] !== '') {
                $unitCost = round((float) $data['unit_cost'], 2);
                $this->costService->updatePurchaseCost($product, $qty, $unitCost);
                $product->refresh();
            } else {
                $unitCost = $defaultCost;
                if ($type === 'Increase' && (float) $product->average_cost <= 0 && $unitCost > 0) {
                    $product->update(['average_cost' => $unitCost]);
                }
            }

            $adjustmentNo = $this->generateAdjustmentNumber();

            $adjustment = StockAdjustment::create([
                'adjustment_no' => $adjustmentNo,
                'adjustment_date' => $data['adjustment_date'],
                'product_id' => $product->id,
                'adjustment_type' => $type,
                'qty' => $qty,
                'before_stock' => $beforeStock,
                'after_stock' => $afterStock,
                'unit_cost' => $unitCost,
                'reason' => (string) $data['reason'],
                'remark' => $data['remark'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $movementRemark = trim((string) $data['reason']);
            if (! empty($data['remark'])) {
                $movementRemark .= ' - '.trim((string) $data['remark']);
            }

            $this->stockService->adjustStock(
                product: $product,
                quantity: $signedQty,
                referenceNo: $adjustmentNo,
                referenceId: $adjustment->id,
                unitCost: $unitCost,
                remark: $movementRemark
            );

            return $adjustment->load(['product.unit', 'creator']);
        });
    }
}
