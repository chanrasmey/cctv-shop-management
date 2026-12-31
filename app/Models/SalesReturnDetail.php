<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $sales_return_id
 * @property int $sale_detail_id
 * @property int $product_id
 * @property string $qty
 * @property string $unit_price
 * @property string $unit_cost
 * @property string $subtotal
 * @property string $profit_adjustment
 * @property string|null $reason
 * @property string|null $remark
 * @property-read SalesReturn $salesReturn
 * @property-read SaleDetail $saleDetail
 * @property-read Product $product
 */
class SalesReturnDetail extends Model
{
    protected $fillable = [
        'sales_return_id',
        'sale_detail_id',
        'product_id',
        'qty',
        'unit_price',
        'unit_cost',
        'subtotal',
        'profit_adjustment',
        'reason',
        'remark',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'profit_adjustment' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /** @return BelongsTo<SalesReturn, $this> */
    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(
            SalesReturn::class
        );
    }

    /** @return BelongsTo<SaleDetail, $this> */
    public function saleDetail(): BelongsTo
    {
        return $this->belongsTo(
            SaleDetail::class
        );
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(
            Product::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Recalculate subtotal and profit adjustment.
     */
    public function recalculate(): void
    {
        $subtotal = round(
            (float) $this->qty *
            (float) $this->unit_price,
            2
        );

        $profit = round(
            (
                (float) $this->unit_price -
                (float) $this->unit_cost
            ) * (float) $this->qty,
            2
        );

        $this->update([
            'subtotal' => $subtotal,
            'profit_adjustment' => $profit,
        ]);
    }
}
