@extends('adminlte::page')

@section('title', 'Edit Sale')

@section('content_header')

<div class="d-flex justify-content-between align-items-center">

    <h1>

        <i class="fas fa-edit text-warning mr-2"></i>

        Edit Sale

    </h1>

    <div>

        <a href="{{ route('sales.show', $sale) }}"
           class="btn btn-info">

            <i class="fas fa-eye mr-1"></i>

            View

        </a>

        <a href="{{ route('sales.index') }}"
           class="btn btn-secondary">

            <i class="fas fa-arrow-left mr-1"></i>

            Back

        </a>

    </div>

</div>

@stop

@section('content')

@if($errors->any())

    <div class="alert alert-danger">

        <h5>
            <i class="fas fa-ban"></i>
            Please fix the following errors
        </h5>

        <ul class="mb-0">

            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach

        </ul>

    </div>

@endif

<form action="{{ route('sales.update', $sale) }}"
      method="POST"
      id="sale-form"
      autocomplete="off">

    @csrf
    @method('PUT')

    <div class="card card-outline card-info">

        <div class="card-header">

            <h3 class="card-title">
                <i class="fas fa-receipt mr-1"></i>
                Sale Information
            </h3>

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Sale Date</label>

                        <input type="date"
                               name="sale_date"
                               class="form-control"
                               value="{{ old('sale_date', \Illuminate\Support\Carbon::parse($sale->sale_date)->toDateString()) }}"
                               required>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Sale No</label>

                        <input type="text"
                               class="form-control"
                               value="{{ $sale->sale_no }}"
                               readonly>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Invoice No</label>

                        <input type="text"
                               class="form-control"
                               value="{{ $sale->invoice_no }}"
                               readonly>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="row">

        {{-- Left Column --}}
        <div class="col-lg-9">

            @include('sales.partials.customer')

            @include('sales.partials.items')

        </div>

        {{-- Right Column --}}
        <div class="col-lg-3">

            @include('sales.partials.totals')

            @include('sales.partials.payment')

        </div>

    </div>

    <div class="row">

        <div class="col-12">

            <div class="card">

                <div class="card-body text-right">

                    <a href="{{ route('sales.show', $sale) }}"
                       class="btn btn-secondary">

                        <i class="fas fa-times mr-1"></i>

                        Cancel

                    </a>

                    <button type="submit"
                            class="btn btn-primary ml-2">

                        <i class="fas fa-save mr-1"></i>

                        Update Sale

                    </button>

                </div>

            </div>

        </div>

    </div>

</form>

@endsection

@push('css')

<style>

#sale-items-table input[type="number"]{

    min-width:90px;

}

#sale-items-table td{

    vertical-align:middle;

}

#grand_total_display{

    font-size:1.35rem;

    font-weight:bold;

}

#paid_amount{

    font-size:1.15rem;

    font-weight:bold;

}

.select2-container{

    width:100%!important;

}

</style>

@endpush

@include('sales.partials.scripts')
