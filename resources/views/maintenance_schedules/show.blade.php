@extends('adminlte::page')

@section('title', 'Schedule ' . $schedule->schedule_no)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-calendar-check text-primary mr-2"></i>
        {{ $schedule->schedule_no }}
    </h1>

    <div>

        @if($schedule->isEditable())
            <a href="{{ route('maintenance-schedules.edit', $schedule) }}" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit
            </a>
        @endif

        <a href="{{ route('maintenance-schedules.index') }}" class="btn btn-secondary">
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
                <h3 class="card-title">Schedule Information</h3>
            </div>

            <div class="card-body">

                <table class="table table-borderless mb-0">
                    <tr>
                        <th width="180">Customer</th>
                        <td>{{ optional($schedule->customer)->name }}</td>
                        <th width="180">Status</th>
                        <td>

                            @php
                                $badge = match($schedule->status) {
                                    'Active' => 'success',
                                    'Paused' => 'warning',
                                    'Cancelled' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp

                            <span class="badge badge-{{ $badge }}">{{ $schedule->status }}</span>

                            @if($schedule->isOverdue())
                                <span class="badge badge-danger">Overdue</span>
                            @endif

                        </td>
                    </tr>
                    <tr>
                        <th>Technician</th>
                        <td>{{ optional($schedule->technician)->name ?? 'Unassigned' }}</td>
                        <th>Frequency</th>
                        <td>{{ $schedule->frequency }}</td>
                    </tr>
                    <tr>
                        <th>Next Due Date</th>
                        <td>{{ $schedule->next_due_date->format('Y-m-d') }}</td>
                        <th>Last Visit</th>
                        <td>{{ optional($schedule->last_visit_date)->format('Y-m-d') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Related Job</th>
                        <td colspan="3">
                            @if($schedule->installationJob)
                                <a href="{{ route('installation-jobs.show', $schedule->installationJob) }}">{{ $schedule->installationJob->job_no }}</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                </table>

            </div>

        </div>

        @if($schedule->description)

            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title">Description</h3></div>
                <div class="card-body">{{ $schedule->description }}</div>
            </div>

        @endif

        <div class="card card-outline card-success">

            <div class="card-header">
                <h3 class="card-title">Visit History</h3>
            </div>

            <div class="card-body table-responsive p-0">

                <table class="table table-striped">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Technician</th>
                            <th>Notes</th>
                        </tr>
                    </thead>

                    <tbody>

                    @forelse($schedule->visits as $visit)

                        <tr>
                            <td>{{ $visit->visit_date->format('Y-m-d') }}</td>
                            <td>{{ optional($visit->technician)->name ?? '-' }}</td>
                            <td>{{ $visit->notes ?? '-' }}</td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">No visits logged yet.</td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <div class="col-lg-4">

        <div class="card card-outline card-warning">

            <div class="card-header">
                <h3 class="card-title">Actions</h3>
            </div>

            <div class="card-body">

                @if($schedule->isActive())

                    <form action="{{ route('maintenance-schedules.log-visit', $schedule) }}" method="POST" class="mb-3">

                        @csrf
                        @method('PATCH')

                        <div class="form-group">
                            <label>Visit Date</label>
                            <input type="date" name="visit_date" class="form-control" value="{{ now()->toDateString() }}">
                        </div>

                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="What was done during this visit?"></textarea>
                        </div>

                        <button class="btn btn-success btn-block">
                            <i class="fas fa-check"></i> Log Visit
                        </button>

                    </form>

                    <form action="{{ route('maintenance-schedules.pause', $schedule) }}" method="POST" class="mb-2">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-outline-secondary btn-block">
                            <i class="fas fa-pause"></i> Pause Schedule
                        </button>
                    </form>

                @elseif($schedule->isPaused())

                    <form action="{{ route('maintenance-schedules.resume', $schedule) }}" method="POST" class="mb-2">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-success btn-block">
                            <i class="fas fa-play"></i> Resume Schedule
                        </button>
                    </form>

                @endif

                @if(!$schedule->isCancelled())

                    <form action="{{ route('maintenance-schedules.cancel', $schedule) }}" method="POST"
                          onsubmit="return confirm('Cancel this maintenance schedule?')">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-outline-danger btn-block">
                            <i class="fas fa-times"></i> Cancel Schedule
                        </button>
                    </form>

                @endif

                @if($schedule->isEditable() && $schedule->visits->isEmpty())

                    <hr>

                    <form action="{{ route('maintenance-schedules.destroy', $schedule) }}" method="POST"
                          onsubmit="return confirm('Delete this schedule? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-block btn-sm">
                            <i class="fas fa-trash"></i> Delete Schedule
                        </button>
                    </form>

                @endif

            </div>

        </div>

    </div>

</div>

@stop
