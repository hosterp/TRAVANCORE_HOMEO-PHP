@extends('layouts.pharmacy')

@section('title', 'New Cheque Entry')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">New Cheque Entry</h1>
            <p class="list-page-subtitle">PDC capture for clearance workflow</p>
        </div>
        <a class="btn-ghost" href="{{ route('cheque-entries.index') }}">Back</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel form-panel" style="max-width:720px">
        <form method="post" action="{{ route('cheque-entries.store') }}">
            @csrf
            <div class="form-grid pro-form-grid">
                @include('pharmacy.cheque-entries._form')
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Save Cheque</button>
            </div>
        </form>
    </div>
</div>
@endsection
