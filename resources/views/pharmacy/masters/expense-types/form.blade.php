@extends('layouts.pharmacy')

@section('title', ($item->exists ? 'Edit' : 'Create').' Expense Type')

@section('content')
<div class="list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'Create' }} Expense Type</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.expense-types.index') }}">Back</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel form-panel">
        <form method="post" action="{{ $item->exists ? route('masters.expense-types.update', $item) : route('masters.expense-types.store') }}">
            @csrf
            @if ($item->exists) @method('PUT') @endif
            <div class="form-grid">
                <label>
                    <span>Name</span>
                    <input type="text" name="name" value="{{ old('name', $item->name) }}" required maxlength="255">
                </label>
                <label>
                    <span>Active</span>
                    <input type="checkbox" name="active" value="1" @checked(old('active', $item->active ?? true))>
                </label>
            </div>
            <div class="form-actions">
                <button class="btn-primary" type="submit">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
