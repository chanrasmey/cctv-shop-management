@extends('layouts.admin')

@section('page_title', 'Create User')

@section('content_body')

<div class="card">

    <div class="card-header">
        <h3 class="card-title">Create New User</h3>
    </div>

    <form action="{{ route('users.store') }}" method="POST">

        @csrf

        <div class="card-body">

            <div class="row">

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Name <span class="text-danger">*</span></label>

                        <input type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="Full name">

                        @error('name')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Email <span class="text-danger">*</span></label>

                        <input type="email"
                               name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}"
                               placeholder="name@example.com">

                        @error('email')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Password <span class="text-danger">*</span></label>

                        <input type="password"
                               name="password"
                               class="form-control @error('password') is-invalid @enderror">

                        @error('password')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Confirm Password <span class="text-danger">*</span></label>

                        <input type="password"
                               name="password_confirmation"
                               class="form-control">

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Status</label>

                <select name="is_active" class="form-control">

                    <option value="1" selected>Active</option>
                    <option value="0">Inactive</option>

                </select>

            </div>

            <div class="form-group">

                <label>Roles</label>

                <div>

                    @forelse($roles as $role)

                        <div class="form-check form-check-inline">

                            <input class="form-check-input"
                                   type="checkbox"
                                   name="roles[]"
                                   id="role-{{ $role->id }}"
                                   value="{{ $role->name }}"
                                   @checked(collect(old('roles', []))->contains($role->name))>

                            <label class="form-check-label" for="role-{{ $role->id }}">
                                {{ $role->name }}
                            </label>

                        </div>

                    @empty

                        <p class="text-muted mb-0">
                            No roles have been created yet.
                            <a href="{{ route('roles.create') }}">Create one</a>.
                        </p>

                    @endforelse

                </div>

                @error('roles')
                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                @enderror

            </div>

        </div>

        <div class="card-footer">

            <button class="btn btn-primary">

                <i class="fas fa-save"></i>

                Save User

            </button>

            <a href="{{ route('users.index') }}"
               class="btn btn-secondary">

                Cancel

            </a>

        </div>

    </form>

</div>

@endsection
