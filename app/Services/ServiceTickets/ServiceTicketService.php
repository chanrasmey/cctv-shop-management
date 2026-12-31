<?php

namespace App\Services\ServiceTickets;

use App\Models\ServiceTicket;
use App\Services\Shared\NumberGeneratorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ServiceTicketService
{
    public function generateTicketNumber(): string
    {
        return NumberGeneratorService::generate(
            'TKT',
            ServiceTicket::class,
            'ticket_no'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): ServiceTicket
    {
        return ServiceTicket::create([
            'ticket_no' => $this->generateTicketNumber(),
            'customer_id' => $data['customer_id'],
            'installation_job_id' => $data['installation_job_id'] ?? null,
            'technician_id' => $data['technician_id'] ?? null,
            'subject' => $data['subject'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? 'Medium',
            'status' => $data['status'] ?? 'Open',
            'reported_date' => $data['reported_date'] ?? now()->toDateString(),
            'remark' => $data['remark'] ?? null,
            'created_by' => Auth::id(),
        ])->load(['customer', 'technician', 'installationJob']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ServiceTicket $ticket, array $data): ServiceTicket
    {
        if ($ticket->isClosed()) {

            throw ValidationException::withMessages([
                'status' => 'A Closed ticket cannot be edited. Reopen it first.',
            ]);

        }

        $ticket->update([
            'customer_id' => $data['customer_id'],
            'installation_job_id' => $data['installation_job_id'] ?? null,
            'technician_id' => $data['technician_id'] ?? null,
            'subject' => $data['subject'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? $ticket->priority,
            'status' => $data['status'] ?? $ticket->status,
            'resolution_notes' => $data['resolution_notes'] ?? $ticket->resolution_notes,
            'remark' => $data['remark'] ?? null,
        ]);

        return $ticket->fresh(['customer', 'technician', 'installationJob']);
    }

    public function start(ServiceTicket $ticket): ServiceTicket
    {
        if (! $ticket->isOpen()) {

            throw ValidationException::withMessages([
                'status' => 'Only an Open ticket can be started.',
            ]);

        }

        $ticket->update(['status' => 'In Progress']);

        return $ticket;
    }

    public function resolve(ServiceTicket $ticket, ?string $resolutionNotes = null): ServiceTicket
    {
        if (! in_array($ticket->status, ['Open', 'In Progress'], true)) {

            throw ValidationException::withMessages([
                'status' => 'Only an Open or In Progress ticket can be marked Resolved.',
            ]);

        }

        $ticket->update([
            'status' => 'Resolved',
            'resolved_date' => now()->toDateString(),
            'resolution_notes' => $resolutionNotes ?? $ticket->resolution_notes,
        ]);

        return $ticket;
    }

    public function close(ServiceTicket $ticket): ServiceTicket
    {
        if (! $ticket->isResolved()) {

            throw ValidationException::withMessages([
                'status' => 'Only a Resolved ticket can be Closed.',
            ]);

        }

        $ticket->update(['status' => 'Closed']);

        return $ticket;
    }

    /**
     * Reopen a Resolved or Closed ticket back to Open - the issue
     * recurred or wasn't actually fixed.
     */
    public function reopen(ServiceTicket $ticket): ServiceTicket
    {
        if (! in_array($ticket->status, ['Resolved', 'Closed'], true)) {

            throw ValidationException::withMessages([
                'status' => 'Only a Resolved or Closed ticket can be reopened.',
            ]);

        }

        $ticket->update([
            'status' => 'Open',
            'resolved_date' => null,
        ]);

        return $ticket;
    }

    public function delete(ServiceTicket $ticket): void
    {
        if ($ticket->isClosed()) {

            throw ValidationException::withMessages([
                'status' => 'A Closed ticket cannot be deleted.',
            ]);

        }

        $ticket->delete();
    }
}
