@extends('layouts.admin')

@section('page_title', 'Edit User')

@section('content_body')

<div class="card">

    <div class="card-header">
        <h3 class="card-title">Edit User: {{ $user->name }}</h3>
    </div>

    <form action="{{ route('users.update', $user) }}" method="POST">

        @csrf
        @method('PUT')

        <div class="card-body">

            <div class="row">

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Name <span class="text-danger">*</span></label>

                        <input type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $user->name) }}">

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
                               value="{{ old('email', $user->email) }}">

                        @error('email')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-md-6">

                    <div class="form-group">

                        <label>New Password</label>

                        <input type="password"
                               name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Leave blank to keep current password">

                        @error('password')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Confirm New Password</label>

                        <input type="password"
                               name="password_confirmation"
                               class="form-control">

                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Status</label>

                @if($user->id === auth()->id())

                    <input type="hidden" name="is_active" value="1">

                    <p class="form-control-plaintext">

                        <span class="badge badge-success">Active</span>

                        <small class="text-muted d-block">
                            You cannot deactivate your own account.
                        </small>

                    </p>

                @else

                    <select name="is_active" class="form-control">

                        <option value="1" @selected(old('is_active', $user->is_active))>Active</option>
                        <option value="0" @selected(! old('is_active', $user->is_active))>Inactive</option>

                    </select>

                @endif

            </div>

            <div class="form-group">

                <label>Roles</label>

                <div>

                    @php
                        $currentRoleNames = old('roles', $user->roles->pluck('name')->all());
                    @endphp

                    @forelse($roles as $role)

                        <div class="form-check form-check-inline">

                            <input class="form-check-input"
                                   type="checkbox"
                                   name="roles[]"
                                   id="role-{{ $role->id }}"
                                   value="{{ $role->name }}"
                                   @checked(collect($currentRoleNames)->contains($role->name))>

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

                Update User

            </button>

            <a href="{{ route('users.index') }}"
               class="btn btn-secondary">

                Cancel

            </a>

        </div>

    </form>

</div>

@endsection
