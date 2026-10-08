@extends('layouts.pharmacy')

@section('title', 'New Customer Payment')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">New Customer Payment</h1>
            <p class="list-page-subtitle">Receive &amp; allocate against credit bills</p>
        </div>
        <a class="btn-ghost" href="{{ route('partner-payments.index') }}">Back</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel form-panel" style="max-width:720px">
        <form method="post" action="{{ route('partner-payments.store') }}">
            @csrf
            <div class="form-grid pro-form-grid">
                @include('pharmacy.partner-payments._form')
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Create &amp; Allocate (FIFO)</button>
            </div>
        </form>
    </div>
</div>
@endsection
