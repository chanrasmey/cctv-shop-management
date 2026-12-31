@extends('layouts.admin')

@section('page_title', 'Create Role')

@section('content_body')

<div class="card">

    <div class="card-header">
        <h3 class="card-title">Create New Role</h3>
    </div>

    <form action="{{ route('roles.store') }}" method="POST">

        @csrf

        <div class="card-body">

            <div class="form-group col-md-6 px-0">

                <label>Role Name <span class="text-danger">*</span></label>

                <input type="text"
                       name="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name') }}"
                       placeholder="e.g. Warehouse Staff">

                @error('name')
                    <small class="text-danger">{{ $message }}</small>
                @enderror

            </div>

            @include('roles.partials.permissions', ['checkedPermissions' => old('permissions', [])])

        </div>

        <div class="card-footer">

            <button class="btn btn-primary">

                <i class="fas fa-save"></i>

                Save Role

            </button>

            <a href="{{ route('roles.index') }}"
               class="btn btn-secondary">

                Cancel

            </a>

        </div>

    </form>

</div>

@endsection
