@extends('layouts.pharmacy')

@section('title', $cheque->name ?? ('Cheque '.$cheque->cheque_no))

@section('content')
@php
    $rawState = strtolower((string) ($cheque->state ?? 'draft'));
    $pipelineState = $rawState === 'cleared' ? 'paid' : $rawState;
    $pipeline = ['draft', 'posted', 'bounced', 'paid', 'cancelled'];
    $chequeRef = $cheque->name ?: ('CHQ/'.str_pad((string) $cheque->id, 4, '0', STR_PAD_LEFT));
    $customerName = trim(($cheque->customer?->name ?? '—').($cheque->customer?->place ? ', '.$cheque->customer->place : ''));
    $payment = $cheque->partnerPayment;
    $paymentName = $payment?->name;
    $totalAmount = $payment
        ? (float) ($payment->lines->sum('total') ?: $payment->received_amount)
        : (float) $cheque->cheque_amount;
    $linkedInvoices = collect($payment?->lines)
        ->filter(fn ($line) => filled($line->invoice_number) || $line->customer_invoice_id)
        ->values();
    $position = $nav['position'] ?? null;
    $totalCount = $nav['total'] ?? null;
@endphp
<div class="list-page payment-book customer-payment-page pdc-detail-page">
    <div class="cpay-toolbar">
        <div class="cpay-toolbar-left">
            <div class="cpay-actions cpay-action-bar">
                <a class="odoo-btn-new" href="{{ route('cheque-entries.create') }}">New</a>
            </div>
            <nav class="cpay-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('cheque-entries.index') }}">PDC Details</a>
                <span>/</span>
                <strong>{{ $chequeRef }}</strong>
            </nav>
            <div class="cpay-actions cpay-action-bar">
                @if ($rawState === 'draft')
                    <a class="btn-ghost" href="{{ route('cheque-entries.edit', $cheque) }}">Edit</a>
                    <form method="post" action="{{ route('cheque-entries.post', $cheque) }}" class="inline-action">
                        @csrf
                        <button class="btn-primary" type="submit">Post</button>
                    </form>
                @endif
                @if ($cheque->canClear())
                    <form method="post" action="{{ route('cheque-entries.clear', $cheque) }}" class="inline-action">
                        @csrf
                        <button class="btn-clear-cheque" type="submit">Clear</button>
                    </form>
                @endif
                @if (in_array($rawState, ['draft', 'posted', 'paid'], true))
                    <form method="post" action="{{ route('cheque-entries.bounce', $cheque) }}" class="inline-action">
                        @csrf
                        <button class="btn-bounce-cheque" type="submit">Bounce</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="cpay-toolbar-right">
            <ol class="cpay-pipeline" aria-label="Cheque status">
                @foreach ($pipeline as $step)
                    <li class="{{ $pipelineState === $step ? 'is-active' : '' }}{{ $pipelineState === $step && $step === 'cancelled' ? 'is-cancelled' : '' }}{{ $rawState === 'cleared' && $step === 'paid' ? 'is-done' : '' }}">
                        {{ ucfirst($step) }}
                    </li>
                @endforeach
            </ol>
            @if ($position && $totalCount)
                <div class="cpay-pager">
                    @if ($nav['prev'] ?? null)
                        <a class="cpay-pager-btn" href="{{ route('cheque-entries.show', $nav['prev']) }}" title="Previous">&lsaquo;</a>
                    @else
                        <span class="cpay-pager-btn is-disabled">&lsaquo;</span>
                    @endif
                    <span>{{ $position }} / {{ $totalCount }}</span>
                    @if ($nav['next'] ?? null)
                        <a class="cpay-pager-btn" href="{{ route('cheque-entries.show', $nav['next']) }}" title="Next">&rsaquo;</a>
                    @else
                        <span class="cpay-pager-btn is-disabled">&rsaquo;</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <header class="cpay-hero pdc-hero">
        <div class="cpay-hero-title">
            <i class="fa fa-money-check" aria-hidden="true"></i>
            <div>
                <span class="cpay-hero-label">Cheque Details / PDC Entry</span>
                <strong>{{ $chequeRef }}</strong>
            </div>
        </div>
    </header>

    <div class="cpay-info-grid cpay-info-grid-3">
        <section class="cpay-card">
            <h2><i class="fa fa-file-text-o"></i> Cheque Information</h2>
            <dl class="cpay-fields">
                <div>
                    <dt>Cheque No</dt>
                    <dd><span class="cpay-amount-pill pdc-cheque-no">{{ $cheque->cheque_no ?: '—' }}</span></dd>
                </div>
                <div>
                    <dt>Cheque Date</dt>
                    <dd>{{ optional($cheque->cheque_date)->format('d/m/Y') ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Entry Date</dt>
                    <dd>{{ optional($cheque->created_at)->format('d/m/Y') ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Clearance Date</dt>
                    <dd>{{ optional($cheque->deposit_date)->format('d/m/Y') ?: '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="cpay-card">
            <h2><i class="fa fa-user"></i> Party Details</h2>
            <dl class="cpay-fields">
                <div>
                    <dt>Customer Payment</dt>
                    <dd>
                        @if ($payment)
                            <a class="pdc-link" href="{{ route('partner-payments.show', $payment) }}">{{ $paymentName }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Name</dt>
                    <dd>{{ $customerName }}</dd>
                </div>
                <div>
                    <dt>Total Amount</dt>
                    <dd>{{ number_format($totalAmount, 2) }}</dd>
                </div>
                <div>
                    <dt>Cheque Amount</dt>
                    <dd>{{ number_format((float) $cheque->cheque_amount, 2) }}</dd>
                </div>
            </dl>
        </section>

        <section class="cpay-card">
            <h2><i class="fa fa-university"></i> Bank Details</h2>
            <dl class="cpay-fields">
                <div>
                    <dt>Bank</dt>
                    <dd>{{ $cheque->bankDetail?->bank_name ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Branch</dt>
                    <dd>{{ $cheque->branch ?: '—' }}</dd>
                </div>
                <div>
                    <dt>IFSC Code</dt>
                    <dd>{{ $cheque->ifsc ?: '—' }}</dd>
                </div>
            </dl>
        </section>
    </div>

    <section class="cpay-card pdc-linked-invoices">
        <div class="pdc-linked-head">
            <h2><i class="fa fa-link"></i> Linked Invoices</h2>
            @if ($rawState === 'draft')
                <a class="pdc-select-invoices" href="{{ route('cheque-entries.edit', $cheque) }}">
                    <i class="fa fa-link"></i> Select Invoices
                </a>
            @else
                <span class="pdc-select-invoices is-static">
                    <i class="fa fa-link"></i> Select Invoices
                </span>
            @endif
        </div>

        <div class="pdc-invoice-chips">
            @forelse ($linkedInvoices as $line)
                @php
                    $invoiceLabel = trim(
                        ($line->invoice_number ?: ('#'.$line->customer_invoice_id))
                        .' - '.$customerName
                        .' - '.(optional($line->invoice?->invoice_date)->format('Y-m-d')
                            ?: optional($payment?->date)->format('Y-m-d')
                            ?: '')
                    );
                @endphp
                <span class="pdc-invoice-chip" title="{{ $invoiceLabel }}">
                    <span>{{ $invoiceLabel }}</span>
                </span>
            @empty
                <p class="pdc-empty-invoices">No invoices linked to this cheque.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
