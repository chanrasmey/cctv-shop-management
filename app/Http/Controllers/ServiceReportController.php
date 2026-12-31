<?php

namespace App\Http\Controllers;

use App\Models\InstallationJob;
use App\Models\MaintenanceSchedule;
use App\Models\MaintenanceVisit;
use App\Models\Quotation;
use App\Models\ServiceTicket;
use App\Models\Technician;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceReportController extends Controller
{
    public function index(Request $request): View
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());

        $quotations = Quotation::whereDate('quotation_date', '>=', $dateFrom)->whereDate('quotation_date', '<=', $dateTo);
        $jobs = InstallationJob::whereDate('scheduled_date', '>=', $dateFrom)->whereDate('scheduled_date', '<=', $dateTo);
        $tickets = ServiceTicket::whereDate('reported_date', '>=', $dateFrom)->whereDate('reported_date', '<=', $dateTo);
        $visits = MaintenanceVisit::whereDate('visit_date', '>=', $dateFrom)->whereDate('visit_date', '<=', $dateTo);

        $quotationSummary = [
            'total' => (clone $quotations)->count(),
            'accepted' => (clone $quotations)->where('status', 'Accepted')->count(),
            'rejected' => (clone $quotations)->where('status', 'Rejected')->count(),
            'value' => (float) (clone $quotations)->sum('grand_total'),
            'accepted_value' => (float) (clone $quotations)->where('status', 'Accepted')->sum('grand_total'),
        ];

        // Conversion rate: of quotations that reached a decision (Accepted or
        // Rejected), what share were Accepted.
        $decided = $quotationSummary['accepted'] + $quotationSummary['rejected'];
        $quotationSummary['conversion_rate'] = $decided > 0
            ? round(($quotationSummary['accepted'] / $decided) * 100, 1)
            : 0.0;

        $jobSummary = [
            'total' => (clone $jobs)->count(),
            'completed' => (clone $jobs)->where('status', 'Completed')->count(),
            'in_progress' => (clone $jobs)->where('status', 'In Progress')->count(),
            'cancelled' => (clone $jobs)->where('status', 'Cancelled')->count(),
        ];

        $ticketSummary = [
            'total' => (clone $tickets)->count(),
            'open' => (clone $tickets)->where('status', 'Open')->count(),
            'resolved' => (clone $tickets)->whereIn('status', ['Resolved', 'Closed'])->count(),
            'urgent' => (clone $tickets)->where('priority', 'Urgent')->count(),
        ];

        $maintenanceSummary = [
            'visits_completed' => (clone $visits)->count(),
            'active_schedules' => MaintenanceSchedule::where('status', 'Active')->count(),
            'due_now' => MaintenanceSchedule::due()->count(),
        ];

        $technicianWorkload = Technician::withCount([
            'installationJobs as jobs_count' => fn ($q) => $q->whereDate('scheduled_date', '>=', $dateFrom)->whereDate('scheduled_date', '<=', $dateTo),
        ])
            ->orderByDesc('jobs_count')
            ->limit(10)
            ->get();

        return view('service_reports.index', [
            'filters' => ['date_from' => $dateFrom, 'date_to' => $dateTo],
            'quotationSummary' => $quotationSummary,
            'jobSummary' => $jobSummary,
            'ticketSummary' => $ticketSummary,
            'maintenanceSummary' => $maintenanceSummary,
            'technicianWorkload' => $technicianWorkload,
            'recentCompletedJobs' => (clone $jobs)->with(['customer', 'technician'])->where('status', 'Completed')->latest('scheduled_date')->limit(10)->get(),
            'recentTickets' => (clone $tickets)->with(['customer', 'technician'])->latest('reported_date')->limit(10)->get(),
        ]);
    }
}
