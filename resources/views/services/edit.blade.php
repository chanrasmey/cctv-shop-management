@extends('layouts.admin')

@section('page_title', 'Edit Service')

@section('content_body')

<div class="card">

    <div class="card-header">
        <h3 class="card-title">Edit Service</h3>
    </div>

    <form action="{{ route('services.update', $service) }}" method="POST">

        @csrf
        @method('PUT')

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Service Code <span class="text-danger">*</span></label>

                        <input type="text"
                               name="service_code"
                               class="form-control @error('service_code') is-invalid @enderror"
                               value="{{ old('service_code', $service->service_code) }}">

                        @error('service_code')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-8">

                    <div class="form-group">

                        <label>Service Name <span class="text-danger">*</span></label>

                        <input type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $service->name) }}">

                        @error('name')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea name="description"
                          rows="3"
                          class="form-control">{{ old('description', $service->description) }}</textarea>

            </div>

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Category</label>

                        <input type="text"
                               name="category"
                               class="form-control"
                               value="{{ old('category', $service->category) }}">

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Price <span class="text-danger">*</span></label>

                        <input type="number"
                               name="price"
                               step="0.01"
                               min="0"
                               class="form-control @error('price') is-invalid @enderror"
                               value="{{ old('price', $service->price) }}">

                        @error('price')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Estimated Duration (minutes)</label>

                        <input type="number"
                               name="duration_minutes"
                               min="1"
                               class="form-control @error('duration_minutes') is-invalid @enderror"
                               value="{{ old('duration_minutes', $service->duration_minutes) }}">

                        @error('duration_minutes')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Status</label>

                <select name="status" class="form-control">

                    <option value="1" {{ $service->status ? 'selected' : '' }}>
                        Active
                    </option>

                    <option value="0" {{ !$service->status ? 'selected' : '' }}>
                        Inactive
                    </option>

                </select>

            </div>

        </div>

        <div class="card-footer">

            <button class="btn btn-success">
                <i class="fas fa-save"></i>
                Update Service
            </button>

            <a href="{{ route('services.index') }}" class="btn btn-secondary">
                Cancel
            </a>

        </div>

    </form>

</div>

@endsection
