@extends('adminlte::page')

@section('title', 'New Service Ticket')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <div>
        <h1 class="mb-1">
            <i class="fas fa-headset text-primary"></i>
            New Service Ticket
        </h1>
        @if($installationJob)
            <small class="text-muted">Related to Job {{ $installationJob->job_no }}</small>
        @endif
    </div>

    <a href="{{ route('service-tickets.index') }}" class="btn btn-secondary">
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
        Raising a ticket for Installation Job <strong>{{ $installationJob->job_no }}</strong>
        ({{ optional($installationJob->customer)->name }})
    </div>

@endif

<form action="{{ route('service-tickets.store') }}" method="POST">

    @csrf

    @if($installationJob)
        <input type="hidden" name="installation_job_id" value="{{ $installationJob->id }}">
    @endif

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">Ticket Details</h3>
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

                        <label>Priority</label>

                        <select name="priority" class="form-control">
                            <option value="Low" @selected(old('priority') == 'Low')>Low</option>
                            <option value="Medium" @selected(old('priority', 'Medium') == 'Medium')>Medium</option>
                            <option value="High" @selected(old('priority') == 'High')>High</option>
                            <option value="Urgent" @selected(old('priority') == 'Urgent')>Urgent</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Subject <span class="text-danger">*</span></label>

                        <input type="text" name="subject" class="form-control" value="{{ old('subject') }}"
                               placeholder="e.g. Camera 3 not recording" required>

                    </div>

                </div>

                <div class="col-md-3">

                    <div class="form-group">

                        <label>Reported Date</label>

                        <input type="date" name="reported_date" class="form-control"
                               value="{{ old('reported_date', now()->toDateString()) }}">

                    </div>

                </div>

                <div class="col-md-3">

                    <div class="form-group">

                        <label>Status</label>

                        <select name="status" class="form-control">
                            <option value="Open" selected>Open</option>
                            <option value="In Progress">In Progress</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>

            </div>

            <div class="form-group mb-0">

                <label>Remark</label>

                <textarea name="remark" rows="2" class="form-control">{{ old('remark') }}</textarea>

            </div>

        </div>

        <div class="card-footer">

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Ticket
            </button>

        </div>

    </div>

</form>

@stop
