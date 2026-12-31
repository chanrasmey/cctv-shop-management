<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $purchase_return_id
 * @property int $purchase_detail_id
 * @property int $product_id
 * @property string $qty
 * @property string $unit_cost
 * @property string $subtotal
 * @property string|null $reason
 * @property-read PurchaseReturn|null $purchaseReturn
 * @property-read PurchaseDetail|null $purchaseDetail
 * @property-read Product|null $product
 */
class PurchaseReturnDetail extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'purchase_return_id',
        'purchase_detail_id',
        'product_id',
        'qty',
        'unit_cost',
        'subtotal',
        'reason',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * @return BelongsTo<PurchaseReturn, $this>
     */
    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    /**
     * @return BelongsTo<PurchaseDetail, $this>
     */
    public function purchaseDetail(): BelongsTo
    {
        return $this->belongsTo(PurchaseDetail::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getLineTotalAttribute(): float
    {
        return (float) $this->subtotal;
    }

    public function getFormattedUnitCostAttribute(): string
    {
        return number_format((float) $this->unit_cost, 2);
    }

    public function getFormattedSubtotalAttribute(): string
    {
        return number_format((float) $this->subtotal, 2);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function calculateSubtotal(): float
    {
        return round(
            (float) $this->qty * (float) $this->unit_cost,
            2
        );
    }

    protected static function booted(): void
    {
        static::saving(function (PurchaseReturnDetail $detail) {
            $detail->subtotal = number_format($detail->calculateSubtotal(), 2, '.', '');
        });

        static::saved(function (PurchaseReturnDetail $detail) {
            if ($detail->purchaseReturn) {
                $detail->purchaseReturn->recalculateTotals();
            }
        });

        static::deleted(function (PurchaseReturnDetail $detail) {
            if ($detail->purchaseReturn) {
                $detail->purchaseReturn->recalculateTotals();
            }
        });
    }
}
