<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $purchase_no
 * @property Carbon $purchase_date
 * @property int $supplier_id
 * @property string|null $invoice_no
 * @property string $subtotal
 * @property string $discount_percent
 * @property string $discount_amount
 * @property string $tax_percent
 * @property string $tax_amount
 * @property string $grand_total
 * @property string $paid_amount
 * @property string $balance
 * @property string|null $remark
 * @property string $status
 * @property int|null $created_by
 * @property-read Supplier|null $supplier
 * @property-read User|null $creator
 */
class Purchase extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [

        'purchase_no',

        'purchase_date',

        'supplier_id',

        'invoice_no',

        'subtotal',

        'discount_percent',

        'discount_amount',

        'tax_percent',

        'tax_amount',

        'grand_total',

        'paid_amount',

        'balance',

        'remark',

        'status',

        'created_by',

    ];

    protected $casts = [

        'purchase_date' => 'date',

        'subtotal' => 'decimal:2',

        'discount_percent' => 'decimal:2',

        'discount_amount' => 'decimal:2',

        'tax_percent' => 'decimal:2',

        'tax_amount' => 'decimal:2',

        'grand_total' => 'decimal:2',

        'paid_amount' => 'decimal:2',

        'balance' => 'decimal:2',

    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<PurchaseDetail, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(PurchaseDetail::class);
    }

    /** @return HasMany<PurchaseReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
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
}
