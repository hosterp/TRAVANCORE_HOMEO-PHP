@extends('layouts.pharmacy')

@section('title', $item->exists ? 'Edit Supplier' : 'New Supplier')

@section('content')
@php
    $displayName = old('name', $item->exists ? explode(',', (string) $item->name)[0] : $item->name) ?: 'New';
@endphp
<div class="odoo-form-page">
    @include('pharmacy.masters._flash')
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="btn-ghost" href="{{ route('masters.suppliers.index') }}">Back</a>
            <a class="odoo-btn-new" href="{{ route('masters.suppliers.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.suppliers.index') }}">Supplier</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.suppliers.update', $item) : route('masters.suppliers.store') }}"
          class="odoo-form-sheet-wrap"
          id="supplier-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <h2 class="odoo-sheet-heading">{{ $item->exists ? 'Edit Supplier' : 'Create Supplier' }}</h2>

            <div class="customer-form-grid">
                <div class="customer-form-col">
                    <h3 class="customer-form-section-title">Basic</h3>
                    <div class="form-row">
                        <label for="name">Name</label>
                        <input id="name" name="name" value="{{ old('name', $item->exists ? explode(',', (string) $item->name)[0] : $item->name) }}" required autofocus>
                    </div>
                    <div class="form-row">
                        <label for="place">Place</label>
                        <input id="place" name="place" value="{{ old('place', $item->place) }}">
                    </div>
                    <div class="form-row">
                        <label for="state">State</label>
                        <select id="state" name="state">
                            <option value="">— Select state —</option>
                            @foreach ($states as $stateName)
                                <option value="{{ $stateName }}" @selected(old('state', $item->state) === $stateName)>{{ $stateName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="address">Address</label>
                        <textarea id="address" name="address">{{ old('address', $item->address) }}</textarea>
                    </div>
                    <div class="form-row">
                        <label for="mobile">Mobile</label>
                        <input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}">
                    </div>
                    <div class="form-row">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $item->email) }}">
                    </div>
                </div>

                <div class="customer-form-col">
                    <h3 class="customer-form-section-title">Registration</h3>
                    <div class="form-row">
                        <label for="reg_no">Reg No</label>
                        <input id="reg_no" name="reg_no" value="{{ old('reg_no', $item->reg_no) }}">
                    </div>
                    <div class="form-row">
                        <label for="dl_no">DL No</label>
                        <input id="dl_no" name="dl_no" value="{{ old('dl_no', $item->dl_no) }}">
                    </div>
                    <div class="form-row">
                        <label for="gst_no">GST No</label>
                        <input id="gst_no" name="gst_no" value="{{ old('gst_no', $item->gst_no) }}">
                    </div>
                    <div class="form-row checkboxes">
                        <label><input type="checkbox" name="is_b2b" value="1" @checked(old('is_b2b', $item->is_b2b))> B2B</label>
                        <label><input type="checkbox" name="is_b2c" value="1" @checked(old('is_b2c', $item->is_b2c))> B2C</label>
                        <label><input type="checkbox" name="is_interstate" value="1" @checked(old('is_interstate', $item->is_interstate))> Interstate</label>
                    </div>
                </div>

                <div class="customer-form-col">
                    <h3 class="customer-form-section-title">Credit &amp; Discount</h3>
                    <div class="form-row">
                        <label for="credit_limit_amount">Credit Limit Amount</label>
                        <input id="credit_limit_amount" type="number" step="0.01" min="0" name="credit_limit_amount" value="{{ old('credit_limit_amount', $item->credit_limit_amount ?? 0) }}">
                    </div>
                    <div class="form-row">
                        <label for="credit_limit_days">Credit Limit Days</label>
                        <input id="credit_limit_days" type="number" min="0" name="credit_limit_days" value="{{ old('credit_limit_days', $item->credit_limit_days ?? 0) }}">
                    </div>
                    <div class="form-row">
                        <label for="discount_category_id">Discount Category</label>
                        <select id="discount_category_id" name="discount_category_id">
                            <option value="">—</option>
                            @foreach ($discounts as $discount)
                                <option value="{{ $discount->id }}" @selected(old('discount_category_id', $item->discount_category_id) == $discount->id)>{{ $discount->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="odoo-form-actions" style="margin-top:1rem">
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </div>
    </form>
</div>
@endsection
