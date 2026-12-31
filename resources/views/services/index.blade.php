@extends('layouts.admin')

@section('page_title', 'Service Catalog')

@section('content_body')

<div class="card">

    <div class="card-header">

        <h3 class="card-title">Service Catalog</h3>

        <div class="card-tools">

            <form method="GET" action="{{ route('services.index') }}" class="d-flex">

                <input type="text"
                       name="search"
                       class="form-control form-control-sm mr-2"
                       placeholder="Search..."
                       value="{{ request('search') }}">

                <button class="btn btn-info btn-sm mr-2">
                    <i class="fas fa-search"></i>
                </button>

                <a href="{{ route('services.create') }}"
                   class="btn btn-primary btn-sm">

                    <i class="fas fa-plus"></i>
                    Add Service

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
                    <th>Category</th>
                    <th class="text-right">Price</th>
                    <th class="text-center">Duration</th>
                    <th width="100">Status</th>
                    <th width="140">Action</th>

                </tr>

            </thead>

            <tbody>

            @forelse($services as $service)

                <tr>

                    <td>{{ $service->service_code }}</td>

                    <td>{{ $service->name }}</td>

                    <td>{{ $service->category ?? '-' }}</td>

                    <td class="text-right">{{ number_format($service->price, 2) }}</td>

                    <td class="text-center">

                        {{ $service->duration_minutes ? $service->duration_minutes.' min' : '-' }}

                    </td>

                    <td>

                        @if($service->status)
                            <span class="badge badge-success">Active</span>
                        @else
                            <span class="badge badge-danger">Inactive</span>
                        @endif

                    </td>

                    <td>

                        <a href="{{ route('services.edit', $service) }}"
                           class="btn btn-warning btn-sm">

                            <i class="fas fa-edit"></i>

                        </a>

                        <form action="{{ route('services.destroy', $service) }}"
                              method="POST"
                              style="display:inline">

                            @csrf
                            @method('DELETE')

                            <button class="btn btn-danger btn-sm"
                                    onclick="return confirm('Delete this service?')">

                                <i class="fas fa-trash"></i>

                            </button>

                        </form>

                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="7" class="text-center">No services found.</td>
                </tr>

            @endforelse

            </tbody>

        </table>

        {{ $services->links() }}

    </div>

</div>

@endsection
