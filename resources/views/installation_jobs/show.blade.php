@extends('adminlte::page')

@section('title', 'Job ' . $job->job_no)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-tools text-primary mr-2"></i>
        {{ $job->job_no }}
    </h1>

    <div>

        @if($job->isEditable())
            <a href="{{ route('installation-jobs.edit', $job) }}" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit
            </a>
        @endif

        <a href="{{ route('installation-jobs.index') }}" class="btn btn-secondary">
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
                <h3 class="card-title">Job Information</h3>
            </div>

            <div class="card-body">

                <table class="table table-borderless mb-0">
                    <tr>
                        <th width="180">Customer</th>
                        <td>{{ optional($job->customer)->name }}</td>
                        <th width="180">Status</th>
                        <td>

                            @php
                                $badge = match($job->status) {
                                    'Scheduled' => 'secondary',
                                    'In Progress' => 'warning',
                                    'Completed' => 'success',
                                    'Cancelled' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp

                            <span class="badge badge-{{ $badge }}">{{ $job->status }}</span>

                        </td>
                    </tr>
                    <tr>
                        <th>Technician</th>
                        <td>{{ optional($job->technician)->name ?? 'Unassigned' }}</td>
                        <th>From Quotation</th>
                        <td>
                            @if($job->quotation)
                                <a href="{{ route('quotations.show', $job->quotation) }}">{{ $job->quotation->quotation_no }}</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Scheduled Date</th>
                        <td>{{ $job->scheduled_date->format('Y-m-d') }} @if($job->scheduled_time) {{ substr($job->scheduled_time,0,5) }} @endif</td>
                        <th>Completed Date</th>
                        <td>{{ optional($job->completed_date)->format('Y-m-d') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Address</th>
                        <td colspan="3">{{ $job->address ?? '-' }}</td>
                    </tr>
                </table>

            </div>

        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header"><h3 class="card-title">Description / Scope of Work</h3></div>
            <div class="card-body">{{ $job->description ?? '-' }}</div>
        </div>

        @if($job->remark)

            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title">Remark</h3></div>
                <div class="card-body">{{ $job->remark }}</div>
            </div>

        @endif

    </div>

    <div class="col-lg-4">

        <div class="card card-outline card-warning">

            <div class="card-header">
                <h3 class="card-title">Actions</h3>
            </div>

            <div class="card-body">

                @if($job->isScheduled())

                    <form action="{{ route('installation-jobs.start', $job) }}" method="POST" class="mb-2">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-warning btn-block">
                            <i class="fas fa-play"></i> Start Job
                        </button>
                    </form>

                @endif

                @if($job->isScheduled() || $job->isInProgress())

                    <form action="{{ route('installation-jobs.complete', $job) }}" method="POST" class="mb-2"
                          onsubmit="return confirm('Mark this job as Completed?')">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-success btn-block">
                            <i class="fas fa-check"></i> Mark as Completed
                        </button>
                    </form>

                    <form action="{{ route('installation-jobs.cancel', $job) }}" method="POST"
                          onsubmit="return confirm('Cancel this job?')">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-outline-danger btn-block">
                            <i class="fas fa-times"></i> Cancel Job
                        </button>
                    </form>

                @else

                    @if($job->isCompleted())

                        <a href="{{ route('service-tickets.create', ['installation_job_id' => $job->id]) }}" class="btn btn-primary btn-block mb-2">
                            <i class="fas fa-headset"></i> Raise Service Ticket
                        </a>

                        <a href="{{ route('maintenance-schedules.create', ['installation_job_id' => $job->id]) }}" class="btn btn-outline-primary btn-block mb-2">
                            <i class="fas fa-calendar-check"></i> Schedule Maintenance
                        </a>

                    @endif

                    <p class="text-muted mb-0">No further actions available for this job's current status.</p>

                @endif

                @if($job->isEditable())

                    <hr>

                    <form action="{{ route('installation-jobs.destroy', $job) }}" method="POST"
                          onsubmit="return confirm('Delete this job? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-block btn-sm">
                            <i class="fas fa-trash"></i> Delete Job
                        </button>
                    </form>

                @endif

            </div>

        </div>

    </div>

</div>

@stop
