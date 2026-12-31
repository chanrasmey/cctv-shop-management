@extends('adminlte::page')

@section('title', 'Edit Service Ticket')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-headset text-warning"></i>
        Edit Ticket {{ $ticket->ticket_no }}
    </h1>

    <a href="{{ route('service-tickets.show', $ticket) }}" class="btn btn-secondary">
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

<form action="{{ route('service-tickets.update', $ticket) }}" method="POST">

    @csrf
    @method('PUT')

    <div class="card card-outline card-warning">

        <div class="card-header">
            <h3 class="card-title">Ticket Details</h3>
        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Customer <span class="text-danger">*</span></label>

                        <select name="customer_id" class="form-control" required>

                            <option value="">-- Select Customer --</option>

                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id', $ticket->customer_id) == $customer->id)>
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
                                <option value="{{ $technician->id }}" @selected(old('technician_id', $ticket->technician_id) == $technician->id)>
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
                            <option value="Low" @selected(old('priority', $ticket->priority) == 'Low')>Low</option>
                            <option value="Medium" @selected(old('priority', $ticket->priority) == 'Medium')>Medium</option>
                            <option value="High" @selected(old('priority', $ticket->priority) == 'High')>High</option>
                            <option value="Urgent" @selected(old('priority', $ticket->priority) == 'Urgent')>Urgent</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Subject <span class="text-danger">*</span></label>

                        <input type="text" name="subject" class="form-control" value="{{ old('subject', $ticket->subject) }}" required>

                    </div>

                </div>

                <div class="col-md-3">

                    <div class="form-group">

                        <label>Status</label>

                        <select name="status" class="form-control">
                            <option value="Open" @selected(old('status', $ticket->status) == 'Open')>Open</option>
                            <option value="In Progress" @selected(old('status', $ticket->status) == 'In Progress')>In Progress</option>
                            <option value="Resolved" @selected(old('status', $ticket->status) == 'Resolved')>Resolved</option>
                        </select>

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea name="description" rows="3" class="form-control">{{ old('description', $ticket->description) }}</textarea>

            </div>

            <div class="form-group">

                <label>Resolution Notes</label>

                <textarea name="resolution_notes" rows="3" class="form-control">{{ old('resolution_notes', $ticket->resolution_notes) }}</textarea>

            </div>

            <div class="form-group mb-0">

                <label>Remark</label>

                <textarea name="remark" rows="2" class="form-control">{{ old('remark', $ticket->remark) }}</textarea>

            </div>

        </div>

        <div class="card-footer">

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Ticket
            </button>

        </div>

    </div>

</form>

@stop
