@extends('layouts.admin')

@section('page_title', 'Edit Role')

@section('content_body')

<div class="card">

    <div class="card-header">
        <h3 class="card-title">Edit Role: {{ $role->name }}</h3>
    </div>

    <form action="{{ route('roles.update', $role) }}" method="POST">

        @csrf
        @method('PUT')

        <div class="card-body">

            <div class="form-group col-md-6 px-0">

                <label>Role Name <span class="text-danger">*</span></label>

                <input type="text"
                       name="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $role->name) }}"
                       @if($role->name === 'Admin') readonly @endif>

                @if($role->name === 'Admin')
                    <small class="text-muted">The Admin role name cannot be changed.</small>
                @endif

                @error('name')
                    <small class="text-danger">{{ $message }}</small>
                @enderror

            </div>

            @include('roles.partials.permissions', [
                'checkedPermissions' => old('permissions', $role->permissions->pluck('name')->all()),
            ])

        </div>

        <div class="card-footer">

            <button class="btn btn-primary">

                <i class="fas fa-save"></i>

                Update Role

            </button>

            <a href="{{ route('roles.index') }}"
               class="btn btn-secondary">

                Cancel

            </a>

        </div>

    </form>

</div>

@endsection
