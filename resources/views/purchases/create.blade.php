@extends('layouts.admin')

@section('page_title', 'Create Purchase')

@section('content_body')

@if(session('error'))
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <strong>Please fix the following errors:</strong>
        <ul class="mb-0 mt-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="alert alert-info">
    <i class="fas fa-info-circle mr-1"></i>
    You can buy existing products or click <strong>Add New Product</strong> below to register new products directly during purchase. When status is <strong>Completed</strong>, products and stock are added automatically for sales.
</div>

<form action="{{ route('purchases.store') }}" method="POST">

    @csrf

    @include('purchases.partials.header')

    @include('purchases.partials.items')

    @include('purchases.partials.totals')

</form>

@endsection

@section('js')

    @include('purchases.partials.scripts')

@endsection
