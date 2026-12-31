<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaintenanceScheduleRequest;
use App\Http\Requests\UpdateMaintenanceScheduleRequest;
use App\Models\Customer;
use App\Models\InstallationJob;
use App\Models\MaintenanceSchedule;
use App\Models\Technician;
use App\Services\Maintenance\MaintenanceScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class MaintenanceScheduleController extends Controller
{
    public function __construct(
        protected MaintenanceScheduleService $scheduleService
    ) {}

    public function index(Request $request): View
    {
        $query = MaintenanceSchedule::with(['customer', 'technician', 'installationJob']);

        if ($request->filled('keyword')) {

            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('schedule_no', 'like', "%{$keyword}%")
                    ->orWhereHas('customer', function ($c) use ($keyword) {
                        $c->where('name', 'like', "%{$keyword}%");
                    });
            });

        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('technician_id')) {
            $query->where('technician_id', $request->technician_id);
        }

        if ($request->boolean('due_only')) {
            $query->due();
        }

        $schedules = $query
            ->orderBy('next_due_date')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'active' => (clone $query)->where('status', 'Active')->count(),
            'due' => MaintenanceSchedule::due()->count(),
            'paused' => (clone $query)->where('status', 'Paused')->count(),
        ];

        return view('maintenance_schedules.index', [
            'schedules' => $schedules,
            'technicians' => Technician::orderBy('name')->get(),
            'statuses' => ['Active', 'Paused', 'Cancelled'],
            'summary' => $summary,
        ]);
    }

    public function create(Request $request): View
    {
        $installationJob = null;

        if ($request->filled('installation_job_id')) {
            $installationJob = InstallationJob::with('customer')->find($request->installation_job_id);
        }

        return view('maintenance_schedules.create', [
            'customers' => Customer::orderBy('name')->get(),
            'technicians' => Technician::active()->orderBy('name')->get(),
            'installationJob' => $installationJob,
        ]);
    }

    public function store(StoreMaintenanceScheduleRequest $request): RedirectResponse
    {
        try {

            $schedule = $this->scheduleService->store($request->validated());

            return redirect()
                ->route('maintenance-schedules.show', $schedule)
                ->with('success', 'Maintenance Schedule created successfully.');

        } catch (Throwable $e) {

            report($e);

            return back()->withInput()->with('error', $e->getMessage());

        }
    }

    public function show(MaintenanceSchedule $maintenanceSchedule): View
    {
        $maintenanceSchedule->load([
            'customer',
            'technician',
            'installationJob',
            'creator',
            'visits' => fn ($q) => $q->latest('visit_date'),
            'visits.technician',
        ]);

        return view('maintenance_schedules.show', ['schedule' => $maintenanceSchedule]);
    }

    public function edit(MaintenanceSchedule $maintenanceSchedule): View|RedirectResponse
    {
        if (! $maintenanceSchedule->isEditable()) {

            return redirect()
                ->route('maintenance-schedules.show', $maintenanceSchedule)
                ->with('error', 'A Cancelled schedule cannot be edited.');

        }

        return view('maintenance_schedules.edit', [
            'schedule' => $maintenanceSchedule,
            'customers' => Customer::orderBy('name')->get(),
            'technicians' => Technician::active()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateMaintenanceScheduleRequest $request, MaintenanceSchedule $maintenanceSchedule): RedirectResponse
    {
        try {

            $this->scheduleService->update($maintenanceSchedule, $request->validated());

            return redirect()
                ->route('maintenance-schedules.show', $maintenanceSchedule)
                ->with('success', 'Maintenance Schedule updated successfully.');

        } catch (Throwable $e) {

            report($e);

            return back()->withInput()->with('error', $e->getMessage());

        }
    }

    public function destroy(MaintenanceSchedule $maintenanceSchedule): RedirectResponse
    {
        try {

            $this->scheduleService->delete($maintenanceSchedule);

            return redirect()
                ->route('maintenance-schedules.index')
                ->with('success', 'Maintenance Schedule deleted successfully.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function logVisit(Request $request, MaintenanceSchedule $maintenanceSchedule): RedirectResponse
    {
        $validated = $request->validate([
            'visit_date' => ['nullable', 'date'],
            'technician_id' => ['nullable', 'exists:technicians,id'],
            'notes' => ['nullable', 'string'],
        ]);

        try {

            $this->scheduleService->logVisit($maintenanceSchedule, $validated);

            return back()->with('success', 'Visit logged. Next due date updated.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function pause(MaintenanceSchedule $maintenanceSchedule): RedirectResponse
    {
        return $this->transition(fn () => $this->scheduleService->pause($maintenanceSchedule), 'Schedule paused.');
    }

    public function resume(MaintenanceSchedule $maintenanceSchedule): RedirectResponse
    {
        return $this->transition(fn () => $this->scheduleService->resume($maintenanceSchedule), 'Schedule resumed.');
    }

    public function cancel(MaintenanceSchedule $maintenanceSchedule): RedirectResponse
    {
        return $this->transition(fn () => $this->scheduleService->cancel($maintenanceSchedule), 'Schedule cancelled.');
    }

    private function transition(callable $action, string $message): RedirectResponse
    {
        try {

            $action();

            return back()->with('success', $message);

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }
}
