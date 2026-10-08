@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Supplier' : 'New Supplier')
@section('content')
<div class="list-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Supplier</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.suppliers.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
<form method="post" action="{{ $item->exists ? route('masters.suppliers.update', $item) : route('masters.suppliers.store') }}" class="master-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="form-row"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $item->exists ? explode(',', $item->name)[0] : $item->name) }}" required></div>
        <div class="form-row"><label for="place">Place</label><input id="place" name="place" value="{{ old('place', $item->place) }}"></div>
        <div class="form-row checkboxes">
            <label><input type="checkbox" name="is_b2b" value="1" @checked(old('is_b2b', $item->is_b2b))> B2B</label>
            <label><input type="checkbox" name="is_b2c" value="1" @checked(old('is_b2c', $item->is_b2c))> B2C</label>
        </div>
        <div class="form-row"><label for="gst_no">GST No</label><input id="gst_no" name="gst_no" value="{{ old('gst_no', $item->gst_no) }}"></div>
        <div class="form-row"><label for="address">Address</label><textarea id="address" name="address">{{ old('address', $item->address) }}</textarea></div>
        <div class="form-row"><label for="mobile">Mobile</label><input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}"></div>
        <div class="form-row"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $item->email) }}"></div>
        <div class="form-row"><label for="credit_limit_amount">Credit Limit Amount</label><input id="credit_limit_amount" type="number" step="0.01" name="credit_limit_amount" value="{{ old('credit_limit_amount', $item->credit_limit_amount) }}"></div>
        <div class="form-row"><label for="credit_limit_days">Credit Limit Days</label><input id="credit_limit_days" type="number" name="credit_limit_days" value="{{ old('credit_limit_days', $item->credit_limit_days) }}"></div>
        <div class="form-row">
            <label for="discount_category_id">Discount Category</label>
            <select id="discount_category_id" name="discount_category_id">
                <option value="">—</option>
                @foreach ($discounts as $discount)
                    <option value="{{ $discount->id }}" @selected(old('discount_category_id', $item->discount_category_id) == $discount->id)>{{ $discount->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary">Save</button>
    </form>
    </div>
</div>
@endsection