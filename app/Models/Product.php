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
 * @property int $category_id
 * @property int $brand_id
 * @property int $unit_id
 * @property int|null $supplier_id
 * @property string $sku
 * @property string|null $barcode
 * @property string|null $serial_number
 * @property string $product_name
 * @property string|null $description
 * @property string $buy_price
 * @property string $sell_price
 * @property string $average_cost
 * @property string $stock
 * @property string $minimum_stock
 * @property string|null $image
 * @property bool $status
 * @property-read Category|null $category
 * @property-read Brand|null $brand
 * @property-read Unit|null $unit
 * @property-read Supplier|null $supplier
 */
class Product extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'brand_id',
        'unit_id',
        'supplier_id',

        'sku',
        'barcode',
        'serial_number',
        'product_name',

        'description',

        'buy_price',
        'sell_price',
        'average_cost',

        'stock',
        'minimum_stock',

        'image',
        'status',
    ];

    protected $casts = [
        'buy_price' => 'decimal:2',
        'sell_price' => 'decimal:2',
        'average_cost' => 'decimal:2',
        'stock' => 'decimal:2',
        'minimum_stock' => 'decimal:2',
        'status' => 'boolean',
    ];

    /**
     * Category
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Brand
     *
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Unit
     *
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Supplier
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Purchase Details
     *
     * @return HasMany<PurchaseDetail, $this>
     */
    public function purchaseDetails(): HasMany
    {
        return $this->hasMany(PurchaseDetail::class);
    }

    /**
     * Sale Details
     *
     * @return HasMany<SaleDetail, $this>
     */
    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    /**
     * Stock Movements
     *
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Scope active products.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    /**
     * Scope products in stock.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0);
    }

    /**
     * Scope low stock products.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'minimum_stock');
    }

    /**
     * Scope latest products.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('id');
    }

    /**
     * Check whether the product has stock.
     */
    public function hasStock(): bool
    {
        return (float) $this->stock > 0;
    }

    /**
     * Check whether the product is low on stock.
     */
    public function isLowStock(): bool
    {
        return (float) $this->stock <= (float) $this->minimum_stock;
    }

    /**
     * Check whether the product is out of stock.
     */
    public function isOutOfStock(): bool
    {
        return (float) $this->stock <= 0;
    }

    /**
     * Current inventory value.
     */
    public function getInventoryValueAttribute(): float
    {
        return round(
            ((float) $this->stock) * ((float) $this->average_cost),
            2
        );
    }

    /**
     * Expected profit per unit.
     */
    public function getProfitPerUnitAttribute(): float
    {
        return round(
            ((float) $this->sell_price) -
            ((float) $this->average_cost),
            2
        );
    }

    /**
     * Profit margin percentage.
     */
    public function getProfitMarginAttribute(): float
    {
        if ((float) $this->sell_price <= 0) {
            return 0;
        }

        return round(
            (
                (
                    (float) $this->sell_price -
                    (float) $this->average_cost
                ) / (float) $this->sell_price
            ) * 100,
            2
        );
    }

    /**
     * Product image URL.
     */
    public function getImageUrlAttribute(): string
    {
        if (! empty($this->image)) {
            return route('storage.file', ['path' => $this->image]);
        }

        return asset('images/no-image.png');
    }
}
