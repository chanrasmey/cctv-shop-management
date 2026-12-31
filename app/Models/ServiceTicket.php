<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ticket_no
 * @property int $customer_id
 * @property int|null $installation_job_id
 * @property int|null $technician_id
 * @property string $subject
 * @property string|null $description
 * @property string $priority
 * @property string $status
 * @property Carbon $reported_date
 * @property Carbon|null $resolved_date
 * @property string|null $resolution_notes
 * @property string|null $remark
 * @property int|null $created_by
 * @property-read Customer $customer
 * @property-read InstallationJob|null $installationJob
 * @property-read Technician|null $technician
 * @property-read User|null $creator
 */
class ServiceTicket extends Model
{
    protected $fillable = [
        'ticket_no',
        'customer_id',
        'installation_job_id',
        'technician_id',
        'subject',
        'description',
        'priority',
        'status',
        'reported_date',
        'resolved_date',
        'resolution_notes',
        'remark',
        'created_by',
    ];

    protected $casts = [
        'reported_date' => 'date',
        'resolved_date' => 'date',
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

    public function isOpen(): bool
    {
        return $this->status === 'Open';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'In Progress';
    }

    public function isResolved(): bool
    {
        return $this->status === 'Resolved';
    }

    public function isClosed(): bool
    {
        return $this->status === 'Closed';
    }

    /**
     * Editable while not yet Closed - a Resolved ticket can still be
     * edited (e.g. correcting resolution notes) or reopened.
     */
    public function isEditable(): bool
    {
        return ! $this->isClosed();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['Open', 'In Progress']);
    }
}
