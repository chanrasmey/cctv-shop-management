@extends('layouts.admin')

@section('page_title', 'User Management')

@section('content_body')

<div class="card">

    <div class="card-header">

        <h3 class="card-title">
            Users
        </h3>

        <div class="card-tools">

            <form method="GET" action="{{ route('users.index') }}" class="d-flex">

                <input type="text"
                       name="search"
                       class="form-control form-control-sm mr-2"
                       placeholder="Search name or email..."
                       value="{{ request('search') }}">

                <button class="btn btn-info btn-sm mr-2">
                    <i class="fas fa-search"></i>
                </button>

                <a href="{{ route('users.create') }}"
                   class="btn btn-primary btn-sm">

                    <i class="fas fa-plus"></i>
                    Add User

                </a>

            </form>

        </div>

    </div>

    <div class="card-body table-responsive">

        @if(session('success'))

            <div class="alert alert-success">

                {{ session('success') }}

            </div>

        @endif

        @if(session('error'))

            <div class="alert alert-danger">

                {{ session('error') }}

            </div>

        @endif

        <table class="table table-bordered table-hover">

            <thead class="thead-light">

                <tr>

                    <th width="70">ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Roles</th>
                    <th width="120">Status</th>
                    <th width="140">Action</th>

                </tr>

            </thead>

            <tbody>

            @forelse($users as $user)

                <tr>

                    <td>{{ $user->id }}</td>

                    <td>{{ $user->name }}</td>

                    <td>{{ $user->email }}</td>

                    <td>

                        @forelse($user->roles as $role)

                            <span class="badge badge-info">{{ $role->name }}</span>

                        @empty

                            <span class="text-muted">No role assigned</span>

                        @endforelse

                    </td>

                    <td>

                        @if($user->is_active)

                            <span class="badge badge-success">Active</span>

                        @else

                            <span class="badge badge-danger">Inactive</span>

                        @endif

                    </td>

                    <td>

                        <a href="{{ route('users.edit', $user) }}"
                           class="btn btn-warning btn-sm">

                            <i class="fas fa-edit"></i>

                        </a>

                        @if($user->id !== auth()->id())

                            <form action="{{ route('users.destroy', $user) }}"
                                  method="POST"
                                  style="display:inline">

                                @csrf
                                @method('DELETE')

                                <button class="btn btn-danger btn-sm"
                                        onclick="return confirm('Delete this user?')">

                                    <i class="fas fa-trash"></i>

                                </button>

                            </form>

                        @endif

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="6" class="text-center">

                        No users found.

                    </td>

                </tr>

            @endforelse

            </tbody>

        </table>

        {{ $users->withQueryString()->links() }}

    </div>

</div>

@endsection
