<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $schedule_no
 * @property int $customer_id
 * @property int|null $installation_job_id
 * @property int|null $technician_id
 * @property string $frequency
 * @property Carbon $start_date
 * @property Carbon $next_due_date
 * @property Carbon|null $last_visit_date
 * @property string $status
 * @property string|null $description
 * @property string|null $remark
 * @property int|null $created_by
 * @property-read Customer $customer
 * @property-read InstallationJob|null $installationJob
 * @property-read Technician|null $technician
 * @property-read User|null $creator
 */
class MaintenanceSchedule extends Model
{
    protected $fillable = [
        'schedule_no', 'customer_id', 'installation_job_id', 'technician_id',
        'frequency', 'start_date', 'next_due_date', 'last_visit_date',
        'status', 'description', 'remark', 'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'next_due_date' => 'date',
        'last_visit_date' => 'date',
    ];

    /** Months to add to reach the next due date, per frequency. */
    public const FREQUENCY_MONTHS = [
        'Monthly' => 1,
        'Quarterly' => 3,
        'Semi-Annually' => 6,
        'Annually' => 12,
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<InstallationJob, $this> */
    public function installationJob(): BelongsTo
    {
        return $this->belongsTo(InstallationJob::class);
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

    /** @return HasMany<MaintenanceVisit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(MaintenanceVisit::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    public function isPaused(): bool
    {
        return $this->status === 'Paused';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'Cancelled';
    }

    public function isEditable(): bool
    {
        return ! $this->isCancelled();
    }

    public function isOverdue(): bool
    {
        return $this->isActive() && $this->next_due_date->isPast();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'Active');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('status', 'Active')
            ->where('next_due_date', '<=', now()->toDateString());
    }
}
