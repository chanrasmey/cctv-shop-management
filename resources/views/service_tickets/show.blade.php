@extends('adminlte::page')

@section('title', 'Ticket ' . $ticket->ticket_no)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-headset text-primary mr-2"></i>
        {{ $ticket->ticket_no }}
    </h1>

    <div>

        @if($ticket->isEditable())
            <a href="{{ route('service-tickets.edit', $ticket) }}" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit
            </a>
        @endif

        <a href="{{ route('service-tickets.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>

    </div>

</div>
@stop

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row">

    <div class="col-lg-8">

        <div class="card card-outline card-primary">

            <div class="card-header">
                <h3 class="card-title">{{ $ticket->subject }}</h3>
            </div>

            <div class="card-body">

                <table class="table table-borderless mb-0">
                    <tr>
                        <th width="180">Customer</th>
                        <td>{{ optional($ticket->customer)->name }}</td>
                        <th width="180">Status</th>
                        <td>

                            @php
                                $badge = match($ticket->status) {
                                    'Open' => 'danger',
                                    'In Progress' => 'warning',
                                    'Resolved' => 'success',
                                    'Closed' => 'dark',
                                    default => 'secondary',
                                };
                            @endphp

                            <span class="badge badge-{{ $badge }}">{{ $ticket->status }}</span>

                        </td>
                    </tr>
                    <tr>
                        <th>Technician</th>
                        <td>{{ optional($ticket->technician)->name ?? 'Unassigned' }}</td>
                        <th>Priority</th>
                        <td>

                            @php
                                $priorityBadge = match($ticket->priority) {
                                    'Low' => 'secondary',
                                    'Medium' => 'info',
                                    'High' => 'warning',
                                    'Urgent' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp

                            <span class="badge badge-{{ $priorityBadge }}">{{ $ticket->priority }}</span>

                        </td>
                    </tr>
                    <tr>
                        <th>Reported Date</th>
                        <td>{{ $ticket->reported_date->format('Y-m-d') }}</td>
                        <th>Resolved Date</th>
                        <td>{{ optional($ticket->resolved_date)->format('Y-m-d') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Related Job</th>
                        <td colspan="3">
                            @if($ticket->installationJob)
                                <a href="{{ route('installation-jobs.show', $ticket->installationJob) }}">{{ $ticket->installationJob->job_no }}</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                </table>

            </div>

        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header"><h3 class="card-title">Description</h3></div>
            <div class="card-body">{{ $ticket->description ?? '-' }}</div>
        </div>

        @if($ticket->resolution_notes)

            <div class="card card-outline card-success">
                <div class="card-header"><h3 class="card-title">Resolution Notes</h3></div>
                <div class="card-body">{{ $ticket->resolution_notes }}</div>
            </div>

        @endif

        @if($ticket->remark)

            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title">Remark</h3></div>
                <div class="card-body">{{ $ticket->remark }}</div>
            </div>

        @endif

    </div>

    <div class="col-lg-4">

        <div class="card card-outline card-warning">

            <div class="card-header">
                <h3 class="card-title">Actions</h3>
            </div>

            <div class="card-body">

                @if($ticket->isOpen())

                    <form action="{{ route('service-tickets.start', $ticket) }}" method="POST" class="mb-2">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-warning btn-block">
                            <i class="fas fa-play"></i> Start Working
                        </button>
                    </form>

                @endif

                @if($ticket->isOpen() || $ticket->isInProgress())

                    <form action="{{ route('service-tickets.resolve', $ticket) }}" method="POST" class="mb-2">
                        @csrf
                        @method('PATCH')

                        <div class="form-group">
                            <label>Resolution Notes</label>
                            <textarea name="resolution_notes" rows="2" class="form-control" placeholder="What was done to fix it?"></textarea>
                        </div>

                        <button class="btn btn-success btn-block">
                            <i class="fas fa-check"></i> Mark as Resolved
                        </button>
                    </form>

                @endif

                @if($ticket->isResolved())

                    <form action="{{ route('service-tickets.close', $ticket) }}" method="POST" class="mb-2">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-dark btn-block">
                            <i class="fas fa-lock"></i> Close Ticket
                        </button>
                    </form>

                @endif

                @if($ticket->isResolved() || $ticket->isClosed())

                    <form action="{{ route('service-tickets.reopen', $ticket) }}" method="POST" class="mb-2"
                          onsubmit="return confirm('Reopen this ticket?')">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-outline-secondary btn-block">
                            <i class="fas fa-undo"></i> Reopen Ticket
                        </button>
                    </form>

                @endif

                @if($ticket->isEditable())

                    <hr>

                    <form action="{{ route('service-tickets.destroy', $ticket) }}" method="POST"
                          onsubmit="return confirm('Delete this ticket? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-block btn-sm">
                            <i class="fas fa-trash"></i> Delete Ticket
                        </button>
                    </form>

                @endif

            </div>

        </div>

    </div>

</div>

@stop
