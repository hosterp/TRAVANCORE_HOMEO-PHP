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
    $pipeline = ['draft', 'bounced', 'paid', 'confirmed', 'cancelled'];
    $activeState = strtolower((string) (optional($payment)->state ?? 'draft'));
    $validatedDisplay = old('validated_by', optional($payment)->validated_by ?: (auth()->user()?->name ?? '—'));
    $paymentMode = old('payment_mode', optional($payment)->payment_mode ?? 'cash');
    $isChequeMode = $paymentMode === 'cheque';
@endphp

<div class="list-page payment-book customer-payment-page cpay-form-page">
    <div class="cpay-toolbar">
        <div class="cpay-toolbar-left">
            <nav class="cpay-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('partner-payments.index') }}">Customer Payments</a>
                <span>/</span>
                <strong>{{ $titleRef }}</strong>
            </nav>
            <div class="cpay-actions cpay-action-bar">
                <a class="odoo-btn-new" href="{{ route('partner-payments.create') }}">New</a>
                <button type="button" class="btn-pay-bill js-cpay-submit" data-after-action="pay_bill">Pay Bill</button>
                <span id="cpay-cheque-actions" class="cpay-cheque-actions" @if(! $isChequeMode) hidden @endif>
                    @if ($isEdit && $payment->isCheque())
                        <button type="button" class="btn-bounce-cheque js-open-cpay-bounce-wizard">Bounce Cheque</button>
                        <form method="post" action="{{ route('partner-payments.clear-cheque', $payment) }}" class="inline-action" id="cpay-clear-cheque-form">
                            @csrf
                            <button type="submit" class="btn-clear-cheque">Clear Cheque</button>
                        </form>
                    @else
                        <button type="button" class="btn-bounce-cheque" disabled title="Save payment first">Bounce Cheque</button>
                        <button type="button" class="btn-clear-cheque" disabled title="Save payment first">Clear Cheque</button>
                    @endif
                </span>
                <button
                    type="button"
                    class="btn-discard-pay js-cpay-discard"
                    data-discard-url="{{ $backUrl }}"
                    title="Discard this entry and go back"
                >Discard</button>
                <a class="btn-cancel-pay" href="{{ $isEdit ? route('partner-payments.show', $payment) : $backUrl }}">Cancel</a>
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
            <span id="cpay-hero-label">Outstanding Balance</span>
            <strong id="cpay-hero-amount">₹ 0.00</strong>
        </div>
    </header>

    <form id="cpay-main-form" method="post" action="{{ $formAction }}" class="cpay-create-form">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="after_action" id="cpay-after-action" value="pay_bill">
        <input type="hidden" name="password" id="cpay-staff-password" value="">

        <div class="cpay-info-grid {{ $isChequeMode ? 'cpay-info-grid-3' : '' }}" id="cpay-info-grid">
            <section class="cpay-card">
                <h2><i class="fa fa-user"></i> Customer &amp; Payment Info</h2>
                <div class="cpay-form-fields">
                    @php
                        $selectedCustomerId = old('pharmacy_customer_id', optional($payment)->pharmacy_customer_id);
                        $selectedCustomerName = '';
                        foreach ($customers as $c) {
                            if ((string) $selectedCustomerId === (string) $c->id) {
                                $selectedCustomerName = $c->name;
                                break;
                            }
                        }
                        $selectedResponsibleId = old('responsible_person_id', optional($payment)->responsible_person_id);
                        $selectedResponsibleName = '';
                        foreach ($responsibles as $r) {
                            if ((string) $selectedResponsibleId === (string) $r->id) {
                                $selectedResponsibleName = $r->name;
                                break;
                            }
                        }
                    @endphp
                    <label>
                        <span>Customer</span>
                        <input type="hidden" name="pharmacy_customer_id" id="cpay-customer" value="{{ $selectedCustomerId ?: '' }}" required>
                        <input
                            type="text"
                            id="cpay-customer-search"
                            list="cpay-customer-options"
                            value="{{ $selectedCustomerName }}"
                            placeholder=""
                            autocomplete="off"
                            required
                        >
                        <datalist id="cpay-customer-options">
                            @foreach ($customers as $c)
                                <option
                                    value="{{ $c->name }}"
                                    data-id="{{ $c->id }}"
                                    data-old-balance="{{ number_format((float) ($c->old_balance ?? 0), 2, '.', '') }}"
                                    data-advance-amount="{{ number_format((float) ($c->advance_amount ?? 0), 2, '.', '') }}"
                                ></option>
                            @endforeach
                        </datalist>
                    </label>
                    <label>
                        <span>Resp. Person</span>
                        <input type="hidden" name="responsible_person_id" id="cpay-responsible" value="{{ $selectedResponsibleId ?: '' }}">
                        <input
                            type="text"
                            id="cpay-responsible-search"
                            list="cpay-responsible-options"
                            value="{{ $selectedResponsibleName }}"
                            placeholder=""
                            autocomplete="off"
                        >
                        <datalist id="cpay-responsible-options">
                            @foreach ($responsibles as $r)
                                <option value="{{ $r->name }}" data-id="{{ $r->id }}"></option>
                            @endforeach
                        </datalist>
                    </label>
                    <label>
                        <span>Date</span>
                        <input type="text" name="date" id="cpay-date" class="rpt-date-input" value="{{ old('date', optional($payment)->date?->format('d/m/Y') ?? now()->format('d/m/Y')) }}" required placeholder="DD/MM/YYYY" autocomplete="off">
                    </label>
                    <label>
                        <span>Clearance Date</span>
                        <input type="text" name="deposit_date" class="rpt-date-input" value="{{ old('deposit_date', optional($payment)->deposit_date?->format('d/m/Y')) }}" placeholder="DD/MM/YYYY" autocomplete="off">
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
                        <span>Advance Amt</span>
                        <input type="text" id="cpay-advance-amt" value="{{ number_format((float) old('advance_amt', optional($payment)->advance_amt ?? 0), 2, '.', '') }}" readonly class="cpay-readonly">
                    </label>
                    <label class="cpay-check-label">
                        <span>Use Advance</span>
                        <span class="cpay-check">
                            <input type="checkbox" name="use_advance" id="cpay-use-advance" value="1" @checked(old('use_advance', optional($payment)->use_advance))>
                        </span>
                    </label>
                    <label>
                        <span>Old Balance</span>
                        <input
                            type="text"
                            id="cpay-old-balance"
                            value="{{ number_format((float) old('old_balance', optional($payment)->old_balance ?? 0), 2, '.', '') }}"
                            readonly
                            class="cpay-readonly"
                        >
                    </label>
                    <label class="cpay-check-label">
                        <span>Pay Old Balance</span>
                        <span class="cpay-check">
                            <input type="checkbox" name="paid_old_balance" id="cpay-paid-old-balance" value="1" @checked(old('paid_old_balance', optional($payment)->paid_old_balance))>
                        </span>
                    </label>
                    <label>
                        <span>Payment Mode</span>
                        <select name="payment_mode" id="cpay-payment-mode" required class="cpay-mode-select">
                            @foreach (['cash', 'credit', 'advance', 'upi', 'card', 'cheque'] as $mode)
                                <option value="{{ $mode }}" @selected($paymentMode === $mode)>{{ ucfirst($mode) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span>Validated By</span>
                        <input type="text" value="{{ $validatedDisplay }}" readonly class="cpay-readonly">
                    </label>
                    <label class="cpay-span-2" id="cpay-remarks-wrap">
                        <span>Remarks / Narration</span>
                        <textarea name="remarks" rows="3">{{ old('remarks', optional($payment)->remarks) }}</textarea>
                    </label>
                </div>
            </section>

            <section class="cpay-card cpay-cheque-card" id="cpay-cheque-card" @if(! $isChequeMode) hidden @endif>
                <h2><i class="fa fa-university"></i> Cheque Details</h2>
                <div class="cpay-form-fields cpay-form-fields-1">
                    <label>
                        <span>Cheque No</span>
                        <input type="text" name="cheque_no" value="{{ old('cheque_no', optional($payment)->cheque_no) }}">
                    </label>
                    @php
                        $selectedChequeBank = old('cheque_bank', optional($payment)->cheque_bank);
                        $bankNames = collect($banks)->pluck('bank_name')->filter()->unique()->values();
                    @endphp
                    <label>
                        <span class="cpay-label-with-link">
                            Bank
                            <a class="cpay-master-link" href="{{ route('masters.bank-details.index') }}" target="_blank" title="Open Credited Bank master">
                                Bank page <i class="fa fa-external-link" aria-hidden="true"></i>
                            </a>
                        </span>
                        <select name="cheque_bank" id="cpay-cheque-bank">
                            <option value="">Select bank</option>
                            @foreach ($banks as $b)
                                <option
                                    value="{{ $b->bank_name }}"
                                    data-branch="{{ $b->branch }}"
                                    data-ifsc="{{ $b->ifsc_no }}"
                                    @selected((string) $selectedChequeBank === (string) $b->bank_name)
                                >{{ $b->bank_name }}@if($b->account_no) ({{ $b->account_no }})@endif</option>
                            @endforeach
                            @if ($selectedChequeBank && ! $bankNames->contains($selectedChequeBank))
                                <option value="{{ $selectedChequeBank }}" selected>{{ $selectedChequeBank }}</option>
                            @endif
                        </select>
                    </label>
                    <label>
                        <span>Branch</span>
                        <input type="text" id="cpay-cheque-branch" name="cheque_branch" value="{{ old('cheque_branch', optional($payment)->cheque_branch) }}">
                    </label>
                    <label>
                        <span>IFSC</span>
                        <input type="text" id="cpay-cheque-ifsc" name="cheque_ifsc" value="{{ old('cheque_ifsc', optional($payment)->cheque_ifsc) }}">
                    </label>
                    <label>
                        <span class="cpay-label-with-link">
                            Credited To
                            <a class="cpay-master-link" href="{{ route('masters.bank-details.create') }}" target="_blank" title="Add bank">
                                Add bank <i class="fa fa-plus" aria-hidden="true"></i>
                            </a>
                        </span>
                        <select name="bank_detail_id" id="cpay-bank-detail">
                            <option value="">—</option>
                            @foreach ($banks as $b)
                                <option
                                    value="{{ $b->id }}"
                                    data-bank-name="{{ $b->bank_name }}"
                                    data-branch="{{ $b->branch }}"
                                    data-ifsc="{{ $b->ifsc_no }}"
                                    @selected(old('bank_detail_id', optional($payment)->bank_detail_id) == $b->id)
                                >{{ $b->bank_name }}@if($b->account_no) — {{ $b->account_no }}@endif</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span>Cheque Date</span>
                        <input type="text" name="cheque_date" class="rpt-date-input" value="{{ old('cheque_date', optional($payment)->cheque_date?->format('d/m/Y')) }}" placeholder="DD/MM/YYYY" autocomplete="off">
                    </label>
                </div>
            </section>
        </div>

        <div class="cpay-invoices list-panel">
            <div class="cpay-tab-row">
                <div class="cpay-tab">Invoices</div>
                <label class="cpay-invoice-search">
                    <i class="fa fa-search" aria-hidden="true"></i>
                    <input type="search" id="cpay-invoice-scan" placeholder="Scan or type invoice" autocomplete="off">
                </label>
            </div>
            <div class="table-scroll">
                <table class="pro-table cpay-table" id="cpay-invoices-table">
                    <thead>
                    <tr>
                        <th>Number</th>
                        <th>Invoice Date</th>
                        <th class="num">Total</th>
                        <th class="num">Balance</th>
                        <th class="num">Pay Amount</th>
                        <th>Status</th>
                        <th>Responsible Person</th>
                        <th>Narration</th>
                        <th class="num">Select</th>
                    </tr>
                    </thead>
                    <tbody id="cpay-invoices-body">
                        <tr class="cpay-empty-row"><td colspan="9" class="empty-row">Select a customer to list open credit bills.</td></tr>
                    </tbody>
                    <tfoot id="cpay-invoices-foot" hidden>
                    <tr>
                        <td colspan="2" class="cell-strong">Totals</td>
                        <td class="num cell-strong" id="cpay-total-sum">₹ 0.00</td>
                        <td class="num cell-strong" id="cpay-balance-sum">₹ 0.00</td>
                        <td class="num cell-strong" id="cpay-pay-sum">₹ 0.00</td>
                        <td colspan="4"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <aside class="cpay-footer-summary" id="cpay-footer-summary">
            <div><span>Total Amount</span><strong id="cpay-footer-total">₹ 0.00</strong></div>
            <div><span>Balance Amount</span><strong id="cpay-footer-balance">₹ 0.00</strong></div>
            <div><span>Validated By</span><strong>{{ $validatedDisplay }}</strong></div>
        </aside>

    </form>
</div>

@push('styles')
<style>
.rpt-date-wrap { position: relative; display: block; width: 100%; }
.rpt-date-wrap .rpt-date-input { width: 100%; padding-right: 2.35rem !important; box-sizing: border-box; }
.rpt-date-wrap .rpt-date-native { position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px; left: 0; bottom: 0; border: 0; padding: 0; margin: 0; }
.rpt-date-wrap .rpt-date-cal-btn { position: absolute; top: 50%; right: 0.2rem; transform: translateY(-50%); width: 30px; height: 30px; border: 0; border-radius: 4px; background: transparent; color: #475569; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
</style>
@endpush
@push('scripts')
<script src="{{ asset('js/pharmacy/report-date-picker.js') }}?v={{ @filemtime(public_path('js/pharmacy/report-date-picker.js')) ?: time() }}"></script>
<script>
(() => {
    const money = (value) => '₹ ' + Number(value || 0).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
    const moneyPlain = (value) => Number(value || 0).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const customer = document.getElementById('cpay-customer');
    const customerSearch = document.getElementById('cpay-customer-search');
    const customerOptions = document.getElementById('cpay-customer-options');
    const responsible = document.getElementById('cpay-responsible');
    const responsibleSearch = document.getElementById('cpay-responsible-search');
    const responsibleOptions = document.getElementById('cpay-responsible-options');
    const oldBalance = document.getElementById('cpay-old-balance');
    const paidOldBalance = document.getElementById('cpay-paid-old-balance');
    const advanceAmt = document.getElementById('cpay-advance-amt');
    const receivedAmount = document.getElementById('cpay-received-amount');
    const useAdvance = document.getElementById('cpay-use-advance');
    const payOldBalance = document.querySelector('input[name="paid_old_balance"]');
    const hero = document.getElementById('cpay-hero-amount');
    const body = document.getElementById('cpay-invoices-body');
    const foot = document.getElementById('cpay-invoices-foot');
    const scan = document.getElementById('cpay-invoice-scan');
    const invoicesUrlTemplate = @json(route('partner-payments.customer-invoices', ['pharmacy_customer' => '__ID__']));
    let invoiceRows = [];
    let autoOldBalancePaymentAmount = null;

    const findDatalistOption = (listEl, typed) => {
        if (!listEl) {
            return null;
        }
        const needle = String(typed || '').trim().toLowerCase();
        if (!needle) {
            return null;
        }
        const normalize = (s) => String(s || '').toLowerCase().replace(/[^a-z0-9]/g, '');
        const normNeedle = normalize(needle);
        const options = Array.from(listEl.querySelectorAll('option'));
        let match = options.find((opt) => normalize(opt.value) === normNeedle);
        if (!match) {
            match = options.find((opt) => String(opt.getAttribute('data-id') || '').trim() === needle);
        }
        if (!match) {
            match = options.find((opt) => normalize(opt.value).includes(normNeedle));
        }
        return match || null;
    };

    const syncCustomerFromSearch = () => {
        if (!customer || !customerSearch) {
            return;
        }
        const option = findDatalistOption(customerOptions, customerSearch.value);
        customer.value = option ? (option.getAttribute('data-id') || '') : '';
        return option;
    };

    const syncResponsibleFromSearch = () => {
        if (!responsible || !responsibleSearch) {
            return;
        }
        const option = findDatalistOption(responsibleOptions, responsibleSearch.value);
        responsible.value = option ? (option.getAttribute('data-id') || '') : '';
        if (!String(responsibleSearch.value || '').trim()) {
            responsible.value = '';
        }
    };

    const parseMoneyInput = (value) => {
        const raw = String(value || '').replace(/,/g, '').trim();
        const num = Number(raw);
        return Number.isFinite(num) ? num : 0;
    };

    const roundMoney = (value) => Math.round(Number(value || 0) * 100) / 100;
    let baseOldBalance = 0;

    // Mirrors PaymentAllocationService: an old-balance payment uses
    // min(received amount, old balance) before any invoice allocation.
    const syncOldBalanceDisplay = () => {
        if (!oldBalance) {
            return;
        }
        const appliedToOldBalance = paidOldBalance?.checked
            ? Math.min(baseOldBalance, parseMoneyInput(receivedAmount?.value))
            : 0;
        oldBalance.value = moneyPlain(Math.max(0, roundMoney(baseOldBalance - appliedToOldBalance)));
    };

    const setOldBalanceBase = (amount) => {
        baseOldBalance = Math.max(0, roundMoney(amount));
        syncOldBalanceDisplay();
    };

    payOldBalance?.addEventListener('change', () => syncOldBalancePaymentAmount());
    receivedAmount?.addEventListener('input', () => {
        if (autoOldBalancePaymentAmount !== null
            && Math.abs(parseMoneyInput(receivedAmount.value) - autoOldBalancePaymentAmount) >= 0.005) {
            autoOldBalancePaymentAmount = null;
        }
    });

    const setAdvanceAmtDisplay = (amount) => {
        if (!advanceAmt) {
            return;
        }
        advanceAmt.value = moneyPlain(amount);
    };

    const renderEmpty = (message) => {
        body.innerHTML = `<tr class="cpay-empty-row"><td colspan="9" class="empty-row">${message}</td></tr>`;
        foot.hidden = true;
        hero.textContent = money(0);
        document.getElementById('cpay-footer-total').textContent = money(0);
        document.getElementById('cpay-footer-balance').textContent = money(0);
        document.getElementById('cpay-total-sum').textContent = money(0);
        document.getElementById('cpay-balance-sum').textContent = money(0);
        document.getElementById('cpay-pay-sum').textContent = money(0);
    };

    const renderInvoices = (rows) => {
        const query = (scan?.value || '').trim().toLowerCase();
        const visible = rows.filter((row) => !query || String(row.number).toLowerCase().includes(query));
        if (!visible.length) {
            renderEmpty(rows.length ? 'No matching invoices.' : 'No open credit bills for this customer.');
            if (rows.length) {
                const total = rows.reduce((sum, row) => sum + Number(row.total || 0), 0);
                const balance = rows.reduce((sum, row) => sum + Number(row.balance || 0), 0);
                hero.textContent = money(balance);
            }
            return;
        }

        body.innerHTML = visible.map((row) => `
            <tr data-number="${String(row.number).toLowerCase()}" data-invoice-id="${row.id}">
                <td class="cell-strong">${row.number}</td>
                <td>${row.invoice_date}</td>
                <td class="num">${money(row.total)}</td>
                <td class="num">${money(row.balance)}</td>
                <td class="num">${money(row.pay_amount)}</td>
                <td><span class="badge badge-${String(row.status_key || 'not_paid').replace(/_/g, '-')}">${row.status}</span></td>
                <td>${row.responsible || '—'}</td>
                <td>${row.narration || ''}</td>
                <td class="num">
                    <input type="checkbox" class="js-cpay-invoice-select" name="selected_invoice_ids[]" value="${row.id}" form="cpay-main-form" checked aria-label="Select invoice ${row.number}">
                </td>
            </tr>
        `).join('');

        const total = rows.reduce((sum, row) => sum + Number(row.total || 0), 0);
        const balance = rows.reduce((sum, row) => sum + Number(row.balance || 0), 0);
        const pay = rows.reduce((sum, row) => sum + Number(row.pay_amount || 0), 0);
        foot.hidden = false;
        document.getElementById('cpay-total-sum').textContent = money(total);
        document.getElementById('cpay-balance-sum').textContent = money(balance);
        document.getElementById('cpay-pay-sum').textContent = money(pay);
        document.getElementById('cpay-footer-total').textContent = money(total);
        document.getElementById('cpay-footer-balance').textContent = money(balance);
        hero.textContent = money(balance);
    };

    const applyCustomerBalancesFromOption = () => {
        const selected = syncCustomerFromSearch();
        const optionOld = selected ? Number(selected.getAttribute('data-old-balance') || 0) : 0;
        const optionAdvance = selected ? Number(selected.getAttribute('data-advance-amount') || 0) : 0;
        setOldBalanceBase(optionOld);
        setAdvanceAmtDisplay(optionAdvance);
    };

    const loadCustomerInvoices = async (customerId) => {
        if (!customerId) {
            invoiceRows = [];
            setOldBalanceBase(0);
            setAdvanceAmtDisplay(0);
            renderEmpty('Select a customer to list open credit bills.');
            return;
        }

        applyCustomerBalancesFromOption();
        body.innerHTML = `<tr class="cpay-empty-row"><td colspan="9" class="empty-row">Loading invoices…</td></tr>`;
        try {
            console.log('loading invoices for customer id:', customerId);
            const response = await fetch(invoicesUrlTemplate.replace('__ID__', encodeURIComponent(customerId)), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            console.log('response status:', response.status);
            if (!response.ok) {
                throw new Error('Failed to load invoices');
            }
            const data = await response.json();
            setOldBalanceBase(data.old_balance);
            setAdvanceAmtDisplay(data.advance_amt);
            syncOldBalancePaymentAmount(true);
            invoiceRows = Array.isArray(data.invoices) ? data.invoices : [];
            renderInvoices(invoiceRows);
        } catch (error) {
            console.error('loadCustomerInvoices error:', error);
            invoiceRows = [];
            renderEmpty('Could not load invoices for this customer.');
        }
    };

    const onCustomerPicked = () => {
        const option = syncCustomerFromSearch();
        if (useAdvance?.checked) {
            useAdvance.checked = false;
        }
        const customerId = option ? (option.getAttribute('data-id') || '') : (customer?.value || '');
        loadCustomerInvoices(customerId);
    };

    if (customerSearch) {
        customerSearch.addEventListener('change', onCustomerPicked);
        customerSearch.addEventListener('blur', onCustomerPicked);
        customerSearch.addEventListener('input', () => {
            const opt = syncCustomerFromSearch();
            const id = opt ? (opt.getAttribute('data-id') || '') : '';
            if (id) {
                loadCustomerInvoices(id);
            }
        });
    }
    if (responsibleSearch) {
        responsibleSearch.addEventListener('change', syncResponsibleFromSearch);
        responsibleSearch.addEventListener('blur', syncResponsibleFromSearch);
    }
    if (customer) {
        if (customer.value) {
            loadCustomerInvoices(customer.value);
        } else {
            renderEmpty('Select a customer to list open credit bills.');
        }
    }

    const syncAdvancePaymentMode = () => {
        const mode = document.getElementById('cpay-payment-mode');
        if (!mode) {
            return;
        }
        if (useAdvance.checked) {
            mode.value = 'advance';
        } else if (mode.value === 'advance') {
            mode.value = 'cash';
        }
        mode.dispatchEvent(new Event('change', { bubbles: true }));
    };

    if (useAdvance) {
        useAdvance.addEventListener('change', () => {
            if (useAdvance.checked) {
                autoOldBalancePaymentAmount = null;
            }
            syncAdvancePaymentMode();
            if (!useAdvance.checked) {
                syncOldBalancePaymentAmount();
            }
        });
        if (useAdvance.checked) {
            syncAdvancePaymentMode();
        }
    }

    // Keep the checkbox and Advance mode in sync when the mode is changed manually.
    const advanceModeField = document.getElementById('cpay-payment-mode');
    if (advanceModeField && useAdvance) {
        advanceModeField.addEventListener('change', () => {
            if (advanceModeField.value === 'advance') {
                if (!useAdvance.checked) {
                    useAdvance.checked = true;
                    autoOldBalancePaymentAmount = null;
                }
            } else if (useAdvance.checked) {
                useAdvance.checked = false;
                syncOldBalancePaymentAmount();
            }
        });
    }

    if (scan) {
        scan.addEventListener('input', () => renderInvoices(invoiceRows));
    }

    const modeSelect = document.getElementById('cpay-payment-mode');
    const chequeCard = document.getElementById('cpay-cheque-card');
    const chequeActions = document.getElementById('cpay-cheque-actions');
    const infoGrid = document.getElementById('cpay-info-grid');
    const syncChequeMode = () => {
        const isCheque = modeSelect && modeSelect.value === 'cheque';
        if (chequeCard) chequeCard.hidden = !isCheque;
        if (chequeActions) chequeActions.hidden = !isCheque;
        if (infoGrid) infoGrid.classList.toggle('cpay-info-grid-3', !!isCheque);
    };
    if (modeSelect) {
        modeSelect.addEventListener('change', syncChequeMode);
        syncChequeMode();
    }

    const chequeBank = document.getElementById('cpay-cheque-bank');
    const chequeBranch = document.getElementById('cpay-cheque-branch');
    const chequeIfsc = document.getElementById('cpay-cheque-ifsc');
    const fillBranchIfscFromOption = (option) => {
        if (! option || (! chequeBranch && ! chequeIfsc)) {
            return;
        }
        const branch = option.getAttribute('data-branch') || '';
        const ifsc = option.getAttribute('data-ifsc') || '';
        if (chequeBranch && branch) {
            chequeBranch.value = branch;
        }
        if (chequeIfsc && ifsc) {
            chequeIfsc.value = ifsc;
        }
    };
    if (chequeBank) {
        chequeBank.addEventListener('change', () => {
            fillBranchIfscFromOption(chequeBank.options[chequeBank.selectedIndex]);
        });
    }

    const mainForm = document.getElementById('cpay-main-form');
    const passwordWizard = document.getElementById('cpay-form-password-wizard');
    const passwordForm = document.getElementById('cpay-form-password-form');
    const passwordInput = passwordWizard ? (passwordWizard.querySelector('input[data-password-field]') || passwordWizard.querySelector('input[type="password"]')) : null;
    const afterActionInput = document.getElementById('cpay-after-action');
    const staffPasswordHidden = document.getElementById('cpay-staff-password');

    const openPasswordWizard = () => {
        if (!passwordWizard) {
            return;
        }
        passwordWizard.hidden = false;
        passwordWizard.setAttribute('aria-hidden', 'false');
        if (passwordInput) {
            passwordInput.value = '';
            passwordInput.focus();
        }
    };

    const closePasswordWizard = () => {
        if (!passwordWizard) {
            return;
        }
        passwordWizard.hidden = true;
        passwordWizard.setAttribute('aria-hidden', 'true');
    };

    document.querySelectorAll('.js-cpay-submit').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (afterActionInput) {
                afterActionInput.value = btn.getAttribute('data-after-action') || 'pay_bill';
            }
            syncCustomerFromSearch();
            syncResponsibleFromSearch();
            openPasswordWizard();
        });
    });

    if (passwordWizard) {
        passwordWizard.querySelectorAll('.js-close-cpay-form-password-wizard').forEach((el) => {
            el.addEventListener('click', closePasswordWizard);
        });
    }

    if (passwordForm && mainForm) {
        passwordForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const pwd = passwordInput ? passwordInput.value : '';
            if (!pwd) {
                return;
            }
            if (staffPasswordHidden) {
                staffPasswordHidden.value = pwd;
            }
            closePasswordWizard();
            mainForm.requestSubmit();
        });
    }

    // Keyboard flow: Customer is focused on open, then Enter walks down the entry fields
    // (Customer -> Resp. Person -> Date -> Payment Amount -> Payment Mode), and F12
    // fires Pay Bill first, then the wizard's continue step on the second press.
    const dateField = document.getElementById('cpay-date');
    const focusOrder = [customerSearch, responsibleSearch, dateField, receivedAmount, modeSelect].filter(Boolean);
    const focusAfter = (field) => {
        const index = focusOrder.indexOf(field);
        return index >= 0 ? (focusOrder[index + 1] || null) : null;
    };

    if (mainForm) {
        mainForm.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) {
                return;
            }
            const field = event.target;
            const next = focusAfter(field);
            if (!next) {
                return;
            }
            if (field === customerSearch || field === responsibleSearch) {
                // Leave the browser's Enter handling alone so an open datalist suggestion
                // can still be committed; the field's change handler finishes the sync.
                if (field === customerSearch) {
                    onCustomerPicked();
                } else {
                    syncResponsibleFromSearch();
                }
                next.focus();
                return;
            }
            event.preventDefault();
            next.focus();
        });
    }

    // Picking a customer from the dropdown hands the user straight to Resp. Person.
    if (customerSearch) {
        customerSearch.addEventListener('change', () => {
            if (customer && customer.value && responsibleSearch) {
                responsibleSearch.focus();
            }
        });
    }

    const discardButton = document.querySelector('.js-cpay-discard');
    if (discardButton) {
        discardButton.addEventListener('click', () => {
            if (!window.confirm('Discard this customer payment? Unsaved details will be lost.')) {
                return;
            }
            if (window.pharmacyAllowUnload) {
                window.pharmacyAllowUnload();
            }
            window.location.href = discardButton.getAttribute('data-discard-url') || @json($backUrl);
        });
    }

    const payBillButton = document.querySelector('.js-cpay-submit[data-after-action="pay_bill"]');
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'F12' || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) {
            return;
        }
        event.preventDefault();
        // An open staff-password wizard means Pay Bill already fired: the next F12
        // presses that wizard's confirm button so the password is submitted.
        const openWizard = document.querySelector('.pay-modal[id^="cpay-"]:not([hidden])');
        if (openWizard) {
            const confirmButton = openWizard.querySelector('button[type="submit"]');
            if (confirmButton) {
                confirmButton.click();
            }
            return;
        }
        if (payBillButton) {
            payBillButton.click();
        }
    });

    @if (! $isEdit)
        if (customerSearch) {
            customerSearch.focus();
        }
    @endif

    @if ($errors->has('password'))
        openPasswordWizard();
    @endif
})();
</script>
@endpush

