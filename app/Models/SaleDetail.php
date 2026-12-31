<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $sale_id
 * @property int $product_id
 * @property string $qty
 * @property string $unit_price
 * @property string $unit_cost
 * @property string $discount_percent
 * @property string $discount_amount
 * @property string $subtotal
 * @property string $profit
 * @property string|null $remark
 * @property float $returned_qty
 * @property float $remaining_qty
 * @property-read Sale $sale
 * @property-read Product|null $product
 */
class SaleDetail extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'product_id',

        'qty',

        'unit_price',
        'unit_cost',

        'discount_percent',
        'discount_amount',

        'subtotal',

        'profit',

        'remark',
    ];

    protected $casts = [

        'qty' => 'decimal:2',

        'unit_price' => 'decimal:2',

        'unit_cost' => 'decimal:2',

        'discount_percent' => 'decimal:2',

        'discount_amount' => 'decimal:2',

        'subtotal' => 'decimal:2',

        'profit' => 'decimal:2',

        'created_at' => 'datetime',

        'updated_at' => 'datetime',

    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<SalesReturnDetail, $this> */
    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturnDetail::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getGrossTotalAttribute(): float
    {
        return round(
            ((float) $this->qty) * ((float) $this->unit_price),
            2
        );
    }

    public function getNetTotalAttribute(): float
    {
        return (float) $this->subtotal;
    }

    public function getTotalCostAttribute(): float
    {
        return round(
            ((float) $this->qty) * ((float) $this->unit_cost),
            2
        );
    }

    public function getProfitMarginAttribute(): float
    {
        if ((float) $this->subtotal <= 0) {
            return 0;
        }

        return round(
            ((float) $this->profit / (float) $this->subtotal) * 100,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function hasDiscount(): bool
    {
        return (float) $this->discount_amount > 0;
    }

    public function isProfitable(): bool
    {
        return (float) $this->profit > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('id');
    }
}
