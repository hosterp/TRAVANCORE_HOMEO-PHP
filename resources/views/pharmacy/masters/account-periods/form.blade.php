@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Account Period' : 'New Account Period')
@section('content')
<div class="list-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Account Period</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.account-periods.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
<form method="post" action="{{ $item->exists ? route('masters.account-periods.update', $item) : route('masters.account-periods.store') }}" class="master-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="form-row">
            <label for="fiscal_year_id">Fiscal Year</label>
            <select id="fiscal_year_id" name="fiscal_year_id" required>
                @foreach ($fiscalYears as $fy)
                    <option value="{{ $fy->id }}" @selected(old('fiscal_year_id', $item->fiscal_year_id) == $fy->id)>{{ $fy->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $item->name) }}" required></div>
        <div class="form-row"><label for="code">Code</label><input id="code" name="code" value="{{ old('code', $item->code) }}" required></div>
        <div class="form-row"><label for="date_start">Start</label><input id="date_start" type="date" name="date_start" value="{{ old('date_start', optional($item->date_start)->format('Y-m-d')) }}" required></div>
        <div class="form-row"><label for="date_end">End</label><input id="date_end" type="date" name="date_end" value="{{ old('date_end', optional($item->date_end)->format('Y-m-d')) }}" required></div>
        <div class="form-row">
            <label for="state">State</label>
            <select id="state" name="state">
                @foreach (['draft', 'done'] as $state)
                    <option value="{{ $state }}" @selected(old('state', $item->state ?? 'draft') === $state)>{{ $state }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary">Save</button>
    </form>
    </div>
</div>
@endsection