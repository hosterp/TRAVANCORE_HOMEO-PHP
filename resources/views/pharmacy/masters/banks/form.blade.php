@extends('layouts.pharmacy')

@section('title', ($item->exists ? 'Edit' : 'Create').' Credited Bank')

@section('content')
<div class="list-page">
    <div class="flash-stack">
    @if($errors->any())<div class="alert alert-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    </div>
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'Create' }} Credited Bank</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.banks.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
    <form method="post" action="{{ $item->exists ? route('masters.banks.update', $item) : route('masters.banks.store') }}">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div class="form-grid">
        <label><span>Bank Name</span>
            <input type="text" name="bank_name" value="{{ old('bank_name', $item->bank_name) }}" @if(str_contains('text|required','required')) required @endif>
        </label>
        <label><span>Account No</span>
            <input type="text" name="account_no" value="{{ old('account_no', $item->account_no) }}" @if(str_contains('text|required','required')) required @endif>
        </label>
        <label><span>Ifsc No</span>
            <input type="text" name="ifsc_no" value="{{ old('ifsc_no', $item->ifsc_no) }}" @if(str_contains('text','required')) required @endif>
        </label>
        <label><span>Branch</span>
            <input type="text" name="branch" value="{{ old('branch', $item->branch) }}" @if(str_contains('text','required')) required @endif>
        </label>
        <label><span>Is Default</span>
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $item->is_default ?? false))>
        </label>
        </div>
        <div class="form-actions">
            <button class="btn-primary" type="submit">Save</button>
        </div>
    </form>
    </div>
</div>
@endsection