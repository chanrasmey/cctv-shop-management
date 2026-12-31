@extends('adminlte::page')

@section('title', 'New Maintenance Schedule')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <div>
        <h1 class="mb-1">
            <i class="fas fa-calendar-check text-primary"></i>
            New Maintenance Schedule
        </h1>
        @if($installationJob)
            <small class="text-muted">Related to Job {{ $installationJob->job_no }}</small>
        @endif
    </div>

    <a href="{{ route('maintenance-schedules.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left mr-1"></i>
        Back
    </a>

</div>
@stop

@section('content')

@if($errors->any())

    <div class="alert alert-danger">
        <strong>Please fix the following:</strong>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>

@endif

@if($installationJob)

    <div class="alert alert-info">
        <i class="fas fa-tools"></i>
        Scheduling maintenance for Installation Job <strong>{{ $installationJob->job_no }}</strong>
        ({{ optional($installationJob->customer)->name }})
    </div>

@endif

<form action="{{ route('maintenance-schedules.store') }}" method="POST">

    @csrf

    @if($installationJob)
        <input type="hidden" name="installation_job_id" value="{{ $installationJob->id }}">
    @endif

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">Schedule Details</h3>
        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Customer <span class="text-danger">*</span></label>

                        <select name="customer_id" class="form-control" required @if($installationJob) disabled @endif>

                            <option value="">-- Select Customer --</option>

                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}"
                                    @selected(old('customer_id', $installationJob?->customer_id) == $customer->id)>
                                    {{ $customer->name }}
                                </option>
                            @endforeach

                        </select>

                        @if($installationJob)
                            <input type="hidden" name="customer_id" value="{{ $installationJob->customer_id }}">
                        @endif

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Technician</label>

                        <select name="technician_id" class="form-control">

                            <option value="">-- Unassigned --</option>

                            @foreach($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected(old('technician_id') == $technician->id)>
                                    {{ $technician->name }} @if($technician->specialization)({{ $technician->specialization }})@endif
                                </option>
                            @endforeach

                        </select>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Frequency <span class="text-danger">*</span></label>

                        <select name="frequency" class="form-control" required>
                            <option value="Monthly" @selected(old('frequency') == 'Monthly')>Monthly</option>
                            <option value="Quarterly" @selected(old('frequency', 'Quarterly') == 'Quarterly')>Quarterly</option>
                            <option value="Semi-Annually" @selected(old('frequency') == 'Semi-Annually')>Semi-Annually</option>
                            <option value="Annually" @selected(old('frequency') == 'Annually')>Annually</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Start Date</label>

                        <input type="date" name="start_date" class="form-control"
                               value="{{ old('start_date', now()->toDateString()) }}">

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>First Due Date <span class="text-danger">*</span></label>

                        <input type="date" name="next_due_date" class="form-control"
                               value="{{ old('next_due_date', now()->addMonths(3)->toDateString()) }}" required>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Status</label>

                        <select name="status" class="form-control">
                            <option value="Active" selected>Active</option>
                            <option value="Paused">Paused</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea name="description" rows="3" class="form-control"
                          placeholder="e.g. Quarterly cleaning and inspection of all cameras and DVR">{{ old('description') }}</textarea>

            </div>

            <div class="form-group mb-0">

                <label>Remark</label>

                <textarea name="remark" rows="2" class="form-control">{{ old('remark') }}</textarea>

            </div>

        </div>

        <div class="card-footer">

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Schedule
            </button>

        </div>

    </div>

</form>

@stop
