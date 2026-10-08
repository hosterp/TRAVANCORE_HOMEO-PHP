@extends('layouts.pharmacy')

@section('title', 'Edit Customer Payment')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Edit {{ $payment->name }}</h1>
            <p class="list-page-subtitle">Update &amp; re-allocate FIFO</p>
        </div>
        <a class="btn-ghost" href="{{ route('partner-payments.show', $payment) }}">Back</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel form-panel" style="max-width:720px">
        <form method="post" action="{{ route('partner-payments.update', $payment) }}">
            @csrf
            @method('PUT')
            <div class="form-grid pro-form-grid">
                @include('pharmacy.partner-payments._form', ['payment' => $payment])
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Update &amp; Re-allocate</button>
            </div>
        </form>
    </div>
</div>
@endsection
