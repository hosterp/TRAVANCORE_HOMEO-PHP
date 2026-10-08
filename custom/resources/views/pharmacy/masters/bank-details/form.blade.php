@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Bank Detail' : 'New Bank Detail')
@section('content')
<div class="list-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Bank Detail</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.bank-details.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
<form method="post" action="{{ $item->exists ? route('masters.bank-details.update', $item) : route('masters.bank-details.store') }}" class="master-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="form-row"><label for="bank_name">Bank Name</label><input id="bank_name" name="bank_name" value="{{ old('bank_name', $item->bank_name) }}" required></div>
        <div class="form-row"><label for="account_no">Account No</label><input id="account_no" name="account_no" value="{{ old('account_no', $item->account_no) }}" required></div>
        <div class="form-row"><label for="ifsc_no">IFSC</label><input id="ifsc_no" name="ifsc_no" value="{{ old('ifsc_no', $item->ifsc_no) }}" required></div>
        <div class="form-row"><label for="branch">Branch</label><input id="branch" name="branch" value="{{ old('branch', $item->branch) }}"></div>
        <div class="form-row checkboxes">
            <label><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $item->is_default))> Default</label>
        </div>
        <button type="submit" class="btn-primary">Save</button>
    </form>
    </div>
</div>
@endsection