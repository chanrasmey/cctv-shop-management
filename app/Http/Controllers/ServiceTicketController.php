<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceTicketRequest;
use App\Http\Requests\UpdateServiceTicketRequest;
use App\Models\Customer;
use App\Models\InstallationJob;
use App\Models\ServiceTicket;
use App\Models\Technician;
use App\Services\ServiceTickets\ServiceTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ServiceTicketController extends Controller
{
    public function __construct(
        protected ServiceTicketService $ticketService
    ) {}

    public function index(Request $request): View
    {
        $query = ServiceTicket::with(['customer', 'technician', 'installationJob']);

        if ($request->filled('keyword')) {

            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {

                $q->where('ticket_no', 'like', "%{$keyword}%")
                    ->orWhere('subject', 'like', "%{$keyword}%")
                    ->orWhereHas('customer', function ($c) use ($keyword) {
                        $c->where('name', 'like', "%{$keyword}%");
                    });

            });

        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('technician_id')) {
            $query->where('technician_id', $request->technician_id);
        }

        $tickets = $query
            ->latest('reported_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'open' => (clone $query)->where('status', 'Open')->count(),
            'in_progress' => (clone $query)->where('status', 'In Progress')->count(),
            'resolved' => (clone $query)->where('status', 'Resolved')->count(),
            'urgent' => (clone $query)->where('priority', 'Urgent')->whereIn('status', ['Open', 'In Progress'])->count(),
        ];

        return view('service_tickets.index', [
            'tickets' => $tickets,
            'technicians' => Technician::orderBy('name')->get(),
            'statuses' => ['Open', 'In Progress', 'Resolved', 'Closed'],
            'priorities' => ['Low', 'Medium', 'High', 'Urgent'],
            'summary' => $summary,
        ]);
    }

    public function create(Request $request): View
    {
        $installationJob = null;

        if ($request->filled('installation_job_id')) {
            $installationJob = InstallationJob::with('customer')->find($request->installation_job_id);
        }

        return view('service_tickets.create', [
            'customers' => Customer::orderBy('name')->get(),
            'technicians' => Technician::active()->orderBy('name')->get(),
            'installationJob' => $installationJob,
        ]);
    }

    public function store(StoreServiceTicketRequest $request): RedirectResponse
    {
        try {

            $ticket = $this->ticketService->store($request->validated());

            return redirect()
                ->route('service-tickets.show', $ticket)
                ->with('success', 'Service Ticket created successfully.');

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        }
    }

    public function show(ServiceTicket $serviceTicket): View
    {
        $serviceTicket->load(['customer', 'technician', 'installationJob', 'creator']);

        return view('service_tickets.show', ['ticket' => $serviceTicket]);
    }

    public function edit(ServiceTicket $serviceTicket): View|RedirectResponse
    {
        if (! $serviceTicket->isEditable()) {

            return redirect()
                ->route('service-tickets.show', $serviceTicket)
                ->with('error', 'A Closed ticket cannot be edited. Reopen it first.');

        }

        return view('service_tickets.edit', [
            'ticket' => $serviceTicket,
            'customers' => Customer::orderBy('name')->get(),
            'technicians' => Technician::active()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateServiceTicketRequest $request, ServiceTicket $serviceTicket): RedirectResponse
    {
        try {

            $this->ticketService->update($serviceTicket, $request->validated());

            return redirect()
                ->route('service-tickets.show', $serviceTicket)
                ->with('success', 'Service Ticket updated successfully.');

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        }
    }

    public function destroy(ServiceTicket $serviceTicket): RedirectResponse
    {
        try {

            $this->ticketService->delete($serviceTicket);

            return redirect()
                ->route('service-tickets.index')
                ->with('success', 'Service Ticket deleted successfully.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function start(ServiceTicket $serviceTicket): RedirectResponse
    {
        try {

            $this->ticketService->start($serviceTicket);

            return back()->with('success', 'Ticket marked as In Progress.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function resolve(Request $request, ServiceTicket $serviceTicket): RedirectResponse
    {
        try {

            $this->ticketService->resolve($serviceTicket, $request->input('resolution_notes'));

            return back()->with('success', 'Ticket marked as Resolved.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function close(ServiceTicket $serviceTicket): RedirectResponse
    {
        try {

            $this->ticketService->close($serviceTicket);

            return back()->with('success', 'Ticket Closed.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function reopen(ServiceTicket $serviceTicket): RedirectResponse
    {
        try {

            $this->ticketService->reopen($serviceTicket);

            return back()->with('success', 'Ticket reopened.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }
}
