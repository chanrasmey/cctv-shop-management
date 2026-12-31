@extends('layouts.admin')

@section('page_title', 'Add Technician')

@section('content_body')

<div class="card">

    <div class="card-header">
        <h3 class="card-title">Add New Technician</h3>
    </div>

    <form action="{{ route('technicians.store') }}" method="POST">

        @csrf

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Technician Code <span class="text-danger">*</span></label>

                        <input type="text"
                               name="technician_code"
                               class="form-control @error('technician_code') is-invalid @enderror"
                               value="{{ old('technician_code') }}"
                               placeholder="e.g. TECH-001">

                        @error('technician_code')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-8">

                    <div class="form-group">

                        <label>Full Name <span class="text-danger">*</span></label>

                        <input type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}">

                        @error('name')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Phone</label>

                        <input type="text"
                               name="phone"
                               class="form-control"
                               value="{{ old('phone') }}">

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Email</label>

                        <input type="email"
                               name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}">

                        @error('email')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Specialization</label>

                        <input type="text"
                               name="specialization"
                               class="form-control"
                               value="{{ old('specialization') }}"
                               placeholder="e.g. CCTV, Network, Access Control">

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Linked Login Account</label>

                <select name="user_id" class="form-control">

                    <option value="">None</option>

                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>
                            {{ $user->name }} ({{ $user->email }})
                        </option>
                    @endforeach

                </select>

                <small class="form-text text-muted">
                    Optional - only needed if this technician should be able to log in
                    (e.g. to update job status from the field).
                </small>

                @error('user_id')
                    <small class="text-danger d-block">{{ $message }}</small>
                @enderror

            </div>

            <div class="form-group">

                <label>Status</label>

                <select name="status" class="form-control">
                    <option value="1" selected>Active</option>
                    <option value="0">Inactive</option>
                </select>

            </div>

        </div>

        <div class="card-footer">

            <button class="btn btn-primary">
                <i class="fas fa-save"></i>
                Save Technician
            </button>

            <a href="{{ route('technicians.index') }}" class="btn btn-secondary">
                Cancel
            </a>

        </div>

    </form>

</div>

@endsection
