<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstallationJobRequest;
use App\Http\Requests\UpdateInstallationJobRequest;
use App\Models\Customer;
use App\Models\InstallationJob;
use App\Models\Quotation;
use App\Models\Technician;
use App\Services\InstallationJobs\InstallationJobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class InstallationJobController extends Controller
{
    public function __construct(
        protected InstallationJobService $jobService
    ) {}

    public function index(Request $request): View
    {
        $query = InstallationJob::with(['customer', 'technician', 'quotation']);

        if ($request->filled('keyword')) {

            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {

                $q->where('job_no', 'like', "%{$keyword}%")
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

        if ($request->filled('date_from')) {
            $query->whereDate('scheduled_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('scheduled_date', '<=', $request->date_to);
        }

        $jobs = $query
            ->latest('scheduled_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'scheduled' => (clone $query)->where('status', 'Scheduled')->count(),
            'in_progress' => (clone $query)->where('status', 'In Progress')->count(),
            'completed' => (clone $query)->where('status', 'Completed')->count(),
            'unassigned' => (clone $query)->whereNull('technician_id')->whereIn('status', ['Scheduled', 'In Progress'])->count(),
        ];

        return view('installation_jobs.index', [
            'jobs' => $jobs,
            'technicians' => Technician::orderBy('name')->get(),
            'statuses' => ['Scheduled', 'In Progress', 'Completed', 'Cancelled'],
            'summary' => $summary,
        ]);
    }

    public function create(Request $request): View
    {
        $quotation = null;

        if ($request->filled('quotation_id')) {
            $quotation = Quotation::with('customer')->find($request->quotation_id);
        }

        return view('installation_jobs.create', [
            'customers' => Customer::orderBy('name')->get(),
            'technicians' => Technician::active()->orderBy('name')->get(),
            'quotation' => $quotation,
        ]);
    }

    public function store(StoreInstallationJobRequest $request): RedirectResponse
    {
        try {

            $job = $this->jobService->store($request->validated());

            return redirect()
                ->route('installation-jobs.show', $job)
                ->with('success', 'Installation Job created successfully.');

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        }
    }

    public function show(InstallationJob $installationJob): View
    {
        $installationJob->load(['customer', 'technician', 'quotation.details', 'creator']);

        return view('installation_jobs.show', ['job' => $installationJob]);
    }

    public function edit(InstallationJob $installationJob): View|RedirectResponse
    {
        if (! $installationJob->isEditable()) {

            return redirect()
                ->route('installation-jobs.show', $installationJob)
                ->with('error', 'Only Scheduled or In Progress jobs can be edited.');

        }

        return view('installation_jobs.edit', [
            'job' => $installationJob,
            'customers' => Customer::orderBy('name')->get(),
            'technicians' => Technician::active()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateInstallationJobRequest $request, InstallationJob $installationJob): RedirectResponse
    {
        try {

            $this->jobService->update($installationJob, $request->validated());

            return redirect()
                ->route('installation-jobs.show', $installationJob)
                ->with('success', 'Installation Job updated successfully.');

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        }
    }

    public function destroy(InstallationJob $installationJob): RedirectResponse
    {
        try {

            $this->jobService->delete($installationJob);

            return redirect()
                ->route('installation-jobs.index')
                ->with('success', 'Installation Job deleted successfully.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function start(InstallationJob $installationJob): RedirectResponse
    {
        try {

            $this->jobService->start($installationJob);

            return back()->with('success', 'Job marked as In Progress.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function complete(InstallationJob $installationJob): RedirectResponse
    {
        try {

            $this->jobService->complete($installationJob);

            return back()->with('success', 'Job marked as Completed.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function cancel(InstallationJob $installationJob): RedirectResponse
    {
        try {

            $this->jobService->cancel($installationJob);

            return back()->with('success', 'Job cancelled.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }
}
