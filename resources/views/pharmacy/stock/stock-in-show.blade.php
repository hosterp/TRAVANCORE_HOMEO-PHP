@extends('layouts.pharmacy')

@section('title', $stockIn->name.' — Stock In')

@section('content')
@php
    $isDraft = $stockIn->isDraft();
    $isStocked = $stockIn->isStockedIn();
@endphp
<div class="list-page stock-page stock-in-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $stockIn->name }}</h1>
            <p class="list-page-subtitle">
                {{ $stockIn->location?->name ?? '—' }}
                @if ($stockIn->date) · {{ $stockIn->date->format('d/m/Y') }} @endif
            </p>
        </div>
        <div class="header-actions cci-actions">
            <a class="btn-primary" href="{{ route('stock.stock-ins.create') }}">New</a>
            <a class="btn-ghost" href="{{ route('stock.stock-ins.index') }}">Back</a>
            @if ($isDraft)
                <a class="btn-ghost" href="{{ route('stock.stock-ins.edit', $stockIn) }}">Edit</a>
                <form method="post" action="{{ route('stock.stock-ins.confirm', $stockIn) }}" class="inline-action">
                    @csrf
                    <button class="btn-primary" type="submit">Stock In</button>
                </form>
            @endif
            <span class="cci-status-pill {{ $isDraft ? 'is-active' : '' }}">Draft</span>
            <span class="cci-status-pill {{ $isStocked ? 'is-active' : '' }}">Stocked In</span>
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel stock-in-header-panel">
        <div class="stock-in-header-grid">
            <div>
                <span class="stock-in-label">Location</span>
                <strong>{{ $stockIn->location?->name ?? '—' }}</strong>
            </div>
            <div>
                <span class="stock-in-label">Remarks</span>
                <strong>{{ $stockIn->remarks ?: '—' }}</strong>
            </div>
            <div>
                <span class="stock-in-label">Date</span>
                <strong>{{ optional($stockIn->date)->format('d/m/Y') ?: '—' }}</strong>
            </div>
        </div>
    </div>

    <div class="list-panel">
        <div class="stock-in-tab">Medicines</div>
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Potency</th>
                    <th>Packing</th>
                    <th>Company</th>
                    <th>Group</th>
                    <th>Batch</th>
                    <th class="num">Qty</th>
                    <th class="num">MRP</th>
                    <th>Mfd</th>
                    <th>Expiry</th>
                    <th>HSN</th>
                    <th class="num">GST(%)</th>
                    <th>Rack</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($stockIn->lines as $line)
                    <tr>
                        <td class="cell-strong">{{ $line->medicine?->name ?? '—' }}</td>
                        <td>{{ $line->potency?->name ?? '—' }}</td>
                        <td>{{ $line->packing?->name ?? '—' }}</td>
                        <td>{{ $line->company?->name ?? '—' }}</td>
                        <td>{{ $line->group?->name ?? '—' }}</td>
                        <td>{{ $line->batch ?: '—' }}</td>
                        <td class="num">{{ number_format((float) $line->qty, 2) }}</td>
                        <td class="num">{{ number_format((float) $line->mrp, 2) }}</td>
                        <td>{{ $line->mfd_date ?: '—' }}</td>
                        <td>{{ optional($line->exp_date)->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $line->hsn_code ?: '—' }}</td>
                        <td class="num">{{ number_format((float) $line->gst_percent, 2) }}</td>
                        <td>{{ $line->rack?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="empty-row">No medicine lines.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.stock-in-header-panel { margin-bottom: 0.85rem; padding: 1rem; }
.stock-in-header-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.85rem 1rem;
}
.stock-in-label {
    display: block;
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #64748b;
    margin-bottom: 0.25rem;
}
.stock-in-tab {
    padding: 0.75rem 1rem 0.35rem;
    font-weight: 800;
}
.inline-action { display: inline; }
@media (max-width: 900px) {
    .stock-in-header-grid { grid-template-columns: 1fr; }
}
</style>
@endpush
