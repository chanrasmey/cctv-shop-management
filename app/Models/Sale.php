<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $sale_no
 * @property string|null $invoice_no
 * @property Carbon $sale_date
 * @property int|null $customer_id
 * @property string $subtotal
 * @property string $discount_percent
 * @property string $discount_amount
 * @property string $tax_percent
 * @property string $tax_amount
 * @property string $grand_total
 * @property string $paid_amount
 * @property string $balance
 * @property string $change_amount
 * @property string $status
 * @property string|null $payment_method
 * @property string|null $remark
 * @property int|null $created_by
 * @property-read Customer|null $customer
 * @property-read User|null $creator
 */
class Sale extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'sale_no',
        'invoice_no',
        'sale_date',

        'customer_id',

        'subtotal',

        'discount_percent',
        'discount_amount',

        'tax_percent',
        'tax_amount',

        'grand_total',

        'paid_amount',
        'balance',
        'change_amount',

        'status',
        'payment_method',

        'remark',

        'created_by',
    ];

    protected $casts = [

        'sale_date' => 'date',

        'subtotal' => 'decimal:2',

        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',

        'tax_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',

        'grand_total' => 'decimal:2',

        'paid_amount' => 'decimal:2',

        'balance' => 'decimal:2',

        'change_amount' => 'decimal:2',

        'created_at' => 'datetime',

        'updated_at' => 'datetime',

    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<SaleDetail, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    /** @return HasMany<SalesReturn, $this> */
    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getTotalQtyAttribute(): float
    {
        return (float) $this->details->sum('qty');
    }

    public function getTotalProfitAttribute(): float
    {
        return (float) $this->details->sum('profit');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->status === 'Draft';
    }

    public function isPending(): bool
    {
        return $this->status === 'Pending';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'Completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'Cancelled';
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
        return $query
            ->orderByDesc('sale_date')
            ->orderByDesc('id');
    }
}
