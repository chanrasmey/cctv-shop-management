@extends('adminlte::page')

@section('title', 'New Installation Job')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <div>
        <h1 class="mb-1">
            <i class="fas fa-tools text-primary"></i>
            New Installation Job
        </h1>
        @if($quotation)
            <small class="text-muted">Converting Quotation {{ $quotation->quotation_no }}</small>
        @endif
    </div>

    <a href="{{ route('installation-jobs.index') }}" class="btn btn-secondary">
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

@if($quotation)

    <div class="alert alert-info">
        <i class="fas fa-file-signature"></i>
        Creating this job from Quotation <strong>{{ $quotation->quotation_no }}</strong>
        ({{ optional($quotation->customer)->name }}, {{ number_format($quotation->grand_total,2) }})
    </div>

@endif

<form action="{{ route('installation-jobs.store') }}" method="POST">

    @csrf

    @if($quotation)
        <input type="hidden" name="quotation_id" value="{{ $quotation->id }}">
    @endif

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">Job Details</h3>
        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Customer <span class="text-danger">*</span></label>

                        <select name="customer_id" class="form-control" required @if($quotation) disabled @endif>

                            <option value="">-- Select Customer --</option>

                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}"
                                    @selected(old('customer_id', $quotation?->customer_id) == $customer->id)>
                                    {{ $customer->name }}
                                </option>
                            @endforeach

                        </select>

                        @if($quotation)
                            <input type="hidden" name="customer_id" value="{{ $quotation->customer_id }}">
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

                        <label>Status</label>

                        <select name="status" class="form-control">
                            <option value="Scheduled" selected>Scheduled</option>
                            <option value="In Progress">In Progress</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Scheduled Date <span class="text-danger">*</span></label>

                        <input type="date" name="scheduled_date" class="form-control"
                               value="{{ old('scheduled_date', now()->addDay()->toDateString()) }}" required>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Scheduled Time</label>

                        <input type="time" name="scheduled_time" class="form-control" value="{{ old('scheduled_time') }}">

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Installation Address</label>

                <textarea name="address" rows="2" class="form-control"
                          placeholder="Leave blank to use the customer's address on file">{{ old('address', optional($quotation?->customer)->address) }}</textarea>

            </div>

            <div class="form-group">

                <label>Description / Scope of Work</label>

                <textarea name="description" rows="3" class="form-control">{{ old('description', $quotation ? $quotation->details->map(fn($d) => $d->description . ' x' . $d->qty)->implode(', ') : '') }}</textarea>

            </div>

            <div class="form-group mb-0">

                <label>Remark</label>

                <textarea name="remark" rows="2" class="form-control">{{ old('remark') }}</textarea>

            </div>

        </div>

        <div class="card-footer">

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Job
            </button>

        </div>

    </div>

</form>

@stop
