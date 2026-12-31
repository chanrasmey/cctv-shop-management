<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property string $movement_type
 * @property string|null $reference_no
 * @property int|null $reference_id
 * @property string $qty_in
 * @property string $qty_out
 * @property string $balance
 * @property string $unit_cost
 * @property string|null $remark
 * @property int|null $created_by
 * @property float $running_balance
 * @property-read Product|null $product
 * @property-read User|null $creator
 */
class StockMovement extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'product_id',
        'movement_type',
        'reference_no',
        'reference_id',
        'qty_in',
        'qty_out',
        'balance',
        'unit_cost',
        'remark',
        'created_by',
    ];

    protected $casts = [
        'qty_in' => 'decimal:2',
        'qty_out' => 'decimal:2',
        'balance' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getQuantityAttribute(): float
    {
        return $this->qty_in > 0
            ? (float) $this->qty_in
            : (float) $this->qty_out;
    }

    public function getIsStockInAttribute(): bool
    {
        return (float) $this->qty_in > 0;
    }

    public function getIsStockOutAttribute(): bool
    {
        return (float) $this->qty_out > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('id');
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopePurchase(Builder $query): Builder
    {
        return $query->where('movement_type', 'Purchase');
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeSale(Builder $query): Builder
    {
        return $query->where('movement_type', 'Sale');
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopePurchaseReturn(Builder $query): Builder
    {
        return $query->where('movement_type', 'Purchase Return');
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeSalesReturn(Builder $query): Builder
    {
        return $query->where('movement_type', 'Sales Return');
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeAdjustment(Builder $query): Builder
    {
        return $query->where('movement_type', 'Adjustment');
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeOpeningStock(Builder $query): Builder
    {
        return $query->where('movement_type', 'Opening Stock');
    }
}
