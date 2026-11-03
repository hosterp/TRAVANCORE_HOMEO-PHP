@extends('layouts.pharmacy')

@section('title', 'Edit Stock #'.$stock->id)

@section('content')
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Edit Stock Entry</h1>
            <p class="list-page-subtitle">Stock No {{ number_format($stock->id) }} · Edit mode</p>
        </div>
        <div class="header-actions cci-actions">
            <span class="cci-status-pill is-active">Edit Mode</span>
            <a class="btn-ghost" href="{{ route('stock.entries.index') }}">Back</a>
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="list-panel form-panel">
        <form method="post" action="{{ route('stock.entries.update', $stock) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <label>
                    <span>Medicine</span>
                    <select name="medicine_id" required>
                        <option value="">—</option>
                        @foreach ($medicines as $medicine)
                            <option value="{{ $medicine->id }}" @selected((string) old('medicine_id', $stock->medicine_id) === (string) $medicine->id)>
                                {{ $medicine->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span>Potency</span>
                    <select name="potency_id">
                        <option value="">—</option>
                        @foreach ($potencies as $potency)
                            <option value="{{ $potency->id }}" @selected((string) old('potency_id', $stock->potency_id) === (string) $potency->id)>
                                {{ $potency->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span>Packing</span>
                    <select name="packing_id">
                        <option value="">—</option>
                        @foreach ($packings as $packing)
                            <option value="{{ $packing->id }}" @selected((string) old('packing_id', $stock->packing_id) === (string) $packing->id)>
                                {{ $packing->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span>Company</span>
                    <select name="company_id">
                        <option value="">—</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) old('company_id', $stock->company_id) === (string) $company->id)>
                                {{ $company->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span>Group</span>
                    <select name="group_id">
                        <option value="">—</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}" @selected((string) old('group_id', $stock->group_id) === (string) $group->id)>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span>Rack</span>
                    <select name="rack_id">
                        <option value="">—</option>
                        @foreach ($racks as $rack)
                            <option value="{{ $rack->id }}" @selected((string) old('rack_id', $stock->rack_id) === (string) $rack->id)>
                                {{ $rack->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span>Stock Date</span>
                    <input type="date" name="stock_date" value="{{ old('stock_date', optional($stock->stock_date)->format('Y-m-d')) }}">
                </label>

                <label>
                    <span>Item Qty</span>
                    <input type="number" name="item_qty" step="0.01" min="0" value="{{ old('item_qty', $stock->item_qty) }}" required>
                </label>

                <label>
                    <span>Stock</span>
                    <input type="number" name="stock" step="0.01" min="0" value="{{ old('stock', $stock->stock) }}" required>
                    @if ((float) $stock->hold_qty > 0)
                        <small>Hold qty: {{ number_format((float) $stock->hold_qty, 2) }}</small>
                    @endif
                </label>

                <label>
                    <span>MRP</span>
                    <input type="number" name="mrp" step="0.01" min="0" value="{{ old('mrp', $stock->mrp) }}" required>
                </label>

                <label>
                    <span>Batch</span>
                    <input type="text" name="batch" value="{{ old('batch', $stock->batch) }}" maxlength="100">
                </label>

                <label>
                    <span>Mfd</span>
                    <input type="text" name="mfd_date" placeholder="MM/YYYY" value="{{ old('mfd_date', $stock->mfd_date) }}" maxlength="20">
                </label>

                <label>
                    <span>Exp</span>
                    <input type="date" name="exp_date" value="{{ old('exp_date', optional($stock->exp_date)->format('Y-m-d')) }}">
                </label>

                <label>
                    <span>HSN</span>
                    <input type="text" name="hsn_code" value="{{ old('hsn_code', $stock->hsn_code) }}" maxlength="50">
                </label>

                <label>
                    <span>GST %</span>
                    <input type="number" name="gst_percent" step="0.01" min="0" value="{{ old('gst_percent', $stock->gst_percent) }}">
                </label>
            </div>

            <div class="form-actions">
                <button class="btn-primary" type="submit">Save</button>
                <a class="btn-ghost" href="{{ route('stock.entries.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
