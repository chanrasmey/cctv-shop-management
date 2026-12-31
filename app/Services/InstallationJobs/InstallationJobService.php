<?php

namespace App\Services\InstallationJobs;

use App\Models\InstallationJob;
use App\Models\Quotation;
use App\Services\Shared\NumberGeneratorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstallationJobService
{
    public function generateJobNumber(): string
    {
        return NumberGeneratorService::generate(
            'JOB',
            InstallationJob::class,
            'job_no'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): InstallationJob
    {
        return DB::transaction(function () use ($data) {

            if (! empty($data['quotation_id'])) {

                $quotation = Quotation::findOrFail((int) $data['quotation_id']);

                if (! $quotation->isAccepted()) {

                    throw ValidationException::withMessages([
                        'quotation_id' => 'Only an Accepted quotation can be converted into an Installation Job.',
                    ]);

                }

            }

            return InstallationJob::create([
                'job_no' => $this->generateJobNumber(),
                'quotation_id' => $data['quotation_id'] ?? null,
                'customer_id' => $data['customer_id'],
                'technician_id' => $data['technician_id'] ?? null,
                'scheduled_date' => $data['scheduled_date'],
                'scheduled_time' => $data['scheduled_time'] ?? null,
                'address' => $data['address'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'Scheduled',
                'remark' => $data['remark'] ?? null,
                'created_by' => Auth::id(),
            ])->load(['customer', 'technician', 'quotation']);

        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    /**
     * @param  array<string, mixed>  $data
     */
    public function update(InstallationJob $job, array $data): InstallationJob
    {
        if (! $job->isEditable()) {

            throw ValidationException::withMessages([
                'status' => 'Only Scheduled or In Progress jobs can be edited.',
            ]);

        }

        $job->update([
            'customer_id' => $data['customer_id'],
            'technician_id' => $data['technician_id'] ?? null,
            'scheduled_date' => $data['scheduled_date'],
            'scheduled_time' => $data['scheduled_time'] ?? null,
            'address' => $data['address'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? $job->status,
            'remark' => $data['remark'] ?? null,
        ]);

        return $job->fresh(['customer', 'technician', 'quotation']);
    }

    public function assignTechnician(InstallationJob $job, ?int $technicianId): InstallationJob
    {
        if (! $job->isEditable()) {

            throw ValidationException::withMessages([
                'technician_id' => 'Cannot reassign a technician on a Completed or Cancelled job.',
            ]);

        }

        $job->update(['technician_id' => $technicianId]);

        return $job->fresh('technician');
    }

    public function start(InstallationJob $job): InstallationJob
    {
        if (! $job->isScheduled()) {

            throw ValidationException::withMessages([
                'status' => 'Only a Scheduled job can be started.',
            ]);

        }

        $job->update(['status' => 'In Progress']);

        return $job;
    }

    public function complete(InstallationJob $job): InstallationJob
    {
        if (! $job->isInProgress() && ! $job->isScheduled()) {

            throw ValidationException::withMessages([
                'status' => 'Only a Scheduled or In Progress job can be marked Completed.',
            ]);

        }

        $job->update([
            'status' => 'Completed',
            'completed_date' => now()->toDateString(),
        ]);

        return $job;
    }

    public function cancel(InstallationJob $job): InstallationJob
    {
        if ($job->isCompleted()) {

            throw ValidationException::withMessages([
                'status' => 'A Completed job cannot be cancelled.',
            ]);

        }

        $job->update(['status' => 'Cancelled']);

        return $job;
    }

    public function delete(InstallationJob $job): void
    {
        if (! $job->isEditable()) {

            throw ValidationException::withMessages([
                'status' => 'Only Scheduled or In Progress jobs can be deleted.',
            ]);

        }

        $job->delete();
    }
}
