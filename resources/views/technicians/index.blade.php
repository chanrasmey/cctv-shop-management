@extends('layouts.admin')

@section('page_title', 'Technicians')

@section('content_body')

<div class="card">

    <div class="card-header">

        <h3 class="card-title">Technicians</h3>

        <div class="card-tools">

            <form method="GET" action="{{ route('technicians.index') }}" class="d-flex">

                <input type="text"
                       name="search"
                       class="form-control form-control-sm mr-2"
                       placeholder="Search..."
                       value="{{ request('search') }}">

                <button class="btn btn-info btn-sm mr-2">
                    <i class="fas fa-search"></i>
                </button>

                <a href="{{ route('technicians.create') }}"
                   class="btn btn-primary btn-sm">

                    <i class="fas fa-plus"></i>
                    Add Technician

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

        <table class="table table-bordered table-hover">

            <thead class="thead-light">

                <tr>

                    <th>Code</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Specialization</th>
                    <th>Login Account</th>
                    <th width="100">Status</th>
                    <th width="140">Action</th>

                </tr>

            </thead>

            <tbody>

            @forelse($technicians as $technician)

                <tr>

                    <td>{{ $technician->technician_code }}</td>

                    <td>{{ $technician->name }}</td>

                    <td>{{ $technician->phone ?? '-' }}</td>

                    <td>{{ $technician->specialization ?? '-' }}</td>

                    <td>{{ $technician->user?->email ?? '-' }}</td>

                    <td>

                        @if($technician->status)
                            <span class="badge badge-success">Active</span>
                        @else
                            <span class="badge badge-danger">Inactive</span>
                        @endif

                    </td>

                    <td>

                        <a href="{{ route('technicians.edit', $technician) }}"
                           class="btn btn-warning btn-sm">

                            <i class="fas fa-edit"></i>

                        </a>

                        <form action="{{ route('technicians.destroy', $technician) }}"
                              method="POST"
                              style="display:inline">

                            @csrf
                            @method('DELETE')

                            <button class="btn btn-danger btn-sm"
                                    onclick="return confirm('Delete this technician?')">

                                <i class="fas fa-trash"></i>

                            </button>

                        </form>

                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="7" class="text-center">No technicians found.</td>
                </tr>

            @endforelse

            </tbody>

        </table>

        {{ $technicians->links() }}

    </div>

</div>

@endsection
