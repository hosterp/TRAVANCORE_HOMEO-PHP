@php
    $payment = $payment ?? null;
    $isEdit = (bool) $payment;
    $titleRef = $isEdit ? ($payment->name ?? 'PAY') : 'NEW';
    $formAction = $isEdit
        ? route('partner-payments.update', $payment)
        : route('partner-payments.store');
    $backUrl = $isEdit
        ? route('partner-payments.show', $payment)
        : route('partner-payments.index');
    $submitLabel = $isEdit ? 'Update & Re-allocate' : 'Create & Allocate (FIFO)';
    $pipeline = ['draft', 'bounced', 'paid', 'confirmed', 'cancelled'];
    $activeState = strtolower((string) (optional($payment)->state ?? 'draft'));
@endphp

<div class="list-page payment-book customer-payment-page cpay-form-page">
    <div class="cpay-toolbar">
        <div class="cpay-toolbar-left">
            <nav class="cpay-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('partner-payments.index') }}">Customer Payments</a>
                <span>/</span>
                <strong>{{ $titleRef }}</strong>
            </nav>
            <div class="cpay-actions">
                <a class="btn-ghost" href="{{ $backUrl }}">Back</a>
                <button type="submit" form="cpay-main-form" class="btn-primary">{{ $submitLabel }}</button>
            </div>
        </div>
        <div class="cpay-toolbar-right">
            <ol class="cpay-pipeline" aria-label="Payment status">
                @foreach ($pipeline as $step)
                    <li class="{{ $activeState === $step ? 'is-active' : '' }}">
                        {{ $step === 'confirmed' ? 'confirmed' : ucfirst($step) }}
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <header class="cpay-hero">
        <div class="cpay-hero-title">
            <i class="fa fa-credit-card" aria-hidden="true"></i>
            <div>
                <span class="cpay-hero-label">Customer Payment</span>
                <strong>{{ $titleRef }}</strong>
            </div>
        </div>
        <div class="cpay-hero-balance">
            <span>{{ $isEdit ? 'Payment Amount' : 'New Receipt' }}</span>
            <strong id="cpay-hero-amount">₹ {{ number_format((float) old('received_amount', optional($payment)->received_amount ?? 0), 2) }}</strong>
        </div>
    </header>

    <form id="cpay-main-form" method="post" action="{{ $formAction }}" class="cpay-create-form">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="cpay-info-grid">
            <section class="cpay-card">
                <h2><i class="fa fa-user"></i> Customer &amp; Payment Info</h2>
                <div class="cpay-form-fields">
                    <label>
                        <span>Customer</span>
                        <select name="pharmacy_customer_id" required>
                            <option value="">Select credit bill customer</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('pharmacy_customer_id', optional($payment)->pharmacy_customer_id) == $c->id)>
                                    {{ $c->name }}{{ $c->place ? ', '.$c->place : '' }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span>Resp. Person</span>
                        <select name="responsible_person_id">
                            <option value="">—</option>
                            @foreach ($responsibles as $r)
                                <option value="{{ $r->id }}" @selected(old('responsible_person_id', optional($payment)->responsible_person_id) == $r->id)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span>Date</span>
                        <input type="date" name="date" value="{{ old('date', optional($payment)->date?->toDateString() ?? now()->toDateString()) }}" required>
                    </label>
                    <label>
                        <span>Clearance Date</span>
                        <input type="date" name="deposit_date" value="{{ old('deposit_date', optional($payment)->deposit_date?->toDateString()) }}">
                    </label>
                </div>
            </section>

            <section class="cpay-card">
                <h2><i class="fa fa-inr"></i> Financial Details</h2>
                <div class="cpay-form-fields">
                    <label>
                        <span>Payment Amount</span>
                        <input
                            class="cpay-amount-input"
                            type="number"
                            step="0.01"
                            min="0.01"
                            name="received_amount"
                            id="cpay-received-amount"
                            value="{{ old('received_amount', optional($payment)->received_amount) }}"
                            required
                        >
                    </label>
                    <label>
                        <span>Payment Mode</span>
                        <select name="payment_mode" required class="cpay-mode-select">
                            @foreach (['cash','upi','card','cheque'] as $mode)
                                <option value="{{ $mode }}" @selected(old('payment_mode', optional($payment)->payment_mode ?? 'cash') === $mode)>{{ ucfirst($mode) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="cpay-span-2">
                        <span>Remarks / Narration</span>
                        <textarea name="remarks" rows="3">{{ old('remarks', optional($payment)->remarks) }}</textarea>
                    </label>
                </div>
            </section>
        </div>

        <section class="cpay-card cpay-cheque-card">
            <h2><i class="fa fa-university"></i> Cheque &amp; Bank (optional)</h2>
            <div class="cpay-form-fields cpay-form-fields-4">
                <label>
                    <span>Cheque No</span>
                    <input type="text" name="cheque_no" value="{{ old('cheque_no', optional($payment)->cheque_no) }}">
                </label>
                <label>
                    <span>Cheque Date</span>
                    <input type="date" name="cheque_date" value="{{ old('cheque_date', optional($payment)->cheque_date?->toDateString()) }}">
                </label>
                <label>
                    <span>Bank</span>
                    <select name="bank_detail_id">
                        <option value="">—</option>
                        @foreach ($banks as $b)
                            <option value="{{ $b->id }}" @selected(old('bank_detail_id', optional($payment)->bank_detail_id) == $b->id)>{{ $b->bank_name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </section>

        <div class="cpay-form-actions">
            <button type="submit" class="btn-primary">{{ $submitLabel }}</button>
            <a class="btn-ghost" href="{{ $backUrl }}">Cancel</a>
        </div>
    </form>
</div>

@push('scripts')
<script>
(() => {
    const input = document.getElementById('cpay-received-amount');
    const hero = document.getElementById('cpay-hero-amount');
    if (!input || !hero) return;
    const sync = () => {
        const value = Number(input.value || 0);
        hero.textContent = '₹ ' + value.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    input.addEventListener('input', sync);
})();
</script>
@endpush
