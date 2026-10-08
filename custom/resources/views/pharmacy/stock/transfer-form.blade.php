@extends('layouts.pharmacy')

@section('title', 'New Stock Transfer')

@section('content')
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">New Stock Transfer</h1>
            <p class="list-page-subtitle">Select source rack, then choose batches</p>
        </div>
        <a class="btn-ghost" href="{{ route('stock.transfers.index') }}">Back</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="get" class="toolbar">
        <label>From Rack
            <select name="from_rack_id" onchange="this.form.submit()">
                <option value="">Select</option>
                @foreach ($racks as $r)
                    <option value="{{ $r->id }}" @selected($fromRackId == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </label>
    </form>

    @if ($fromRackId)
    <form method="post" action="{{ route('stock.transfers.store') }}">
        @csrf
        <input type="hidden" name="from_rack_id" value="{{ $fromRackId }}">
        <div class="toolbar">
            <label>Date <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}"></label>
            <label>To Rack
                <select name="to_rack_id" required>
                    <option value="">Select</option>
                    @foreach ($racks as $r)
                        @if ($r->id != $fromRackId)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endif
                    @endforeach
                </select>
            </label>
            <label>Note <input type="text" name="note" placeholder="Optional note"></label>
        </div>

        <div class="list-panel">
            <div class="table-scroll">
                <table class="pro-table invoice-lines-table">
                    <thead>
                    <tr>
                        <th>Sel</th><th>Medicine</th><th>Batch</th>
                        <th class="num">Avail</th><th class="num">Transfer Qty</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($sourceStocks as $i => $s)
                        <tr>
                            <td>
                                <input type="checkbox" name="lines[{{ $i }}][is_select]" value="1" checked>
                                <input type="hidden" name="lines[{{ $i }}][entry_stock_id]" value="{{ $s->id }}">
                            </td>
                            <td class="cell-strong">{{ $s->medicine?->name }}</td>
                            <td>{{ $s->batch }}</td>
                            <td class="num">{{ number_format($s->availableQty(), 2) }}</td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][transfer_qty]" value="{{ $s->availableQty() }}"></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-row">No available stock in this rack.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="form-actions" style="padding:1rem">
                <button class="btn-primary" type="submit">Save Draft</button>
            </div>
        </div>
    </form>
    @endif
</div>
@endsection
