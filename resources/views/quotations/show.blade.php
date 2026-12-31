@extends('adminlte::page')

@section('title', 'Quotation ' . $quotation->quotation_no)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">

    <h1 class="mb-0">
        <i class="fas fa-file-signature text-primary mr-2"></i>
        {{ $quotation->quotation_no }}
    </h1>

    <div>

        @if($quotation->isEditable())
            <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit
            </a>
        @endif

        <a href="{{ route('quotations.print', $quotation) }}" target="_blank" class="btn btn-secondary">
            <i class="fas fa-print"></i> Print
        </a>

        <a href="{{ route('quotations.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>

    </div>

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

    <div class="col-lg-8">

        <div class="card card-outline card-primary">

            <div class="card-header">
                <h3 class="card-title">Quotation Information</h3>
            </div>

            <div class="card-body">

                <table class="table table-borderless mb-0">
                    <tr>
                        <th width="180">Customer</th>
                        <td>{{ optional($quotation->customer)->name }}</td>
                        <th width="180">Status</th>
                        <td>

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
                    </tr>
                    <tr>
                        <th>Quotation Date</th>
                        <td>{{ $quotation->quotation_date->format('Y-m-d') }}</td>
                        <th>Valid Until</th>
                        <td>{{ optional($quotation->valid_until)->format('Y-m-d') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Prepared By</th>
                        <td>{{ optional($quotation->creator)->name }}</td>
                        <th>Created</th>
                        <td>{{ $quotation->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                </table>

            </div>

        </div>

        <div class="card card-outline card-success">

            <div class="card-header">
                <h3 class="card-title">Items</h3>
            </div>

            <div class="card-body table-responsive p-0">

                <table class="table table-striped">

                    <thead>
                        <tr>
                            <th width="40">#</th>
                            <th width="90">Type</th>
                            <th>Description</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Unit Price</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                    @foreach($quotation->details as $detail)

                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <span class="badge badge-{{ $detail->isProduct() ? 'primary' : 'info' }}">
                                    {{ ucfirst($detail->item_type) }}
                                </span>
                            </td>
                            <td>{{ $detail->description }}</td>
                            <td class="text-center">{{ number_format($detail->qty,2) }}</td>
                            <td class="text-right">{{ number_format($detail->unit_price,2) }}</td>
                            <td class="text-right">{{ number_format($detail->subtotal,2) }}</td>
                        </tr>

                    @endforeach

                    </tbody>

                </table>

            </div>

        </div>

        @if($quotation->remark)

            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title">Remark</h3></div>
                <div class="card-body">{{ $quotation->remark }}</div>
            </div>

        @endif

    </div>

    <div class="col-lg-4">

        <div class="card card-outline card-warning">

            <div class="card-header">
                <h3 class="card-title">Summary</h3>
            </div>

            <div class="card-body">

                <table class="table table-borderless mb-0">
                    <tr><th>Subtotal</th><td class="text-right">{{ number_format($quotation->subtotal,2) }}</td></tr>
                    <tr><th>Discount ({{ number_format($quotation->discount_percent,2) }}%)</th><td class="text-right">{{ number_format($quotation->discount_amount,2) }}</td></tr>
                    <tr><th>Tax ({{ number_format($quotation->tax_percent,2) }}%)</th><td class="text-right">{{ number_format($quotation->tax_amount,2) }}</td></tr>
                    <tr class="font-weight-bold"><th>Grand Total</th><td class="text-right">{{ number_format($quotation->grand_total,2) }}</td></tr>
                </table>

            </div>

        </div>

        <div class="card card-outline card-secondary">

            <div class="card-header">
                <h3 class="card-title">Actions</h3>
            </div>

            <div class="card-body">

                @if($quotation->isDraft())

                    <form action="{{ route('quotations.send', $quotation) }}" method="POST" class="mb-2">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-warning btn-block" onclick="return confirm('Mark this quotation as Sent to the customer?')">
                            <i class="fas fa-paper-plane"></i> Mark as Sent
                        </button>
                    </form>

                @elseif($quotation->isSent())

                    <form action="{{ route('quotations.accept', $quotation) }}" method="POST" class="mb-2">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-success btn-block" onclick="return confirm('Mark this quotation as Accepted?')">
                            <i class="fas fa-check"></i> Mark as Accepted
                        </button>
                    </form>

                    <form action="{{ route('quotations.reject', $quotation) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-danger btn-block" onclick="return confirm('Mark this quotation as Rejected?')">
                            <i class="fas fa-times"></i> Mark as Rejected
                        </button>
                    </form>

                @elseif($quotation->isAccepted())

                    @php $existingJob = $quotation->installationJobs->first(); @endphp

                    @if($existingJob)

                        <a href="{{ route('installation-jobs.show', $existingJob) }}" class="btn btn-primary btn-block">
                            <i class="fas fa-tools"></i> View Installation Job ({{ $existingJob->job_no }})
                        </a>

                    @else

                        <a href="{{ route('installation-jobs.create', ['quotation_id' => $quotation->id]) }}" class="btn btn-primary btn-block">
                            <i class="fas fa-tools"></i> Convert to Installation Job
                        </a>

                    @endif

                @else

                    <p class="text-muted mb-0">No further actions available for this quotation's current status.</p>

                @endif

                @if($quotation->isEditable())

                    <hr>

                    <form action="{{ route('quotations.destroy', $quotation) }}" method="POST"
                          onsubmit="return confirm('Delete this quotation? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-block btn-sm">
                            <i class="fas fa-trash"></i> Delete Quotation
                        </button>
                    </form>

                @endif

            </div>

        </div>

    </div>

</div>

@stop
