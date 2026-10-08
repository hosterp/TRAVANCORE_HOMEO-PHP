@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Additional Discount' : 'New Additional Discount')
@section('content')
<div class="list-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Additional Discount</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.supplier-additional-discounts.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
<form method="post" action="{{ $item->exists ? route('masters.supplier-additional-discounts.update', $item) : route('masters.supplier-additional-discounts.store') }}" class="master-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="form-row">
            <label for="pharmacy_supplier_id">Supplier</label>
            <select id="pharmacy_supplier_id" name="pharmacy_supplier_id" required>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(old('pharmacy_supplier_id', $item->pharmacy_supplier_id) == $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <label for="group_id">Group</label>
            <select id="group_id" name="group_id">
                <option value="">—</option>
                @foreach ($groups as $group)
                    <option value="{{ $group->id }}" @selected(old('group_id', $item->group_id) == $group->id)>{{ $group->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <label for="potency_id">Potency</label>
            <select id="potency_id" name="potency_id">
                <option value="">—</option>
                @foreach ($potencies as $potency)
                    <option value="{{ $potency->id }}" @selected(old('potency_id', $item->potency_id) == $potency->id)>{{ $potency->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <label for="packing_id">Packing</label>
            <select id="packing_id" name="packing_id">
                <option value="">—</option>
                @foreach ($packings as $packing)
                    <option value="{{ $packing->id }}" @selected(old('packing_id', $item->packing_id) == $packing->id)>{{ $packing->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <label for="discount_percent">Discount %</label>
            <input id="discount_percent" type="number" step="0.01" name="discount_percent" value="{{ old('discount_percent', $item->discount_percent) }}" required>
        </div>
        <div class="form-row">
            <label for="expiry_months">Expiry Months</label>
            <input id="expiry_months" type="number" name="expiry_months" value="{{ old('expiry_months', $item->expiry_months) }}" required>
        </div>
        <button type="submit" class="btn-primary">Save</button>
    </form>
    </div>
</div>
@endsection