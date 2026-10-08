@extends('layouts.pharmacy')

@section('title', 'Cheque '.$cheque->cheque_no)

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Cheque {{ $cheque->cheque_no }}</h1>
            <p class="list-page-subtitle">
                {{ $cheque->customer?->name }}
                · {{ optional($cheque->cheque_date)->format('d M Y') }}
            </p>
        </div>
        <div class="header-actions">
            <span class="badge badge-{{ strtolower($cheque->state) }} badge-lg">{{ $cheque->state }}</span>
            <a class="btn-ghost" href="{{ route('cheque-entries.index') }}">Back</a>
            @if ($cheque->state === 'draft')
                <a class="btn-ghost" href="{{ route('cheque-entries.edit', $cheque) }}">Edit</a>
                <form method="post" action="{{ route('cheque-entries.post', $cheque) }}" style="display:inline">@csrf<button class="btn-primary" type="submit">Post</button></form>
            @endif
            @if ($cheque->canClear())
                <form method="post" action="{{ route('cheque-entries.clear', $cheque) }}" style="display:inline">@csrf<button class="btn-primary" type="submit">Clear</button></form>
            @endif
            @if (in_array($cheque->state, ['draft','posted','paid'], true))
                <form method="post" action="{{ route('cheque-entries.bounce', $cheque) }}" style="display:inline">@csrf<button class="btn-danger btn-sm" type="submit">Bounce</button></form>
            @endif
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="invoice-summary-cards">
        <div class="summary-card highlight">
            <span class="summary-label">Amount</span>
            <strong>₹ {{ number_format($cheque->cheque_amount, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Cheque Date</span>
            <strong style="font-size:1rem">{{ optional($cheque->cheque_date)->format('d M Y') }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Deposit</span>
            <strong style="font-size:1rem">{{ optional($cheque->deposit_date)->format('d M Y') ?: '—' }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Bank</span>
            <strong style="font-size:1rem">{{ $cheque->bankDetail?->bank_name ?? '—' }}</strong>
        </div>
    </div>
</div>
@endsection
