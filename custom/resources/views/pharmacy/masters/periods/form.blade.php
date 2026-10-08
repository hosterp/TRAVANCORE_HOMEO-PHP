@extends('layouts.pharmacy')

@section('title', ($item->exists ? 'Edit' : 'Create').' Account Period')

@section('content')
<div class="list-page">
    <div class="flash-stack">
    @if($errors->any())<div class="alert alert-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    </div>
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'Create' }} Account Period</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.periods.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
    <form method="post" action="{{ $item->exists ? route('masters.periods.update', $item) : route('masters.periods.store') }}">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div class="form-grid">
        <label><span>Fiscal Year Id</span>
            <select name="fiscal_year_id">
                <option value="">—</option>
                @foreach($fiscalYearOptions as $opt)
                    <option value="{{ $opt->id }}" @selected(old('fiscal_year_id', $item->fiscal_year_id)==$opt->id)>{{ $opt->name }}</option>
                @endforeach
            </select>
        </label>
        <label><span>Name</span>
            <input type="text" name="name" value="{{ old('name', $item->name) }}" @if(str_contains('text|required','required')) required @endif>
        </label>
        <label><span>Code</span>
            <input type="text" name="code" value="{{ old('code', $item->code) }}" @if(str_contains('text|required','required')) required @endif>
        </label>
        <label><span>Date Start</span>
            <input type="date" name="date_start" value="{{ old('date_start', optional($item->date_start)->format('Y-m-d')) }}">
        </label>
        <label><span>Date End</span>
            <input type="date" name="date_end" value="{{ old('date_end', optional($item->date_end)->format('Y-m-d')) }}">
        </label>
        <label><span>State</span>
            <select name="state">
                <option value="draft" @selected(old('state', $item->state)==='draft')>draft</option>
                <option value="done" @selected(old('state', $item->state)==='done')>done</option>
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