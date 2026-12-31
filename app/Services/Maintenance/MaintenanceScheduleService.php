<?php

namespace App\Services\Maintenance;

use App\Models\MaintenanceSchedule;
use App\Services\Shared\NumberGeneratorService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaintenanceScheduleService
{
    public function generateScheduleNumber(): string
    {
        return NumberGeneratorService::generate('MNT', MaintenanceSchedule::class, 'schedule_no');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): MaintenanceSchedule
    {
        $startDate = $data['start_date'] ?? now()->toDateString();

        return MaintenanceSchedule::create([
            'schedule_no' => $this->generateScheduleNumber(),
            'customer_id' => $data['customer_id'],
            'installation_job_id' => $data['installation_job_id'] ?? null,
            'technician_id' => $data['technician_id'] ?? null,
            'frequency' => $data['frequency'] ?? 'Quarterly',
            'start_date' => $startDate,
            'next_due_date' => $data['next_due_date'] ?? $startDate,
            'status' => $data['status'] ?? 'Active',
            'description' => $data['description'] ?? null,
            'remark' => $data['remark'] ?? null,
            'created_by' => Auth::id(),
        ])->load(['customer', 'technician', 'installationJob']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MaintenanceSchedule $schedule, array $data): MaintenanceSchedule
    {
        if (! $schedule->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'A Cancelled maintenance schedule cannot be edited.',
            ]);
        }

        $schedule->update([
            'customer_id' => $data['customer_id'],
            'installation_job_id' => $data['installation_job_id'] ?? null,
            'technician_id' => $data['technician_id'] ?? null,
            'frequency' => $data['frequency'] ?? $schedule->frequency,
            'next_due_date' => $data['next_due_date'] ?? $schedule->next_due_date,
            'status' => $data['status'] ?? $schedule->status,
            'description' => $data['description'] ?? null,
            'remark' => $data['remark'] ?? null,
        ]);

        return $schedule->fresh(['customer', 'technician', 'installationJob']);
    }

    /**
     * Record a completed visit and advance the next due date by the
     * schedule's frequency, in one transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function logVisit(MaintenanceSchedule $schedule, array $data = []): MaintenanceSchedule
    {
        if (! $schedule->isActive()) {
            throw ValidationException::withMessages([
                'status' => 'Only an Active maintenance schedule can have a visit logged.',
            ]);
        }

        return DB::transaction(function () use ($schedule, $data) {

            $visitDate = $data['visit_date'] ?? now()->toDateString();

            $schedule->visits()->create([
                'visit_date' => $visitDate,
                'technician_id' => $data['technician_id'] ?? $schedule->technician_id,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $months = MaintenanceSchedule::FREQUENCY_MONTHS[$schedule->frequency] ?? 3;

            $schedule->update([
                'last_visit_date' => $visitDate,
                'next_due_date' => Carbon::parse($visitDate)->addMonths($months)->toDateString(),
            ]);

            return $schedule->fresh(['visits']);
        });
    }

    public function pause(MaintenanceSchedule $schedule): MaintenanceSchedule
    {
        if (! $schedule->isActive()) {
            throw ValidationException::withMessages(['status' => 'Only an Active schedule can be paused.']);
        }

        $schedule->update(['status' => 'Paused']);

        return $schedule;
    }

    public function resume(MaintenanceSchedule $schedule): MaintenanceSchedule
    {
        if (! $schedule->isPaused()) {
            throw ValidationException::withMessages(['status' => 'Only a Paused schedule can be resumed.']);
        }

        $schedule->update(['status' => 'Active']);

        return $schedule;
    }

    public function cancel(MaintenanceSchedule $schedule): MaintenanceSchedule
    {
        if ($schedule->isCancelled()) {
            throw ValidationException::withMessages(['status' => 'This schedule is already Cancelled.']);
        }

        $schedule->update(['status' => 'Cancelled']);

        return $schedule;
    }

    public function delete(MaintenanceSchedule $schedule): void
    {
        if ($schedule->visits()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Cannot delete a schedule that already has logged visits. Cancel it instead.',
            ]);
        }

        $schedule->delete();
    }
}
