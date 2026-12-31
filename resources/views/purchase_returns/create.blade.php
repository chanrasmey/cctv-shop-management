@extends('layouts.admin')

@section('page_title', 'Purchase Return')

@section('content_body')

<form
    action="{{ route('purchases.returns.store', $purchase) }}"
    method="POST">

    @csrf

    @include('purchase_returns.partials.header')

    @include('purchase_returns.partials.items')

    @include('purchase_returns.partials.totals')

</form>

@endsection

@section('js')

    @include('purchase_returns.partials.scripts')

@endsection