@extends('adminlte::page')

@section('title', 'Maintenance Schedules')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-calendar-check text-primary mr-2"></i>
        Maintenance Schedules
    </h1>

    <a href="{{ route('maintenance-schedules.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Schedule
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

    <div class="col-lg-4 col-md-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $summary['active'] }}</h3><p>Active</p></div>
            <div class="icon"><i class="fas fa-calendar-check"></i></div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $summary['due'] }}</h3><p>Due Now</p></div>
            <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner"><h3>{{ $summary['paused'] }}</h3><p>Paused</p></div>
            <div class="icon"><i class="fas fa-pause-circle"></i></div>
        </div>
    </div>

</div>

<div class="card card-outline card-primary">

    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter</h3>
    </div>

    <form method="GET" action="{{ route('maintenance-schedules.index') }}">

        <div class="card-body">

            <div class="row">

                <div class="col-md-3">
                    <label>Search</label>
                    <input type="text" name="keyword" class="form-control" placeholder="Schedule No or Customer" value="{{ request('keyword') }}">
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

                    <label>&nbsp;</label>

                    <div class="form-check mt-2">
                        <input type="checkbox" name="due_only" value="1" class="form-check-input" id="due_only"
                               @checked(request('due_only'))>
                        <label class="form-check-label" for="due_only">Due only</label>
                    </div>

                </div>

                <div class="col-md-1 d-flex align-items-end">
                    <button class="btn btn-primary btn-block"><i class="fas fa-search"></i></button>
                </div>

            </div>

        </div>

        @if(request()->anyFilled(['keyword','technician_id','status','due_only']))
            <div class="card-footer">
                <a href="{{ route('maintenance-schedules.index') }}" class="btn btn-sm btn-secondary">
                    <i class="fas fa-sync-alt"></i> Reset Filters
                </a>
            </div>
        @endif

    </form>

</div>

<div class="card card-outline card-secondary">

    <div class="card-header">
        <h3 class="card-title">Schedule List</h3>
        <div class="card-tools">
            <span class="badge badge-primary">{{ $schedules->total() }} Record(s)</span>
        </div>
    </div>

    <div class="card-body table-responsive p-0">

        <table class="table table-hover table-striped">

            <thead>
                <tr>
                    <th>Next Due</th>
                    <th>Schedule No</th>
                    <th>Customer</th>
                    <th>Technician</th>
                    <th>Frequency</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" width="140">Action</th>
                </tr>
            </thead>

            <tbody>

            @forelse($schedules as $schedule)

                <tr>
                    <td>
                        {{ $schedule->next_due_date->format('Y-m-d') }}
                        @if($schedule->isOverdue())
                            <span class="badge badge-danger">Overdue</span>
                        @endif
                    </td>
                    <td><strong>{{ $schedule->schedule_no }}</strong></td>
                    <td>{{ optional($schedule->customer)->name }}</td>
                    <td>{{ optional($schedule->technician)->name ?? '-' }}</td>
                    <td>{{ $schedule->frequency }}</td>
                    <td class="text-center">

                        @php
                            $badge = match($schedule->status) {
                                'Active' => 'success',
                                'Paused' => 'warning',
                                'Cancelled' => 'danger',
                                default => 'secondary',
                            };
                        @endphp

                        <span class="badge badge-{{ $badge }}">{{ $schedule->status }}</span>

                    </td>
                    <td class="text-center">

                        <a href="{{ route('maintenance-schedules.show', $schedule) }}" class="btn btn-xs btn-info" title="View">
                            <i class="fas fa-eye"></i>
                        </a>

                        @if($schedule->isEditable())
                            <a href="{{ route('maintenance-schedules.edit', $schedule) }}" class="btn btn-xs btn-warning" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                        @endif

                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No maintenance schedules found.</td>
                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

    @if($schedules->hasPages())
        <div class="card-footer">
            {{ $schedules->withQueryString()->links() }}
        </div>
    @endif

</div>

@stop
