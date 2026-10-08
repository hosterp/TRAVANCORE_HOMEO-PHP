@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Supplier Discount' : 'New Supplier Discount')
@section('content')
<div class="list-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Supplier Discount</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.supplier-discounts.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
<form method="post" action="{{ $item->exists ? route('masters.supplier-discounts.update', $item) : route('masters.supplier-discounts.store') }}" class="master-form">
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
        @php $lines = old('lines', $item->lines?->toArray() ?? [['discount_percent' => '']]); @endphp
        <h3>Lines</h3>
        @foreach ($lines as $i => $line)
        <fieldset class="line-fieldset">
            <div class="form-row">
                <label>Group</label>
                <select name="lines[{{ $i }}][group_id]">
                    <option value="">—</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected(($line['group_id'] ?? null) == $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row">
                <label>Company</label>
                <select name="lines[{{ $i }}][company_id]">
                    <option value="">—</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(($line['company_id'] ?? null) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row">
                <label>Medicine</label>
                <select name="lines[{{ $i }}][medicine_id]">
                    <option value="">—</option>
                    @foreach ($medicines as $medicine)
                        <option value="{{ $medicine->id }}" @selected(($line['medicine_id'] ?? null) == $medicine->id)>{{ $medicine->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row">
                <label>Potency</label>
                <select name="lines[{{ $i }}][potency_id]">
                    <option value="">—</option>
                    @foreach ($potencies as $potency)
                        <option value="{{ $potency->id }}" @selected(($line['potency_id'] ?? null) == $potency->id)>{{ $potency->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row">
                <label>Packing</label>
                <select name="lines[{{ $i }}][packing_id]">
                    <option value="">—</option>
                    @foreach ($packings as $packing)
                        <option value="{{ $packing->id }}" @selected(($line['packing_id'] ?? null) == $packing->id)>{{ $packing->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row">
                <label>Discount %</label>
                <input type="number" step="0.01" name="lines[{{ $i }}][discount_percent]" value="{{ $line['discount_percent'] ?? '' }}">
            </div>
        </fieldset>
        @endforeach
        <button type="submit" class="btn-primary">Save</button>
    </form>
    </div>
</div>
@endsection