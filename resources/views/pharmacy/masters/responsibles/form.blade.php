@extends('layouts.pharmacy')

@section('title', ($item->exists ? $item->name : 'New').' — Responsible Person')

@section('content')
@php
    $photoUrl = $item->photo_path
        ? (str_starts_with($item->photo_path, 'http') ? $item->photo_path : '/storage/'.ltrim($item->photo_path, '/'))
        : null;
    $photoName = trim((string) $item->name);
    $photoParts = preg_split('/\s+/', $photoName, -1, PREG_SPLIT_NO_EMPTY);
    $photoInitials = count($photoParts) >= 2
        ? mb_strtoupper(mb_substr($photoParts[0], 0, 1) . mb_substr($photoParts[1], 0, 1))
        : mb_strtoupper(mb_substr($photoName, 0, 2));
    $displayName = old('name', $item->name) ?: 'New';
@endphp
<div class="cu-page">
    @include('pharmacy.masters._flash')
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif

    <div class="cu-header">
        <div>
            <h1>{{ $item->exists ? $item->name : 'New' }} — Responsible Person</h1>
            <p>Create and manage responsible person details.</p>
        </div>
        <div class="cu-actions">
            <a href="{{ route('masters.responsibles.index') }}">Back</a>
            <button type="submit" form="responsible-form" class="save">Save</button>
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.responsibles.update', $item) : route('masters.responsibles.store') }}"
          enctype="multipart/form-data"
          id="responsible-form"
          style="display:block; width:100%; max-width:none; grid-column:1 / -1;">
        @csrf
        @if($item->exists) @method('PUT') @endif

        <div class="cu-layout">
            <aside class="cu-side">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="">
                @else
                    <div style="width:100%;aspect-ratio:1;border-radius:12px;background:#e3ecfd;display:flex;align-items:center;justify-content:center;color:#1d4ed8;font-size:40px;font-weight:700;">{{ $photoInitials }}</div>
                @endif
                <button type="button" onclick="document.getElementById('photo').click();">Change photo</button>
                <input id="photo" type="file" name="photo" accept="image/*" style="display:none;">
            </aside>

            <div class="cu-main">
                <section class="cu-card">
                    <h2>Contact</h2>
                    <div class="cu-grid">
                        <div class="cu-field span2">
                            <label for="responsible_name">Name</label>
                            <input id="responsible_name" name="name" value="{{ old('name', $item->name) }}" required autofocus>
                        </div>
                        <div class="cu-field">
                            <label for="responsible_mobile">Mobile</label>
                            <input id="responsible_mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}">
                        </div>
                        <div class="cu-field">
                            <label for="responsible_email">Email</label>
                            <input id="responsible_email" type="email" name="email" value="{{ old('email', $item->email) }}">
                        </div>
                        <div class="cu-field span3">
                            <label for="responsible_address">Address</label>
                            <textarea id="responsible_address" name="address" rows="3">{{ old('address', $item->address) }}</textarea>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@endpush

@push('styles')
<style>
.cu-page { width:100%; max-width:none; box-sizing:border-box; padding:24px; flex:1 1 auto; }
.cu-page * { box-sizing:border-box; }
.cu-header { display:flex; justify-content:space-between; align-items:center; gap:16px; margin-bottom:20px; }
.cu-actions { display:flex; gap:10px; }
.cu-actions > * { min-height:44px; padding:0 20px; display:inline-flex; align-items:center; gap:6px; border:1px solid #cbd5e1; border-radius:8px; background:#fff; color:#1f2937; text-decoration:none; font-weight:600; }
.cu-actions .save { background:#15803d; border-color:#15803d; color:#fff; }
.cu-layout { display:grid; grid-template-columns:280px minmax(0,1fr); gap:16px; align-items:start; width:100%; }
.cu-side, .cu-card { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:20px; }
.cu-side, .cu-main { display:flex; flex-direction:column; gap:12px; min-width:0; }
.cu-side img { width:100%; aspect-ratio:1; object-fit:cover; border-radius:12px; }
.cu-side button { min-height:44px; border:1px solid #15803d; border-radius:8px; background:#fff; color:#14532d; font-weight:600; }
.cu-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; align-items:start; }
.cu-field { display:flex; flex-direction:column; gap:6px; min-width:0; }
.cu-field input, .cu-field select, .cu-field textarea { width:100%; min-width:0; height:44px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; }
.cu-field textarea { height:88px; padding:10px 12px; }
.cu-field input[readonly] { background:#f1f5f9; color:#475569; }
.span2 { grid-column:span 2; }
.span3 { grid-column:span 3; }
@media (max-width:1000px) { .cu-layout { grid-template-columns:1fr; } .cu-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } .span3 { grid-column:span 2; } }
@media (max-width:600px) { .cu-grid { grid-template-columns:1fr; } .span2, .span3 { grid-column:auto; } }
.pharmacy-main:has(.cu-page) { max-width:none !important; width:100% !important; margin:0 !important; }
.cu-layout { display:grid !important; grid-template-columns:280px minmax(0,1fr) !important; width:100% !important; max-width:none !important; gap:16px !important; align-items:start !important; }
.cu-side { grid-column:1 !important; width:280px !important; }
.cu-layout > :not(.cu-side) { grid-column:2 !important; }
.cu-main, .cu-card, .cu-grid { width:100% !important; max-width:none !important; }
.cu-main { display:flex !important; flex-direction:column !important; min-width:0 !important; }
.cu-grid { display:grid !important; grid-template-columns:repeat(4,minmax(0,1fr)) !important; }
@media (max-width:1000px) {
  .cu-layout { grid-template-columns:1fr !important; }
  .cu-side, .cu-layout > :not(.cu-side) { grid-column:1 !important; width:100% !important; }
  .cu-grid { grid-template-columns:repeat(2,minmax(0,1fr)) !important; }
}
</style>
@endpush
