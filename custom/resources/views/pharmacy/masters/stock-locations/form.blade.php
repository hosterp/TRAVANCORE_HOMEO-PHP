@extends('layouts.pharmacy')

@section('title', ($item->exists ? 'Edit' : 'Create').' Stock Location')

@section('content')
<div class="list-page">
    <div class="flash-stack">
    @if($errors->any())<div class="alert alert-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    </div>
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'Create' }} Stock Location</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.stock-locations.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
    <form method="post" action="{{ $item->exists ? route('masters.stock-locations.update', $item) : route('masters.stock-locations.store') }}">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div class="form-grid">
        <label><span>Name</span>
            <input type="text" name="name" value="{{ old('name', $item->name) }}" @if(str_contains('text|required','required')) required @endif>
        </label>
        <label style="grid-column:1/-1"><span>Racks</span>
            <select name="rack_ids[]" multiple size="6">
                @foreach(($rackOptions ?? $racks ?? collect()) as $rack)
                    <option value="{{ $rack->id }}" @selected(collect(old('rack_ids', $selectedRacks ?? ($item->exists ? $item->racks->pluck('id') : [])))->contains($rack->id))>{{ $rack->name }}</option>
                @endforeach
            </select>
        </label>
        </div>
        <div class="form-actions">
            <button class="btn-primary" type="submit">Save</button>
        </div>
    </form>
    </div>
</div>
@endsection