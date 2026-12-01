@extends('layouts.pharmacy')

@section('title', ($item->exists ? $item->name : 'New').' — Discount Category')

@section('content')
@php $displayName = old('name', $item->name) ?: 'New'; @endphp
<div class="odoo-form-page">
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="odoo-btn-new" href="{{ route('masters.customer-discounts.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.customer-discounts.index') }}">Discount Category</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if($item->exists && isset($position, $total) && $total > 0)
                <span class="odoo-pager-count">{{ $position }} / {{ $total }}</span>
                <div class="odoo-pager">
                    @if($prevId)
                        <a class="odoo-pager-btn" href="{{ route('masters.customer-discounts.edit', $prevId) }}">‹</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">‹</span>
                    @endif
                    @if($nextId)
                        <a class="odoo-pager-btn" href="{{ route('masters.customer-discounts.edit', $nextId) }}">›</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">›</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.customer-discounts.update', $item) : route('masters.customer-discounts.store') }}"
          class="odoo-form-sheet-wrap">
        @csrf
        @if($item->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <h2 class="odoo-sheet-heading">Discount Category</h2>

            <div class="odoo-form-group-grid odoo-form-group-grid-2">
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="discount_name">Discount Category</label>
                    <input id="discount_name" class="odoo-input" type="text" name="name" value="{{ old('name', $item->name) }}" required autofocus>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="discount_company">Company</label>
                    <select id="discount_company" name="company_id" class="odoo-input">
                        <option value="">—</option>
                        @foreach(($companies ?? collect()) as $company)
                            <option value="{{ $company->id }}" @selected(old('company_id', $item->company_id ?? null) == $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="discount_group">Group</label>
                    <select id="discount_group" name="group_id" class="odoo-input">
                        <option value="">—</option>
                        @foreach(($groups ?? collect()) as $group)
                            <option value="{{ $group->id }}" @selected(old('group_id', $item->group_id ?? null) == $group->id)>{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="discount_potency">Potency</label>
                    <select id="discount_potency" name="potency_id" class="odoo-input">
                        <option value="">—</option>
                        @foreach(($potencies ?? collect()) as $potency)
                            <option value="{{ $potency->id }}" @selected(old('potency_id', $item->potency_id ?? null) == $potency->id)>{{ $potency->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="discount_packing">Packing</label>
                    <select id="discount_packing" name="packing_id" class="odoo-input">
                        <option value="">—</option>
                        @foreach(($packings ?? collect()) as $packing)
                            <option value="{{ $packing->id }}" @selected(old('packing_id', $item->packing_id ?? null) == $packing->id)>{{ $packing->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="discount_type">Discount Type</label>
                    <select id="discount_type" name="discount_type" class="odoo-input" required>
                        <option value="percentage" @selected(old('discount_type', $item->discount_type ?? 'percentage') === 'percentage')>Percentage</option>
                        <option value="amount" @selected(old('discount_type', $item->discount_type) === 'amount')>Amount</option>
                    </select>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="discount_value">Value</label>
                    <input id="discount_value" class="odoo-input" type="number" step="0.01" min="0" name="value" value="{{ old('value', $item->value ?? 0) }}" required>
                </div>
            </div>
        </div>

        <div class="odoo-form-footer">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('masters.customer-discounts.index') }}">Discard</a>
        </div>
    </form>
</div>
@endsection
