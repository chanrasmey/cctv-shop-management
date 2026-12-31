<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $quotation_no
 * @property int $customer_id
 * @property Carbon $quotation_date
 * @property Carbon|null $valid_until
 * @property string $subtotal
 * @property string $discount_percent
 * @property string $discount_amount
 * @property string $tax_percent
 * @property string $tax_amount
 * @property string $grand_total
 * @property string $status
 * @property string|null $remark
 * @property int|null $created_by
 * @property-read Customer $customer
 * @property-read User|null $creator
 */
class Quotation extends Model
{
    protected $fillable = [
        'quotation_no',
        'customer_id',
        'quotation_date',
        'valid_until',
        'subtotal',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'grand_total',
        'status',
        'remark',
        'created_by',
    ];

    protected $casts = [
        'quotation_date' => 'date',
        'valid_until' => 'date',
        'subtotal' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
    ];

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

    /** @return HasMany<QuotationDetail, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(QuotationDetail::class);
    }

    /** @return HasMany<InstallationJob, $this> */
    public function installationJobs(): HasMany
    {
        return $this->hasMany(InstallationJob::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'Draft';
    }

    public function isSent(): bool
    {
        return $this->status === 'Sent';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'Accepted';
    }

    public function isRejected(): bool
    {
        return $this->status === 'Rejected';
    }

    public function isExpired(): bool
    {
        return $this->status === 'Expired';
    }

    /**
     * Editable while still Draft or Sent - locked once the customer
     * has made a decision (Accepted/Rejected) or it's expired.
     */
    public function isEditable(): bool
    {
        return in_array($this->status, ['Draft', 'Sent'], true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['Draft', 'Sent']);
    }
}
