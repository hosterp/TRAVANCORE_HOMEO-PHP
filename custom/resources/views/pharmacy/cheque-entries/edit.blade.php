@extends('layouts.pharmacy')

@section('title', 'Edit Cheque Entry')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Edit Cheque {{ $cheque->cheque_no }}</h1>
            <p class="list-page-subtitle">Update PDC details</p>
        </div>
        <a class="btn-ghost" href="{{ route('cheque-entries.show', $cheque) }}">Back</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel form-panel" style="max-width:720px">
        <form method="post" action="{{ route('cheque-entries.update', $cheque) }}">
            @csrf
            @method('PUT')
            <div class="form-grid pro-form-grid">
                @include('pharmacy.cheque-entries._form', ['cheque' => $cheque])
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>
@endsection
