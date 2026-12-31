<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>Quotation {{ $quotation->quotation_no }}</title>

<style>

body{
    font-family: DejaVu Sans, sans-serif;
    font-size:12px;
    color:#222;
}

.header{
    border-bottom:2px solid #000;
    padding-bottom:10px;
    margin-bottom:20px;
}

.company{
    float:left;
    width:60%;
}

.document{
    float:right;
    width:40%;
    text-align:right;
}

.clear{
    clear:both;
}

table{
    width:100%;
    border-collapse:collapse;
}

th{
    background:#f2f2f2;
}

th,
td{
    border:1px solid #444;
    padding:6px;
}

.text-end{
    text-align:right;
}

.text-center{
    text-align:center;
}

.info-table td{
    border:none;
    padding:3px;
}

.summary{
    margin-top:20px;
    width:35%;
    float:right;
}

.clear-both{
    clear:both;
}

</style>

</head>

<body>

<div class="header">

<div class="company">

<h2>{{ $company?->company_name }}</h2>

<div>{{ $company?->address }}</div>

<div>Tel: {{ $company?->phone }}</div>

<div>Email: {{ $company?->email }}</div>

</div>

<div class="document">

<h2>QUOTATION</h2>

<strong>{{ $quotation->quotation_no }}</strong>

</div>

<div class="clear"></div>

</div>

<table class="info-table">

<tr>
<td width="20%">Customer</td>
<td width="30%">{{ optional($quotation->customer)->name }}</td>
<td width="20%">Quotation Date</td>
<td>{{ $quotation->quotation_date->format('d-m-Y') }}</td>
</tr>

<tr>
<td>Phone</td>
<td>{{ optional($quotation->customer)->phone }}</td>
<td>Valid Until</td>
<td>{{ optional($quotation->valid_until)->format('d-m-Y') ?? '-' }}</td>
</tr>

</table>

<br>

<table>

<thead>
<tr>
<th width="40">#</th>
<th width="70">Type</th>
<th>Description</th>
<th width="80">Qty</th>
<th width="110">Unit Price</th>
<th width="120">Subtotal</th>
</tr>
</thead>

<tbody>

@foreach($quotation->details as $detail)

<tr>
<td class="text-center">{{ $loop->iteration }}</td>
<td class="text-center">{{ ucfirst($detail->item_type) }}</td>
<td>{{ $detail->description }}</td>
<td class="text-center">{{ number_format($detail->qty,2) }}</td>
<td class="text-end">{{ number_format($detail->unit_price,2) }}</td>
<td class="text-end">{{ number_format($detail->subtotal,2) }}</td>
</tr>

@endforeach

</tbody>

</table>

<div class="summary">

<table>

<tr><th width="50%">Subtotal</th><td class="text-end">{{ number_format($quotation->subtotal,2) }}</td></tr>
<tr><th>Discount ({{ number_format($quotation->discount_percent,2) }}%)</th><td class="text-end">{{ number_format($quotation->discount_amount,2) }}</td></tr>
<tr><th>Tax ({{ number_format($quotation->tax_percent,2) }}%)</th><td class="text-end">{{ number_format($quotation->tax_amount,2) }}</td></tr>
<tr><th>Grand Total</th><td class="text-end"><strong>{{ number_format($quotation->grand_total,2) }}</strong></td></tr>

</table>

</div>

<div class="clear-both"></div>

@if(!empty($quotation->remark))

<br><br>

<strong>Remark</strong>
<p>{{ $quotation->remark }}</p>

@endif

<br><br><br>

<table style="border:none;">
<tr>
<td style="border:none; text-align:center; width:33%;">______________________<br><br>Prepared By<br>{{ optional($quotation->creator)->name }}</td>
<td style="border:none; text-align:center; width:33%;">______________________<br><br>Customer Signature</td>
<td style="border:none; text-align:center; width:33%;">______________________<br><br>Approved By</td>
</tr>
</table>

<script>
window.onload = function () { window.print(); };
</script>

</body>

</html>
