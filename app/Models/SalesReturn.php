<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $return_no
 * @property Carbon $return_date
 * @property int $sale_id
 * @property int|null $customer_id
 * @property string $subtotal
 * @property string|null $remark
 * @property string $status
 * @property int|null $created_by
 * @property-read Sale $sale
 * @property-read Customer|null $customer
 * @property-read User|null $creator
 */
class SalesReturn extends Model
{
    protected $fillable = [
        'return_no',
        'return_date',
        'sale_id',
        'customer_id',
        'subtotal',
        'remark',
        'status',
        'created_by',
    ];

    protected $casts = [
        'return_date' => 'date',
        'subtotal' => 'decimal:2',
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

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    /** @return HasMany<SalesReturnDetail, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(
            SalesReturnDetail::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isCompleted(): bool
    {
        return $this->status === 'Completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'Cancelled';
    }

    public function isDraft(): bool
    {
        return $this->status === 'Draft';
    }

    /**
     * Recalculate subtotal.
     */
    public function recalculateTotals(): void
    {
        $this->update([
            'subtotal' => round(
                (float) $this->details()->sum('subtotal'),
                2
            ),
        ]);
    }
}
