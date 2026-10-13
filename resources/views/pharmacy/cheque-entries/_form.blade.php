@php
    $cheque = $cheque ?? null;
    $isEdit = (bool) optional($cheque)->exists;
    $chequeRef = $isEdit
        ? ($cheque->name ?: ('CHQ/'.str_pad((string) $cheque->id, 4, '0', STR_PAD_LEFT)))
        : 'NEW';
    $pipeline = ['draft', 'posted', 'bounced', 'paid', 'cancelled'];
    $pipelineState = $isEdit ? (strtolower((string) ($cheque->state ?? 'draft')) === 'cleared' ? 'paid' : strtolower((string) ($cheque->state ?? 'draft'))) : 'draft';
    $entryDate = $isEdit
        ? optional($cheque->created_at)->format('d/m/Y')
        : now()->format('d/m/Y');
    $formAction = $isEdit
        ? route('cheque-entries.update', $cheque)
        : route('cheque-entries.store');
@endphp
<div class="list-page payment-book customer-payment-page pdc-detail-page pdc-form-page">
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
        </div>
        <div class="cpay-toolbar-right">
            <ol class="cpay-pipeline" aria-label="Cheque status">
                @foreach ($pipeline as $step)
                    <li class="{{ $pipelineState === $step ? 'is-active' : '' }}">
                        {{ ucfirst($step) }}
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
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

    <form method="post" action="{{ $formAction }}" class="pdc-entry-form">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="cpay-info-grid cpay-info-grid-3">
            <section class="cpay-card">
                <h2><i class="fa fa-file-text-o"></i> Cheque Information</h2>
                <dl class="cpay-fields">
                    <div>
                        <dt>Cheque No</dt>
                        <dd>
                            <input
                                class="odoo-input pdc-cheque-no-input"
                                type="text"
                                name="cheque_no"
                                value="{{ old('cheque_no', optional($cheque)->cheque_no) }}"
                                required
                                autofocus
                            >
                        </dd>
                    </div>
                    <div>
                        <dt>Cheque Date</dt>
                        <dd>
                            <input
                                class="odoo-input"
                                type="date"
                                name="cheque_date"
                                value="{{ old('cheque_date', optional($cheque)->cheque_date?->toDateString()) }}"
                            >
                        </dd>
                    </div>
                    <div>
                        <dt>Entry Date</dt>
                        <dd><span class="cpay-plain-input">{{ $entryDate }}</span></dd>
                    </div>
                    <div>
                        <dt>Clearance Date</dt>
                        <dd>
                            <input
                                class="odoo-input"
                                type="date"
                                name="deposit_date"
                                value="{{ old('deposit_date', optional($cheque)->deposit_date?->toDateString()) }}"
                            >
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="cpay-card">
                <h2><i class="fa fa-user"></i> Party Details</h2>
                <dl class="cpay-fields">
                    <div>
                        <dt>Customer Payment</dt>
                        <dd>
                            @if ($isEdit && $cheque->partnerPayment)
                                <a class="pdc-link" href="{{ route('partner-payments.show', $cheque->partnerPayment) }}">
                                    {{ $cheque->partnerPayment->name }}
                                </a>
                            @else
                                <span class="cpay-plain-input is-empty">—</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Name</dt>
                        <dd>
                            <select class="odoo-input" name="pharmacy_customer_id" required>
                                <option value="">Select customer</option>
                                @foreach ($customers as $c)
                                    <option value="{{ $c->id }}" @selected((string) old('pharmacy_customer_id', optional($cheque)->pharmacy_customer_id) === (string) $c->id)>
                                        {{ trim($c->name.($c->place ? ', '.$c->place : '')) }}
                                    </option>
                                @endforeach
                            </select>
                        </dd>
                    </div>
                    <div>
                        <dt>Total Amount</dt>
                        <dd>
                            <span class="cpay-plain-input">
                                {{ number_format((float) old('cheque_amount', optional($cheque)->cheque_amount ?? 0), 2) }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt>Cheque Amount</dt>
                        <dd>
                            <input
                                class="odoo-input"
                                type="number"
                                step="0.01"
                                min="0.01"
                                name="cheque_amount"
                                value="{{ old('cheque_amount', optional($cheque)->cheque_amount) }}"
                                required
                            >
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="cpay-card">
                <h2><i class="fa fa-university"></i> Bank Details</h2>
                <dl class="cpay-fields">
                    <div>
                        <dt>Bank</dt>
                        <dd>
                            <select class="odoo-input" name="bank_detail_id">
                                <option value="">—</option>
                                @foreach ($banks as $b)
                                    <option value="{{ $b->id }}" @selected((string) old('bank_detail_id', optional($cheque)->bank_detail_id) === (string) $b->id)>
                                        {{ $b->bank_name }}
                                    </option>
                                @endforeach
                            </select>
                        </dd>
                    </div>
                    <div>
                        <dt>Branch</dt>
                        <dd>
                            <input
                                class="odoo-input"
                                type="text"
                                name="branch"
                                value="{{ old('branch', optional($cheque)->branch) }}"
                            >
                        </dd>
                    </div>
                    <div>
                        <dt>IFSC Code</dt>
                        <dd>
                            <input
                                class="odoo-input"
                                type="text"
                                name="ifsc"
                                value="{{ old('ifsc', optional($cheque)->ifsc) }}"
                            >
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <section class="cpay-card pdc-linked-invoices">
            <div class="pdc-linked-head">
                <h2><i class="fa fa-link"></i> Linked Invoices</h2>
                <span class="pdc-select-invoices is-static">
                    <i class="fa fa-link"></i> Select Invoices
                </span>
            </div>
            <p class="pdc-empty-invoices">
                @if ($isEdit && $cheque->partnerPayment)
                    Invoices linked through customer payment {{ $cheque->partnerPayment->name }}.
                @else
                    Link invoices by connecting this cheque from a customer payment, or save and open the payment.
                @endif
            </p>
        </section>

        <div class="odoo-form-footer pdc-form-footer">
            <button class="btn-primary" type="submit">{{ $isEdit ? 'Update Cheque' : 'Save Cheque' }}</button>
            <a class="btn-ghost" href="{{ $isEdit ? route('cheque-entries.show', $cheque) : route('cheque-entries.index') }}">Discard</a>
        </div>
    </form>
</div>