@include('pharmacy.customer-invoices.partials.staff-password-wizard', [
    'wizardId' => 'cpay-form-password-wizard',
    'title' => 'Staff Password',
    'formId' => 'cpay-form-password-form',
    'action' => '#',
    'submitLabel' => 'Continue',
])
@if ($isEdit && $payment->isCheque())
    @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
        'wizardId' => 'cpay-bounce-password-wizard',
        'title' => 'Staff Password — Bounce Cheque',
        'formId' => 'cpay-bounce-password-form',
        'action' => route('partner-payments.bounce', $payment),
        'submitLabel' => 'Bounce Cheque',
    ])
    @push('scripts')
    <script>
    (function () {
        var wizard = document.getElementById('cpay-bounce-password-wizard');
        if (!wizard) return;
        document.querySelectorAll('.js-open-cpay-bounce-wizard').forEach(function (el) {
            el.addEventListener('click', function () {
                wizard.hidden = false;
                wizard.setAttribute('aria-hidden', 'false');
                var input = wizard.querySelector('input[data-password-field]') || wizard.querySelector('input[type="password"]');
                if (input) { input.value = ''; input.focus(); }
            });
        });
        wizard.querySelectorAll('.js-close-cpay-bounce-password-wizard').forEach(function (el) {
            el.addEventListener('click', function () {
                wizard.hidden = true;
                wizard.setAttribute('aria-hidden', 'true');
            });
        });
    })();
    </script>
    @endpush
@endif
