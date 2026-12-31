@extends('adminlte::page')

@section('title', 'Service Reports')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-clipboard-list text-primary mr-2"></i>
        Service Reports
    </h1>

</div>
@stop

@section('content')

<div class="card card-outline card-primary">

    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Date Range</h3>
    </div>

    <form method="GET" action="{{ route('service-reports.index') }}">

        <div class="card-body">

            <div class="row">

                <div class="col-md-3">
                    <label>Date From</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>

                <div class="col-md-3">
                    <label>Date To</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary btn-block"><i class="fas fa-search"></i> Apply</button>
                </div>

            </div>

        </div>

    </form>

</div>

{{-- Quotations --}}
<h5 class="mt-2"><i class="fas fa-file-signature text-muted mr-1"></i> Quotations</h5>

<div class="row">

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner"><h3>{{ $quotationSummary['total'] }}</h3><p>Total Quotations</p></div>
            <div class="icon"><i class="fas fa-file-signature"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $quotationSummary['conversion_rate'] }}%</h3><p>Conversion Rate</p></div>
            <div class="icon"><i class="fas fa-percentage"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner"><h3>{{ number_format($quotationSummary['value'],2) }}</h3><p>Total Quoted Value</p></div>
            <div class="icon"><i class="fas fa-dollar-sign"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ number_format($quotationSummary['accepted_value'],2) }}</h3><p>Accepted Value</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>

</div>

{{-- Installation Jobs --}}
<h5 class="mt-2"><i class="fas fa-tools text-muted mr-1"></i> Installation Jobs</h5>

<div class="row">

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner"><h3>{{ $jobSummary['total'] }}</h3><p>Total Jobs</p></div>
            <div class="icon"><i class="fas fa-tools"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $jobSummary['completed'] }}</h3><p>Completed</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $jobSummary['in_progress'] }}</h3><p>In Progress</p></div>
            <div class="icon"><i class="fas fa-spinner"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $jobSummary['cancelled'] }}</h3><p>Cancelled</p></div>
            <div class="icon"><i class="fas fa-times-circle"></i></div>
        </div>
    </div>

</div>

{{-- Service Tickets --}}
<h5 class="mt-2"><i class="fas fa-headset text-muted mr-1"></i> Service Tickets</h5>

<div class="row">

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner"><h3>{{ $ticketSummary['total'] }}</h3><p>Total Tickets</p></div>
            <div class="icon"><i class="fas fa-headset"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $ticketSummary['open'] }}</h3><p>Open</p></div>
            <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $ticketSummary['resolved'] }}</h3><p>Resolved / Closed</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-dark">
            <div class="inner"><h3>{{ $ticketSummary['urgent'] }}</h3><p>Urgent</p></div>
            <div class="icon"><i class="fas fa-fire"></i></div>
        </div>
    </div>

</div>

{{-- Maintenance --}}
<h5 class="mt-2"><i class="fas fa-calendar-check text-muted mr-1"></i> Maintenance</h5>

<div class="row">

    <div class="col-lg-4 col-md-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $maintenanceSummary['visits_completed'] }}</h3><p>Visits Completed (in range)</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6">
        <div class="small-box bg-info">
            <div class="inner"><h3>{{ $maintenanceSummary['active_schedules'] }}</h3><p>Active Schedules</p></div>
            <div class="icon"><i class="fas fa-calendar-check"></i></div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $maintenanceSummary['due_now'] }}</h3><p>Due Now</p></div>
            <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>

</div>

<div class="row">

    <div class="col-lg-6">

        <div class="card card-outline card-secondary">

            <div class="card-header">
                <h3 class="card-title">Technician Workload (Jobs in range)</h3>
            </div>

            <div class="card-body table-responsive p-0">

                <table class="table table-striped">

                    <thead>
                        <tr>
                            <th>Technician</th>
                            <th class="text-center">Jobs</th>
                        </tr>
                    </thead>

                    <tbody>

                    @forelse($technicianWorkload as $technician)

                        <tr>
                            <td>{{ $technician->name }}</td>
                            <td class="text-center">{{ $technician->jobs_count }}</td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="2" class="text-center text-muted py-3">No data for this range.</td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <div class="col-lg-6">

        <div class="card card-outline card-secondary">

            <div class="card-header">
                <h3 class="card-title">Recently Completed Jobs</h3>
            </div>

            <div class="card-body table-responsive p-0">

                <table class="table table-striped">

                    <thead>
                        <tr>
                            <th>Job No</th>
                            <th>Customer</th>
                            <th>Technician</th>
                        </tr>
                    </thead>

                    <tbody>

                    @forelse($recentCompletedJobs as $job)

                        <tr>
                            <td><a href="{{ route('installation-jobs.show', $job) }}">{{ $job->job_no }}</a></td>
                            <td>{{ optional($job->customer)->name }}</td>
                            <td>{{ optional($job->technician)->name ?? '-' }}</td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">No completed jobs in this range.</td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<div class="card card-outline card-secondary">

    <div class="card-header">
        <h3 class="card-title">Recent Service Tickets</h3>
    </div>

    <div class="card-body table-responsive p-0">

        <table class="table table-striped">

            <thead>
                <tr>
                    <th>Ticket No</th>
                    <th>Subject</th>
                    <th>Customer</th>
                    <th>Technician</th>
                    <th class="text-center">Priority</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>

            <tbody>

            @forelse($recentTickets as $ticket)

                <tr>
                    <td><a href="{{ route('service-tickets.show', $ticket) }}">{{ $ticket->ticket_no }}</a></td>
                    <td>{{ $ticket->subject }}</td>
                    <td>{{ optional($ticket->customer)->name }}</td>
                    <td>{{ optional($ticket->technician)->name ?? '-' }}</td>
                    <td class="text-center">{{ $ticket->priority }}</td>
                    <td class="text-center">{{ $ticket->status }}</td>
                </tr>

            @empty

                <tr>
                    <td colspan="6" class="text-center text-muted py-3">No tickets in this range.</td>
                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

</div>

@stop
