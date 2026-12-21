@extends('layouts.pharmacy')

@section('title', 'Suppliers')

@section('content')
@php
    $from = method_exists($items, 'firstItem') ? ($items->firstItem() ?? 0) : 0;
    $to = method_exists($items, 'lastItem') ? ($items->lastItem() ?? 0) : 0;
    $total = method_exists($items, 'total') ? $items->total() : $items->count();
    $initialsFor = function ($name) {
        $name = trim((string) $name);
        $name = preg_replace('/\s*,.*/', '', $name);
        $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }
        return mb_strtoupper(mb_substr($name, 0, 2));
    };
@endphp
<div class="supplier-redesign" style="font-family:Inter,sans-serif;background:#f5faf7;padding:24px;min-height:100vh;">
    @include('pharmacy.masters._flash')

    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
        <div>
            <h1 style="margin:0;font-size:26px;">Suppliers</h1>
            <div style="color:#4b5563;">Master data</div>
        </div>
        <a href="{{ route('masters.suppliers.create') }}" style="min-height:44px;padding:0 16px;border-radius:8px;font:600 14px Inter,sans-serif;cursor:pointer;background:#15803d;color:#fff;border:0;display:inline-flex;align-items:center;text-decoration:none;">+ Create</a>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin:20px 0 12px;">
        <form method="get" style="display:flex;gap:8px;flex:0 1 520px;" role="search">
            <input
                type="search"
                name="q"
                value="{{ $q ?? '' }}"
                placeholder="Search name, reg no, DL no, mobile, email, GST…"
                autocomplete="off"
                style="flex:1;min-width:0;height:44px;box-sizing:border-box;padding:0 14px;border:1px solid #cbd5e1;border-radius:8px;font:14px Inter,sans-serif;"
            >
            <button type="submit" style="min-height:44px;padding:0 16px;border-radius:8px;font:600 14px Inter,sans-serif;cursor:pointer;background:#15803d;color:#fff;border:0;">Search</button>
            @if (! empty($q))
                <a href="{{ route('masters.suppliers.index') }}" style="min-height:44px;padding:0 16px;border-radius:8px;font:600 14px Inter,sans-serif;cursor:pointer;background:#fff;border:1px solid #cbd5e1;color:#14532d;display:inline-flex;align-items:center;text-decoration:none;">Clear</a>
            @endif
        </form>
        <span style="color:#4b5563;">{{ $from }}-{{ $to }} / {{ $total }}</span>
    </div>

    <div style="overflow-x:auto;background:#fff;border-radius:10px;border:1px solid #e5e7eb;">
        <div style="min-width:1200px;">
            <div style="display:grid;grid-template-columns:100px minmax(220px,1fr) 120px 70px 70px 120px 120px 130px minmax(180px,1fr) 160px;column-gap:12px;align-items:center;padding:0 20px;height:48px;background:#1d4ed8;color:#fff;font-weight:700;">
                <span>Photo</span>
                <span>Name</span>
                <span>Reg No</span>
                <span>B2B</span>
                <span>B2C</span>
                <span>GST No</span>
                <span>DL No</span>
                <span>Mobile</span>
                <span>Email</span>
                <span></span>
            </div>

            @forelse ($items as $item)
                @php
                    $photoUrl = $item->photo_path
                        ? (str_starts_with($item->photo_path, 'http') ? $item->photo_path : '/storage/'.ltrim($item->photo_path, '/'))
                        : null;
                @endphp
                <div style="display:grid;grid-template-columns:100px minmax(220px,1fr) 120px 70px 70px 120px 120px 130px minmax(180px,1fr) 160px;column-gap:12px;align-items:center;padding:0 20px;height:96px;border-bottom:1px solid #edf0f3;">
                    <div style="width:72px;height:72px;border-radius:12px;overflow:hidden;display:flex;align-items:center;justify-content:center;background:#e3ecfd;color:#1d4ed8;font-size:22px;font-weight:700;">
                        @if ($photoUrl)
                            <img src="{{ $photoUrl }}" alt="" style="width:72px;height:72px;border-radius:12px;object-fit:cover;" onerror="this.style.display='none'; this.parentElement.querySelector('.initials-fallback').style.display='flex';">
                            <span class="initials-fallback" style="display:none;width:72px;height:72px;border-radius:12px;align-items:center;justify-content:center;background:#e3ecfd;color:#1d4ed8;font-size:22px;font-weight:700;">{{ $initialsFor($item->name) }}</span>
                        @else
                            <span style="width:72px;height:72px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:#e3ecfd;color:#1d4ed8;font-size:22px;font-weight:700;">{{ $initialsFor($item->name) }}</span>
                        @endif
                    </div>
                    <strong style="font-size:15px;">{{ $item->name }}</strong>
                    <span>{{ $item->reg_no }}</span>
                    <span>{{ $item->is_b2b ? 'Yes' : 'No' }}</span>
                    <span>{{ $item->is_b2c ? 'Yes' : 'No' }}</span>
                    <span>{{ $item->gst_no }}</span>
                    <span>{{ $item->dl_no }}</span>
                    <span>{{ $item->mobile }}</span>
                    <span>{{ $item->email }}</span>
                    <div style="display:flex;gap:8px;justify-content:flex-end;">
                        <a href="{{ route('masters.suppliers.edit', $item) }}" style="min-height:44px;padding:0 16px;border-radius:8px;font:600 14px Inter,sans-serif;cursor:pointer;background:#fff;border:1px solid #cbd5e1;color:#14532d;display:inline-flex;align-items:center;text-decoration:none;">Edit</a>
                        <form style="display:inline" method="post" action="{{ route('masters.suppliers.destroy', $item) }}" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button type="submit" style="min-height:44px;padding:0 16px;border-radius:8px;font:600 14px Inter,sans-serif;cursor:pointer;background:#fee2e2;border:1px solid #fecaca;color:#b91c1c;">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <div style="padding:24px;text-align:center;color:#4b5563;">
                    @if (! empty($q))
                        No suppliers match “{{ $q }}”.
                    @else
                        No records yet.
                    @endif
                </div>
            @endforelse
        </div>
    </div>

    @if(method_exists($items, 'links'))
        <div style="margin-top:12px;">{{ $items->links() }}</div>
    @endif
</div>
@endsection
