@extends('layouts.pharmacy')

@section('title', ($item->exists ? 'Edit' : 'Create').' Company')

@section('content')
<div class="list-page">
    <div class="flash-stack">
    @if($errors->any())<div class="alert alert-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    </div>
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'Create' }} Company</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.companies.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
    <form method="post" action="{{ $item->exists ? route('masters.companies.update', $item) : route('masters.companies.store') }}">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div class="form-grid">
        <label><span>Name</span>
            <input type="text" name="name" value="{{ old('name', $item->name) }}" @if(str_contains('text|required','required')) required @endif>
        </label>
        </div>
        <div class="form-actions">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('masters.companies.index') }}">Discard</a>
        </div>
    </form>
    </div>
</div>
@endsection