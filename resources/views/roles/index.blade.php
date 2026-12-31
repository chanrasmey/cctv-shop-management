@extends('layouts.admin')

@section('page_title', 'Role Management')

@section('content_body')

<div class="card">

    <div class="card-header">

        <h3 class="card-title">
            Roles
        </h3>

        <div class="card-tools">

            <form method="GET" action="{{ route('roles.index') }}" class="d-flex">

                <input type="text"
                       name="search"
                       class="form-control form-control-sm mr-2"
                       placeholder="Search..."
                       value="{{ request('search') }}">

                <button class="btn btn-info btn-sm mr-2">
                    <i class="fas fa-search"></i>
                </button>

                <a href="{{ route('roles.create') }}"
                   class="btn btn-primary btn-sm">

                    <i class="fas fa-plus"></i>
                    Add Role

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
                    <th>Role Name</th>
                    <th width="150">Permissions</th>
                    <th width="120">Users</th>
                    <th width="140">Action</th>

                </tr>

            </thead>

            <tbody>

            @forelse($roles as $role)

                <tr>

                    <td>{{ $role->id }}</td>

                    <td>{{ $role->name }}</td>

                    <td>{{ $role->permissions_count }}</td>

                    <td>{{ $role->users_count }}</td>

                    <td>

                        <a href="{{ route('roles.edit', $role) }}"
                           class="btn btn-warning btn-sm">

                            <i class="fas fa-edit"></i>

                        </a>

                        @if($role->name !== 'Admin')

                            <form action="{{ route('roles.destroy', $role) }}"
                                  method="POST"
                                  style="display:inline">

                                @csrf
                                @method('DELETE')

                                <button class="btn btn-danger btn-sm"
                                        onclick="return confirm('Delete this role?')">

                                    <i class="fas fa-trash"></i>

                                </button>

                            </form>

                        @endif

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="5" class="text-center">

                        No roles found.

                    </td>

                </tr>

            @endforelse

            </tbody>

        </table>

        {{ $roles->withQueryString()->links() }}

    </div>

</div>

@endsection
