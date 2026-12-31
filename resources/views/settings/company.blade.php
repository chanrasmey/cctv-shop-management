@extends('adminlte::page')

@section('title', 'Company Settings')

@section('content_header')

<div class="d-flex justify-content-between align-items-center">

    <h1 class="m-0">

        <i class="fas fa-building mr-2"></i>

        Company Settings

    </h1>

</div>

@stop

@section('content')

@if(session('success'))

<div class="alert alert-success">

    {{ session('success') }}

</div>

@endif

@if($errors->any())

<div class="alert alert-danger">

    <h5>
        <i class="fas fa-ban"></i>
        Please fix the following errors before saving
    </h5>

    <ul class="mb-0">

        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach

    </ul>

</div>

@endif

<form
    action="{{ route('settings.company.update') }}"
    method="POST"
    enctype="multipart/form-data">

    @csrf
    @method('PUT')

    <div class="card">

        <div class="card-header">

            <h3 class="card-title">

                General Information

            </h3>

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Company Name</label>

                        <input
                            type="text"
                            name="company_name"
                            class="form-control"
                            value="{{ old('company_name',$setting->company_name) }}">

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Khmer Company Name</label>

                        <input
                            type="text"
                            name="company_name_kh"
                            class="form-control"
                            value="{{ old('company_name_kh',$setting->company_name_kh) }}">

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Owner</label>

                        <input
                            type="text"
                            name="owner_name"
                            class="form-control"
                            value="{{ old('owner_name',$setting->owner_name) }}">

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Phone</label>

                        <input
                            type="text"
                            name="phone"
                            class="form-control"
                            value="{{ old('phone',$setting->phone) }}">

                    </div>

                </div>

                <div class="col-md-12">

                    <div class="form-group">

                        <label>Address</label>

                        <textarea
                            name="address"
                            rows="3"
                            class="form-control">{{ old('address',$setting->address) }}</textarea>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="card">

        <div class="card-header">

            <h3 class="card-title">

                Contact

            </h3>

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Email</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="{{ old('email',$setting->email) }}">

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Website</label>

                        <input
                            type="text"
                            name="website"
                            class="form-control"
                            value="{{ old('website',$setting->website) }}">

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Mobile</label>

                        <input
                            type="text"
                            name="mobile"
                            class="form-control"
                            value="{{ old('mobile',$setting->mobile) }}">

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Telegram</label>

                        <input
                            type="text"
                            name="telegram"
                            class="form-control"
                            value="{{ old('telegram',$setting->telegram) }}">

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Facebook</label>

                        <input
                            type="text"
                            name="facebook"
                            class="form-control"
                            value="{{ old('facebook',$setting->facebook) }}">

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="card">

        <div class="card-header">

            <h3 class="card-title">

                Legal & Registration

            </h3>

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Tax Number (VATTIN)</label>

                        <input
                            type="text"
                            name="tax_number"
                            class="form-control"
                            value="{{ old('tax_number',$setting->tax_number) }}">

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="form-group">

                        <label>Business Registration No.</label>

                        <input
                            type="text"
                            name="business_registration"
                            class="form-control"
                            value="{{ old('business_registration',$setting->business_registration) }}">

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="card">

        <div class="card-header">

            <h3 class="card-title">

                Invoice & Currency

            </h3>

            <small class="text-muted">
                These fields are required - the page cannot save without them.
            </small>

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Invoice Prefix <span class="text-danger">*</span></label>

                        <input
                            type="text"
                            name="invoice_prefix"
                            class="form-control @error('invoice_prefix') is-invalid @enderror"
                            value="{{ old('invoice_prefix',$setting->invoice_prefix) }}"
                            required>

                        @error('invoice_prefix')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Purchase Prefix <span class="text-danger">*</span></label>

                        <input
                            type="text"
                            name="purchase_prefix"
                            class="form-control @error('purchase_prefix') is-invalid @enderror"
                            value="{{ old('purchase_prefix',$setting->purchase_prefix) }}"
                            required>

                        @error('purchase_prefix')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Quotation Prefix <span class="text-danger">*</span></label>

                        <input
                            type="text"
                            name="quotation_prefix"
                            class="form-control @error('quotation_prefix') is-invalid @enderror"
                            value="{{ old('quotation_prefix',$setting->quotation_prefix) }}"
                            required>

                        @error('quotation_prefix')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Currency Code <span class="text-danger">*</span></label>

                        <input
                            type="text"
                            name="currency"
                            class="form-control @error('currency') is-invalid @enderror"
                            value="{{ old('currency',$setting->currency) }}"
                            placeholder="USD"
                            required>

                        @error('currency')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Currency Symbol <span class="text-danger">*</span></label>

                        <input
                            type="text"
                            name="currency_symbol"
                            class="form-control @error('currency_symbol') is-invalid @enderror"
                            value="{{ old('currency_symbol',$setting->currency_symbol) }}"
                            placeholder="$"
                            required>

                        @error('currency_symbol')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="form-group">

                        <label>Timezone <span class="text-danger">*</span></label>

                        <input
                            type="text"
                            name="timezone"
                            class="form-control @error('timezone') is-invalid @enderror"
                            value="{{ old('timezone',$setting->timezone) }}"
                            placeholder="Asia/Phnom_Penh"
                            required>

                        @error('timezone')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="card">

        <div class="card-header">

            <h3 class="card-title">

                Invoice Text

            </h3>

        </div>

        <div class="card-body">

            <div class="form-group">

                <label>Invoice Footer</label>

                <textarea
                    name="invoice_footer"
                    rows="2"
                    class="form-control">{{ old('invoice_footer',$setting->invoice_footer) }}</textarea>

            </div>

            <div class="form-group">

                <label>Warranty Policy</label>

                <textarea
                    name="warranty_policy"
                    rows="2"
                    class="form-control">{{ old('warranty_policy',$setting->warranty_policy) }}</textarea>

            </div>

            <div class="form-group mb-0">

                <label>Receipt Note</label>

                <textarea
                    name="receipt_note"
                    rows="2"
                    class="form-control">{{ old('receipt_note',$setting->receipt_note) }}</textarea>

            </div>

        </div>

    </div>

    <div class="card">

        <div class="card-header">

            <h3 class="card-title">

                Logo

            </h3>

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    @if($setting->logo)

                        <img
                            src="{{ $setting->logo_url }}"
                            class="img-fluid border mb-3">

                    @endif

                    <input
                        type="file"
                        name="logo"
                        class="form-control">

                </div>

                <div class="col-md-4">

                    @if($setting->favicon)

                        <img
                            src="{{ $setting->favicon_url }}"
                            class="img-fluid border mb-3">

                    @endif

                    <input
                        type="file"
                        name="favicon"
                        class="form-control">

                </div>

            </div>

        </div>

    </div>

    <div class="card">

        <div class="card-body">

            <div class="form-check">

                <input
                    type="hidden"
                    name="is_active"
                    value="0">

                <input
                    type="checkbox"
                    class="form-check-input"
                    id="is_active"
                    name="is_active"
                    value="1"
                    @checked(old('is_active', $setting->is_active))>

                <label class="form-check-label" for="is_active">
                    Company profile is active
                </label>

            </div>

        </div>

        <div class="card-footer text-right">

            <button
                class="btn btn-primary">

                <i class="fas fa-save"></i>

                Save Settings

            </button>

        </div>

    </div>

</form>

@stop