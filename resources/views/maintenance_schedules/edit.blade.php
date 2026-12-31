@extends('adminlte::page')

@section('title', 'Edit Maintenance Schedule')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-calendar-check text-warning"></i>
        Edit Schedule {{ $schedule->schedule_no }}
    </h1>

    <a href="{{ route('maintenance-schedules.show', $schedule) }}" class="btn btn-secondary">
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

<form action="{{ route('maintenance-schedules.update', $schedule) }}" method="POST">

    @csrf
    @method('PUT')

    <div class="card card-outline card-warning">

        <div class="card-header">
            <h3 class="card-title">Schedule Details</h3>
        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Customer <span class="text-danger">*</span></label>

                        <select name="customer_id" class="form-control" required>

                            <option value="">-- Select Customer --</option>

                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id', $schedule->customer_id) == $customer->id)>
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
                                <option value="{{ $technician->id }}" @selected(old('technician_id', $schedule->technician_id) == $technician->id)>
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
                            <option value="Monthly" @selected(old('frequency', $schedule->frequency) == 'Monthly')>Monthly</option>
                            <option value="Quarterly" @selected(old('frequency', $schedule->frequency) == 'Quarterly')>Quarterly</option>
                            <option value="Semi-Annually" @selected(old('frequency', $schedule->frequency) == 'Semi-Annually')>Semi-Annually</option>
                            <option value="Annually" @selected(old('frequency', $schedule->frequency) == 'Annually')>Annually</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Next Due Date <span class="text-danger">*</span></label>

                        <input type="date" name="next_due_date" class="form-control"
                               value="{{ old('next_due_date', $schedule->next_due_date->toDateString()) }}" required>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Status</label>

                        <select name="status" class="form-control">
                            <option value="Active" @selected(old('status', $schedule->status) == 'Active')>Active</option>
                            <option value="Paused" @selected(old('status', $schedule->status) == 'Paused')>Paused</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea name="description" rows="3" class="form-control">{{ old('description', $schedule->description) }}</textarea>

            </div>

            <div class="form-group mb-0">

                <label>Remark</label>

                <textarea name="remark" rows="2" class="form-control">{{ old('remark', $schedule->remark) }}</textarea>

            </div>

        </div>

        <div class="card-footer">

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Schedule
            </button>

        </div>

    </div>

</form>

@stop
