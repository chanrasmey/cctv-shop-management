<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $adjustment_no
 * @property Carbon $adjustment_date
 * @property int $product_id
 * @property string $adjustment_type
 * @property string $qty
 * @property string $before_stock
 * @property string $after_stock
 * @property string $unit_cost
 * @property string $reason
 * @property string|null $remark
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Product $product
 * @property-read User $creator
 */
class StockAdjustment extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'adjustment_no',
        'adjustment_date',
        'product_id',
        'adjustment_type',
        'qty',
        'before_stock',
        'after_stock',
        'unit_cost',
        'reason',
        'remark',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'adjustment_date' => 'date',
            'qty' => 'decimal:2',
            'before_stock' => 'decimal:2',
            'after_stock' => 'decimal:2',
            'unit_cost' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isIncrease(): bool
    {
        return $this->adjustment_type === 'Increase';
    }

    public function isDecrease(): bool
    {
        return $this->adjustment_type === 'Decrease';
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query
            ->orderByDesc('adjustment_date')
            ->orderByDesc('id');
    }
}
