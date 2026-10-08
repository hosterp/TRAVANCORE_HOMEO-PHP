@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Customer' : 'New Customer')
@section('content')
<div class="list-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Customer</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.customers.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
<form method="post" action="{{ $item->exists ? route('masters.customers.update', $item) : route('masters.customers.store') }}" class="master-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="form-row"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $item->name) }}" required></div>
        <div class="form-row"><label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $item->phone) }}"></div>
        <div class="form-row"><label for="mobile">Mobile</label><input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}"></div>
        <div class="form-row"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $item->email) }}"></div>
        <div class="form-row"><label for="address">Address</label><textarea id="address" name="address">{{ old('address', $item->address) }}</textarea></div>
        <div class="form-row"><label for="place">Place</label><input id="place" name="place" value="{{ old('place', $item->place) }}"></div>
        <div class="form-row checkboxes">
            <label><input type="checkbox" name="is_b2b" value="1" @checked(old('is_b2b', $item->is_b2b))> B2B</label>
            <label><input type="checkbox" name="is_b2c" value="1" @checked(old('is_b2c', $item->is_b2c))> B2C</label>
            <label><input type="checkbox" name="is_credit_customer" value="1" @checked(old('is_credit_customer', $item->is_credit_customer))> Credit Customer</label>
        </div>
        <div class="form-row"><label for="gst_no">GST No</label><input id="gst_no" name="gst_no" value="{{ old('gst_no', $item->gst_no) }}"></div>
        <div class="form-row"><label for="credit_limit_amount">Credit Limit Amount</label><input id="credit_limit_amount" type="number" step="0.01" name="credit_limit_amount" value="{{ old('credit_limit_amount', $item->credit_limit_amount) }}"></div>
        <div class="form-row"><label for="credit_limit_days">Credit Limit Days</label><input id="credit_limit_days" type="number" name="credit_limit_days" value="{{ old('credit_limit_days', $item->credit_limit_days) }}"></div>
        @if ($item->exists)
        <div class="form-row"><label for="credit_remaining_amount">Credit Remaining</label><input id="credit_remaining_amount" type="number" step="0.01" name="credit_remaining_amount" value="{{ old('credit_remaining_amount', $item->credit_remaining_amount) }}"></div>
        <div class="form-row"><label for="credit_end_date">Credit End Date</label><input id="credit_end_date" type="date" name="credit_end_date" value="{{ old('credit_end_date', optional($item->credit_end_date)->format('Y-m-d')) }}"></div>
        <div class="form-row"><label for="credit_used_amount">Credit Used</label><input id="credit_used_amount" type="number" step="0.01" name="credit_used_amount" value="{{ old('credit_used_amount', $item->credit_used_amount) }}"></div>
        @endif
        <div class="form-row"><label for="old_balance">Old Balance</label><input id="old_balance" type="number" step="0.01" name="old_balance" value="{{ old('old_balance', $item->old_balance) }}"></div>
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