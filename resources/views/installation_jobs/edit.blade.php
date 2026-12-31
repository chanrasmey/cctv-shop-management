@extends('adminlte::page')

@section('title', 'Edit Installation Job')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-tools text-warning"></i>
        Edit Job {{ $job->job_no }}
    </h1>

    <a href="{{ route('installation-jobs.show', $job) }}" class="btn btn-secondary">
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

<form action="{{ route('installation-jobs.update', $job) }}" method="POST">

    @csrf
    @method('PUT')

    <div class="card card-outline card-warning">

        <div class="card-header">
            <h3 class="card-title">Job Details</h3>
        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Customer <span class="text-danger">*</span></label>

                        <select name="customer_id" class="form-control" required>

                            <option value="">-- Select Customer --</option>

                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id', $job->customer_id) == $customer->id)>
                                    {{ $customer->name }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Technician</label>

                        <select name="technician_id" class="form-control">

                            <option value="">-- Unassigned --</option>

                            @foreach($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected(old('technician_id', $job->technician_id) == $technician->id)>
                                    {{ $technician->name }} @if($technician->specialization)({{ $technician->specialization }})@endif
                                </option>
                            @endforeach

                        </select>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Status</label>

                        <select name="status" class="form-control">
                            <option value="Scheduled" @selected(old('status', $job->status) == 'Scheduled')>Scheduled</option>
                            <option value="In Progress" @selected(old('status', $job->status) == 'In Progress')>In Progress</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Scheduled Date <span class="text-danger">*</span></label>

                        <input type="date" name="scheduled_date" class="form-control"
                               value="{{ old('scheduled_date', $job->scheduled_date->toDateString()) }}" required>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Scheduled Time</label>

                        <input type="time" name="scheduled_time" class="form-control"
                               value="{{ old('scheduled_time', $job->scheduled_time ? substr($job->scheduled_time,0,5) : '') }}">

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Installation Address</label>

                <textarea name="address" rows="2" class="form-control">{{ old('address', $job->address) }}</textarea>

            </div>

            <div class="form-group">

                <label>Description / Scope of Work</label>

                <textarea name="description" rows="3" class="form-control">{{ old('description', $job->description) }}</textarea>

            </div>

            <div class="form-group mb-0">

                <label>Remark</label>

                <textarea name="remark" rows="2" class="form-control">{{ old('remark', $job->remark) }}</textarea>

            </div>

        </div>

        <div class="card-footer">

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Job
            </button>

        </div>

    </div>

</form>

@stop
