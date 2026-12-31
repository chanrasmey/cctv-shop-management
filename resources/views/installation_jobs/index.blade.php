@extends('adminlte::page')

@section('title', 'Installation Jobs')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-tools text-primary mr-2"></i>
        Installation Jobs
    </h1>

    <a href="{{ route('installation-jobs.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Job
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
        <div class="small-box bg-secondary">
            <div class="inner"><h3>{{ $summary['scheduled'] }}</h3><p>Scheduled</p></div>
            <div class="icon"><i class="fas fa-calendar"></i></div>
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
            <div class="inner"><h3>{{ $summary['completed'] }}</h3><p>Completed</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $summary['unassigned'] }}</h3><p>Unassigned</p></div>
            <div class="icon"><i class="fas fa-user-slash"></i></div>
        </div>
    </div>

</div>

<div class="card card-outline card-primary">

    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter</h3>
    </div>

    <form method="GET" action="{{ route('installation-jobs.index') }}">

        <div class="card-body">

            <div class="row">

                <div class="col-md-3">
                    <label>Search</label>
                    <input type="text" name="keyword" class="form-control" placeholder="Job No or Customer" value="{{ request('keyword') }}">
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
                    <label>Date From</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>

                <div class="col-md-2">
                    <label>Date To</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>

                <div class="col-md-1 d-flex align-items-end">
                    <button class="btn btn-primary btn-block"><i class="fas fa-search"></i></button>
                </div>

            </div>

        </div>

        @if(request()->anyFilled(['keyword','technician_id','status','date_from','date_to']))
            <div class="card-footer">
                <a href="{{ route('installation-jobs.index') }}" class="btn btn-sm btn-secondary">
                    <i class="fas fa-sync-alt"></i> Reset Filters
                </a>
            </div>
        @endif

    </form>

</div>

<div class="card card-outline card-secondary">

    <div class="card-header">
        <h3 class="card-title">Job List</h3>
        <div class="card-tools">
            <span class="badge badge-primary">{{ $jobs->total() }} Record(s)</span>
        </div>
    </div>

    <div class="card-body table-responsive p-0">

        <table class="table table-hover table-striped">

            <thead>
                <tr>
                    <th>Scheduled</th>
                    <th>Job No</th>
                    <th>Customer</th>
                    <th>Technician</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" width="140">Action</th>
                </tr>
            </thead>

            <tbody>

            @forelse($jobs as $job)

                <tr>
                    <td>{{ $job->scheduled_date->format('Y-m-d') }} @if($job->scheduled_time) {{ substr($job->scheduled_time,0,5) }} @endif</td>
                    <td><strong>{{ $job->job_no }}</strong></td>
                    <td>{{ optional($job->customer)->name }}</td>
                    <td>{{ optional($job->technician)->name ?? '-' }}</td>
                    <td class="text-center">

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
                    <td class="text-center">

                        <a href="{{ route('installation-jobs.show', $job) }}" class="btn btn-xs btn-info" title="View">
                            <i class="fas fa-eye"></i>
                        </a>

                        @if($job->isEditable())
                            <a href="{{ route('installation-jobs.edit', $job) }}" class="btn btn-xs btn-warning" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                        @endif

                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No installation jobs found.</td>
                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

    @if($jobs->hasPages())
        <div class="card-footer">
            {{ $jobs->withQueryString()->links() }}
        </div>
    @endif

</div>

@stop
