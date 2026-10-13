@extends('layouts.pharmacy')

@section('title', 'Payment History — '.($customer->name ?? 'Customer'))

@section('content')
@php
    $customerLabel = trim(($customer->name ?? '—').($customer->place ? ', '.$customer->place : ''));
@endphp
<div class="list-page payment-book customer-payment-page cpay-history-page">
    <div class="cpay-toolbar">
        <div class="cpay-toolbar-left">
            <nav class="cpay-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('partner-payments.index') }}">Customer Payments</a>
                <span>/</span>
                <strong>Payment History</strong>
            </nav>
            <div class="cpay-actions cpay-action-bar">
                <a class="btn-new" href="{{ route('partner-payments.create', ['pharmacy_customer_id' => $customer->id]) }}">New</a>
                <a class="btn-ghost" href="{{ route('partner-payments.index', ['pharmacy_customer_id' => $customer->id]) }}">Back</a>
            </div>
        </div>
    </div>

    <header class="cpay-hero">
        <div class="cpay-hero-title">
            <i class="fa fa-history" aria-hidden="true"></i>
            <div>
                <span class="cpay-hero-label">Payment History</span>
                <strong>{{ $customerLabel }}</strong>
            </div>
        </div>
        <div class="cpay-hero-balance">
            <span>Balance Amount</span>
            <strong>₹ {{ number_format($balanceAmount, 2) }}</strong>
        </div>
    </header>

    @include('pharmacy.partner-payments._history_tables', [
        'customer' => $customer,
        'receipts' => $receipts,
        'lineHistory' => $lineHistory,
        'totalAmount' => $totalAmount,
        'balanceAmount' => $balanceAmount,
    ])
</div>
@endsection
