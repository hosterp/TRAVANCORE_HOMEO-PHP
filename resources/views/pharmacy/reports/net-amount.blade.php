@extends('layouts.pharmacy')

@section('title', 'Sale Report')

@section('content')
<div class="list-page report-page net-amount-report-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Sale Report</h1>
            <p class="list-page-subtitle">Report Date: {{ \Illuminate\Support\Carbon::parse($reportDate)->format('d/m/Y') }}</p>
        </div>
        <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
    </div>

    <div class="net-amount-flow-grid">
        <article class="net-amount-flow-card">
            <h2 class="net-amount-flow-label">You Gave (Not Paid)</h2>
            <p class="net-amount-flow-value">₹ {{ number_format((float) $youGave, 2) }}</p>
            <a class="net-amount-flow-btn" href="{{ $youGaveUrl }}">View Details</a>
        </article>
        <article class="net-amount-flow-card">
            <h2 class="net-amount-flow-label">You Got (Pending)</h2>
            <p class="net-amount-flow-value">₹ {{ number_format((float) $youGot, 2) }}</p>
            <a class="net-amount-flow-btn" href="{{ $youGotUrl }}">View Details</a>
        </article>
    </div>
</div>
@endsection

@push('styles')
<style>
.net-amount-report-page {
    max-width: none !important;
    width: 100% !important;
}
.net-amount-flow-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.1rem;
    margin-top: 0.35rem;
}
.net-amount-flow-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
    padding: 1.25rem 1.25rem 1.1rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    min-height: 11rem;
}
.net-amount-flow-label {
    margin: 0;
    font-size: 0.82rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #1e3a5f;
}
.net-amount-flow-value {
    margin: 0;
    flex: 1 1 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.02em;
}
.net-amount-flow-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 42px;
    border-radius: 10px;
    background: linear-gradient(180deg, #2ea043 0%, #1a8a34 100%);
    border: 1px solid #178a2f;
    color: #fff !important;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 6px 14px rgba(26, 138, 52, 0.28);
}
.net-amount-flow-btn:hover {
    filter: brightness(1.05);
    color: #fff !important;
}
@media (max-width: 820px) {
    .net-amount-flow-grid {
        grid-template-columns: 1fr;
    }
    .net-amount-flow-value {
        font-size: 1.65rem;
    }
}
</style>
@endpush
