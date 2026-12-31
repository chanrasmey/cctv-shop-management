<!DOCTYPE html>
<html>

<head>

<meta charset="utf-8">

<title>Sales Return Report</title>

<style>

*{
    box-sizing:border-box;
}

body{
    font-family:DejaVu Sans,sans-serif;
    font-size:11px;
    color:#222;
    margin:25px;
}

.header{
    border-bottom:2px solid #444;
    padding-bottom:12px;
    margin-bottom:20px;
}

.header-table{
    width:100%;
    border-collapse:collapse;
}

.logo{
    width:85px;
    vertical-align:top;
}

.company h2{
    margin:0;
    font-size:22px;
}

.company p{
    margin:2px 0;
    color:#555;
}

.title{
    text-align:center;
    margin:20px 0;
}

.title h3{
    margin:0;
    font-size:20px;
}

.filters{
    width:100%;
    border-collapse:collapse;
    margin-bottom:20px;
}

.filters td{
    border:1px solid #ccc;
    padding:6px 8px;
}

.filters td:first-child{
    width:150px;
    background:#efefef;
    font-weight:bold;
}

.report{
    width:100%;
    border-collapse:collapse;
}

.report th{
    border:1px solid #888;
    background:#efefef;
    padding:7px;
    text-align:center;
}

.report td{
    border:1px solid #ccc;
    padding:6px;
}

.text-center{
    text-align:center;
}

.text-right{
    text-align:right;
}

.summary{
    width:42%;
    margin-left:auto;
    margin-top:25px;
    border-collapse:collapse;
}

.summary td{
    border:1px solid #ccc;
    padding:7px;
}

.summary td:first-child{
    background:#f5f5f5;
    font-weight:bold;
}

.footer{
    position:fixed;
    left:0;
    right:0;
    bottom:0;
    font-size:10px;
    color:#666;
    text-align:center;
}

</style>

</head>

<body>

<div class="header">

<table class="header-table">

<tr>

<td class="logo">

@if(!empty($company?->logo))

<img
    src="{{ $company->logo_path }}"
    width="75">

@endif

</td>

<td class="company">

<h2>{{ $company->company_name ?? config('app.name') }}</h2>

<p>{{ $company->address ?? '' }}</p>

<p>Phone : {{ $company->phone ?? '-' }}</p>

<p>Email : {{ $company->email ?? '-' }}</p>

</td>

</tr>

</table>

</div>

<div class="title">

<h3>Sales Return Report</h3>

<div>

Generated :

{{ $generated->format('Y-m-d H:i:s') }}

</div>

</div>

<table class="filters">

<tr>
<td>Date From</td>
<td>{{ $filters['date_from'] ?? 'All' }}</td>
</tr>

<tr>
<td>Date To</td>
<td>{{ $filters['date_to'] ?? 'All' }}</td>
</tr>

<tr>

<td>Customer</td>

<td>

{{
optional(
$customers->firstWhere(
'id',
$filters['customer_id'] ?? null
)
)->name
?? 'All Customers'
}}

</td>

</tr>

<tr>

<td>Status</td>

<td>{{ $filters['status'] ?? 'All Status' }}</td>

</tr>

</table>

<table class="report">

<thead>

<tr>

<th>Date</th>
<th>Return No</th>
<th>Invoice No</th>
<th>Customer</th>
<th>Qty</th>
<th>Refund</th>
<th>Status</th>

</tr>

</thead>

<tbody>
@forelse($returns as $return)

<tr>

    <td class="text-center">
        {{ optional($return->return_date)->format('Y-m-d') }}
    </td>

    <td>
        {{ $return->return_no }}
    </td>

    <td>
        {{ $return->sale->invoice_no ?? '-' }}
    </td>

    <td>
        {{ $return->customer->name ?? 'Walk-in Customer' }}
    </td>

    <td class="text-center">
        {{ $return->details->sum('qty') }}
    </td>

    <td class="text-right">
        {{ number_format($return->subtotal,2) }}
    </td>

    <td class="text-center">
        {{ $return->status }}
    </td>

</tr>

@empty

<tr>

    <td colspan="7"
        class="text-center"
        style="padding:20px;">

        No sales return records found.

    </td>

</tr>

@endforelse

</tbody>

</table>

<table class="summary">

<tr>

    <td>Total Returns</td>

    <td class="text-right">
        {{ number_format($summary['returns']) }}
    </td>

</tr>

<tr>

    <td>Total Items</td>

    <td class="text-right">
        {{ number_format($summary['items']) }}
    </td>

</tr>

<tr>

    <td>Refund Amount</td>

    <td class="text-right">

        <strong>

            {{ number_format($summary['refund'],2) }}

        </strong>

    </td>

</tr>

</table>

<div class="footer">

    <div>

        Generated on

        {{ $generated->format('Y-m-d H:i:s') }}

    </div>

    <div style="margin-top:4px;">

        {{ $company->company_name ?? config('app.name') }}

    </div>

    <div style="margin-top:4px;">

        Sales Return Report

    </div>

</div>

</body>

</html>
