<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $job_no
 * @property int|null $quotation_id
 * @property int $customer_id
 * @property int|null $technician_id
 * @property Carbon $scheduled_date
 * @property string|null $scheduled_time
 * @property Carbon|null $completed_date
 * @property string|null $address
 * @property string|null $description
 * @property string $status
 * @property string|null $remark
 * @property int|null $created_by
 * @property-read Quotation|null $quotation
 * @property-read Customer $customer
 * @property-read Technician|null $technician
 * @property-read User|null $creator
 */
class InstallationJob extends Model
{
    protected $fillable = [
        'job_no',
        'quotation_id',
        'customer_id',
        'technician_id',
        'scheduled_date',
        'scheduled_time',
        'completed_date',
        'address',
        'description',
        'status',
        'remark',
        'created_by',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'completed_date' => 'date',
    ];

    /** @return BelongsTo<Quotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Technician, $this> */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<ServiceTicket, $this> */
    public function serviceTickets(): HasMany
    {
        return $this->hasMany(ServiceTicket::class);
    }

    /** @return HasMany<MaintenanceSchedule, $this> */
    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function isScheduled(): bool
    {
        return $this->status === 'Scheduled';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'In Progress';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'Completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'Cancelled';
    }

    /**
     * Editable while not yet finished - locked once Completed or
     * Cancelled, matching the convention already used by Quotation.
     */
    public function isEditable(): bool
    {
        return in_array($this->status, ['Scheduled', 'In Progress'], true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['Scheduled', 'In Progress']);
    }
}
