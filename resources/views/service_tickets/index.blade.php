@extends('adminlte::page')

@section('title', 'Service Tickets')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-headset text-primary mr-2"></i>
        Service Tickets
    </h1>

    <a href="{{ route('service-tickets.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Ticket
    </a>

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

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $summary['open'] }}</h3><p>Open</p></div>
            <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $summary['in_progress'] }}</h3><p>In Progress</p></div>
            <div class="icon"><i class="fas fa-spinner"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $summary['resolved'] }}</h3><p>Resolved</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-dark">
            <div class="inner"><h3>{{ $summary['urgent'] }}</h3><p>Urgent (Open)</p></div>
            <div class="icon"><i class="fas fa-fire"></i></div>
        </div>
    </div>

</div>

<div class="card card-outline card-primary">

    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter</h3>
    </div>

    <form method="GET" action="{{ route('service-tickets.index') }}">

        <div class="card-body">

            <div class="row">

                <div class="col-md-3">
                    <label>Search</label>
                    <input type="text" name="keyword" class="form-control" placeholder="Ticket No, Subject or Customer" value="{{ request('keyword') }}">
                </div>

                <div class="col-md-2">
                    <label>Technician</label>
                    <select name="technician_id" class="form-control">
                        <option value="">All</option>
                        @foreach($technicians as $technician)
                            <option value="{{ $technician->id }}" @selected(request('technician_id') == $technician->id)>{{ $technician->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="">All</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') == $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Priority</label>
                    <select name="priority" class="form-control">
                        <option value="">All</option>
                        @foreach($priorities as $priority)
                            <option value="{{ $priority }}" @selected(request('priority') == $priority)>{{ $priority }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-1 d-flex align-items-end">
                    <button class="btn btn-primary btn-block"><i class="fas fa-search"></i></button>
                </div>

            </div>

        </div>

        @if(request()->anyFilled(['keyword','technician_id','status','priority']))
            <div class="card-footer">
                <a href="{{ route('service-tickets.index') }}" class="btn btn-sm btn-secondary">
                    <i class="fas fa-sync-alt"></i> Reset Filters
                </a>
            </div>
        @endif

    </form>

</div>

<div class="card card-outline card-secondary">

    <div class="card-header">
        <h3 class="card-title">Ticket List</h3>
        <div class="card-tools">
            <span class="badge badge-primary">{{ $tickets->total() }} Record(s)</span>
        </div>
    </div>

    <div class="card-body table-responsive p-0">

        <table class="table table-hover table-striped">

            <thead>
                <tr>
                    <th>Reported</th>
                    <th>Ticket No</th>
                    <th>Subject</th>
                    <th>Customer</th>
                    <th>Technician</th>
                    <th class="text-center">Priority</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" width="140">Action</th>
                </tr>
            </thead>

            <tbody>

            @forelse($tickets as $ticket)

                <tr>
                    <td>{{ $ticket->reported_date->format('Y-m-d') }}</td>
                    <td><strong>{{ $ticket->ticket_no }}</strong></td>
                    <td>{{ $ticket->subject }}</td>
                    <td>{{ optional($ticket->customer)->name }}</td>
                    <td>{{ optional($ticket->technician)->name ?? '-' }}</td>
                    <td class="text-center">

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
                    <td class="text-center">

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
                    <td class="text-center">

                        <a href="{{ route('service-tickets.show', $ticket) }}" class="btn btn-xs btn-info" title="View">
                            <i class="fas fa-eye"></i>
                        </a>

                        @if($ticket->isEditable())
                            <a href="{{ route('service-tickets.edit', $ticket) }}" class="btn btn-xs btn-warning" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                        @endif

                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="8" class="text-center text-muted py-4">No service tickets found.</td>
                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

    @if($tickets->hasPages())
        <div class="card-footer">
            {{ $tickets->withQueryString()->links() }}
        </div>
    @endif

</div>

@stop
