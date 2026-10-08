@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Responsible' : 'New Responsible')
@section('content')
<div class="list-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Responsible</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.responsibles.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
<form method="post" action="{{ $item->exists ? route('masters.responsibles.update', $item) : route('masters.responsibles.store') }}" class="master-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="form-row"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $item->name) }}" required></div>
        <div class="form-row"><label for="mobile">Mobile</label><input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}"></div>
        <div class="form-row"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $item->email) }}"></div>
        <div class="form-row"><label for="address">Address</label><textarea id="address" name="address">{{ old('address', $item->address) }}</textarea></div>
        <button type="submit" class="btn-primary">Save</button>
    </form>
    </div>
</div>
@endsection