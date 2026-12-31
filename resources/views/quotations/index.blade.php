@extends('adminlte::page')

@section('title', 'Quotations')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-file-signature text-primary mr-2"></i>
        Quotations
    </h1>

    <a href="{{ route('quotations.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Quotation
    </a>

</div>
@stop

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row">

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner"><h3>{{ $summary['total'] }}</h3><p>Total Quotations</p></div>
            <div class="icon"><i class="fas fa-file-signature"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $summary['draft'] + $summary['sent'] }}</h3><p>Active (Draft/Sent)</p></div>
            <div class="icon"><i class="fas fa-hourglass-half"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $summary['accepted'] }}</h3><p>Accepted</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner"><h3>{{ number_format($summary['value'],2) }}</h3><p>Total Value</p></div>
            <div class="icon"><i class="fas fa-dollar-sign"></i></div>
        </div>
    </div>

</div>

<div class="card card-outline card-primary">

    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter</h3>
    </div>

    <form method="GET" action="{{ route('quotations.index') }}">

        <div class="card-body">

            <div class="row">

                <div class="col-md-3">
                    <label>Search</label>
                    <input type="text" name="keyword" class="form-control" placeholder="Quotation No or Customer" value="{{ request('keyword') }}">
                </div>

                <div class="col-md-2">
                    <label>Customer</label>
                    <select name="customer_id" class="form-control">
                        <option value="">All</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(request('customer_id') == $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="">All</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') == $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Date From</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>

                <div class="col-md-2">
                    <label>Date To</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>

                <div class="col-md-1 d-flex align-items-end">
                    <button class="btn btn-primary btn-block"><i class="fas fa-search"></i></button>
                </div>

            </div>

        </div>

        @if(request()->anyFilled(['keyword','customer_id','status','date_from','date_to']))
            <div class="card-footer">
                <a href="{{ route('quotations.index') }}" class="btn btn-sm btn-secondary">
                    <i class="fas fa-sync-alt"></i> Reset Filters
                </a>
            </div>
        @endif

    </form>

</div>

<div class="card card-outline card-secondary">

    <div class="card-header">
        <h3 class="card-title">Quotation List</h3>
        <div class="card-tools">
            <span class="badge badge-primary">{{ $quotations->total() }} Record(s)</span>
        </div>
    </div>

    <div class="card-body table-responsive p-0">

        <table class="table table-hover table-striped">

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Quotation No</th>
                    <th>Customer</th>
                    <th>Valid Until</th>
                    <th class="text-right">Grand Total</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" width="160">Action</th>
                </tr>
            </thead>

            <tbody>

            @forelse($quotations as $quotation)

                <tr>
                    <td>{{ $quotation->quotation_date->format('Y-m-d') }}</td>
                    <td><strong>{{ $quotation->quotation_no }}</strong></td>
                    <td>{{ optional($quotation->customer)->name }}</td>
                    <td>{{ optional($quotation->valid_until)->format('Y-m-d') ?? '-' }}</td>
                    <td class="text-right">{{ number_format($quotation->grand_total,2) }}</td>
                    <td class="text-center">

                        @php
                            $badge = match($quotation->status) {
                                'Draft' => 'secondary',
                                'Sent' => 'warning',
                                'Accepted' => 'success',
                                'Rejected' => 'danger',
                                'Expired' => 'dark',
                                default => 'secondary',
                            };
                        @endphp

                        <span class="badge badge-{{ $badge }}">{{ $quotation->status }}</span>

                    </td>
                    <td class="text-center">

                        <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-xs btn-info" title="View">
                            <i class="fas fa-eye"></i>
                        </a>

                        @if($quotation->isEditable())
                            <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-xs btn-warning" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                        @endif

                        <a href="{{ route('quotations.print', $quotation) }}" target="_blank" class="btn btn-xs btn-secondary" title="Print">
                            <i class="fas fa-print"></i>
                        </a>

                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No quotations found.</td>
                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

    @if($quotations->hasPages())
        <div class="card-footer">
            {{ $quotations->withQueryString()->links() }}
        </div>
    @endif

</div>

@stop
