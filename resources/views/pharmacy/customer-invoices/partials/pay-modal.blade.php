@php
    $payAmount = (float) ($invoice->balance ?? 0);
    if ($payAmount <= 0) {
        $payAmount = (float) ($invoice->total ?? 0);
    }
    $payDate = now()->format('Y-m-d');
    $payRef = $invoice->displayNumber();
    $customerName = $invoice->customer?->name ?: '—';
    $hasSavedCustomer = filled($invoice->pharmacy_customer_id);
    $defaultMode = in_array((string) $invoice->payment_mode, ['cash', 'credit', 'upi', 'card', 'cheque'], true)
        ? (string) $invoice->payment_mode
        : 'cash';
@endphp
<div class="pay-modal" id="pay-modal" hidden aria-hidden="true">
    <div class="pay-modal-backdrop js-close-pay-modal"></div>
    <div class="pay-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="pay-modal-title">
        <div class="pay-modal-header">
            <h2 id="pay-modal-title">Pay Invoice</h2>
            <button type="button" class="pay-modal-close js-close-pay-modal" aria-label="Close">&times;</button>
        </div>

        <form method="post" action="{{ route('customer-invoices.pay', $invoice) }}" id="pay-modal-form" class="pay-modal-body">
            @csrf
            <input type="hidden" name="staff_password" id="pay-staff-password-hidden" value="">
            <input type="hidden" name="remarks" id="pay-remarks-hidden" value="">
            <input type="hidden" name="timer_started_at" id="pay-timer-started-at" value="">
            <input type="hidden" name="timer_ended_at" id="pay-timer-ended-at" value="">
            <input type="hidden" name="timer_break_seconds" id="pay-timer-break-seconds" value="0">
            <input type="hidden" name="timer_breaks_json" id="pay-timer-breaks-json" value="[]">

            <div class="pay-modal-field">
                <label>Customer</label>
                <div class="pay-modal-static">{{ $customerName }}</div>
            </div>

            <div class="pay-modal-field">
                <label for="pay-amount">Payment Amount</label>
                <div class="pay-modal-amount-wrap">
                    <span class="pay-modal-currency">₹</span>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        name="payment_amount"
                        id="pay-amount"
                        class="pay-modal-input"
                        value="{{ number_format($payAmount, 2, '.', '') }}"
                        required
                    >
                </div>
            </div>

            <div class="pay-modal-field">
                <label for="pay-mode">Payment Mode</label>
                <select name="payment_mode" id="pay-mode" class="pay-modal-input" required>
                    <option value="cash" @selected($defaultMode === 'cash')>Cash</option>
                    <option value="upi" @selected($defaultMode === 'upi')>UPI</option>
                    <option value="card" @selected($defaultMode === 'card')>Card</option>
                    <option value="cheque" @selected($defaultMode === 'cheque')>Cheque</option>
                    <option value="credit" @selected($defaultMode === 'credit')>Credit</option>
                </select>
            </div>

            <div class="pay-modal-field" id="pay-cash-row">
                <label for="pay-cash-given">Cash Given</label>
                <div class="pay-modal-amount-wrap">
                    <span class="pay-modal-currency">₹</span>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="cash_given"
                        id="pay-cash-given"
                        class="pay-modal-input"
                        value="0.00"
                    >
                </div>
            </div>

            <div class="pay-modal-field">
                <label for="pay-balance">Balance</label>
                <div class="pay-modal-amount-wrap">
                    <span class="pay-modal-currency">₹</span>
                    <input
                        type="number"
                        step="0.01"
                        id="pay-balance"
                        class="pay-modal-input"
                        value="0.00"
                        readonly
                        tabindex="-1"
                    >
                </div>
            </div>

            <div class="pay-modal-field">
                <label for="pay-date">Date</label>
                <input type="date" name="payment_date" id="pay-date" class="pay-modal-input" value="{{ $payDate }}" required>
            </div>

            <div class="pay-modal-field">
                <label for="pay-ref">Payment Ref</label>
                <input type="text" name="payment_ref" id="pay-ref" class="pay-modal-input" value="{{ $payRef }}">
            </div>

            <div class="pay-modal-footer">
                <button type="button" class="btn-ghost js-close-pay-modal">Close</button>
                <button type="button" class="btn-primary" id="pay-open-password-wizard">Register Payment</button>
            </div>
        </form>
    </div>
</div>

<div class="pay-modal" id="pay-password-wizard" hidden aria-hidden="true">
    <div class="pay-modal-backdrop js-close-password-wizard"></div>
    <div class="pay-modal-dialog pay-modal-dialog-sm" role="dialog" aria-modal="true" aria-labelledby="pay-password-title">
        <div class="pay-modal-header">
            <h2 id="pay-password-title">Invoice Password Wizard</h2>
            <button type="button" class="pay-modal-close js-close-password-wizard" aria-label="Close">&times;</button>
        </div>
        <div class="pay-modal-body">
            <div class="pay-modal-field">
                <label for="pay-staff-password">Staff Password</label>
                <input
                    type="password"
                    id="pay-staff-password"
                    class="pay-modal-input"
                    placeholder="Enter password"
                    autocomplete="current-password"
                >
            </div>
            <div class="pay-modal-field">
                <label for="pay-remarks">Remarks</label>
                <textarea
                    id="pay-remarks"
                    class="pay-modal-input pay-modal-textarea"
                    rows="3"
                    placeholder="ENTER REMARKS..."
                ></textarea>
            </div>
            <div class="pay-modal-footer pay-modal-footer-start">
                <button type="button" class="btn-primary" id="pay-password-submit">Submit</button>
                <button type="button" class="btn-ghost js-close-password-wizard">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('pay-modal');
    var passwordWizard = document.getElementById('pay-password-wizard');
    var form = document.getElementById('pay-modal-form');
    if (!modal || !passwordWizard || !form) {
        return;
    }

    var amountEl = document.getElementById('pay-amount');
    var cashEl = document.getElementById('pay-cash-given');
    var balanceEl = document.getElementById('pay-balance');
    var modeEl = document.getElementById('pay-mode');
    var cashRow = document.getElementById('pay-cash-row');
    var staffPasswordEl = document.getElementById('pay-staff-password');
    var remarksEl = document.getElementById('pay-remarks');
    var staffPasswordHidden = document.getElementById('pay-staff-password-hidden');
    var remarksHidden = document.getElementById('pay-remarks-hidden');

    function money(n) {
        var v = parseFloat(n);
        if (isNaN(v)) {
            v = 0;
        }
        return Math.round(v * 100) / 100;
    }

    function recalcPayBalance() {
        var amount = money(amountEl && amountEl.value);
        var cash = money(cashEl && cashEl.value);
        if (balanceEl) {
            balanceEl.value = (cash - amount).toFixed(2);
        }
    }

    function syncCashVisibility() {
        var mode = modeEl ? modeEl.value : 'cash';
        if (cashRow) {
            cashRow.style.display = mode === 'cash' ? '' : 'none';
        }
        if (mode !== 'cash' && cashEl) {
            cashEl.value = '0.00';
        }
        recalcPayBalance();
    }

    function customerIsSelected() {
        var customerField = document.getElementById('invoice-customer');
        if (customerField) {
            return String(customerField.value || '').trim() !== '';
        }
        return @json($hasSavedCustomer);
    }

    function openPayModal() {
        if (!customerIsSelected()) {
            window.alert('Select a customer before paying this bill.');
            var customerField = document.getElementById('invoice-customer');
            if (customerField) {
                customerField.focus();
                if (typeof customerField.reportValidity === 'function') {
                    customerField.setCustomValidity('Customer is required.');
                    customerField.reportValidity();
                    customerField.setCustomValidity('');
                }
            }
            return;
        }
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');
        syncCashVisibility();
        if (amountEl) {
            amountEl.focus();
            amountEl.select();
        }
    }

    function closePayModal() {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        if (passwordWizard.hidden) {
            document.body.classList.remove('pay-modal-open');
        }
    }

    function openPasswordWizard() {
        if (!form.reportValidity()) {
            return;
        }
        passwordWizard.hidden = false;
        passwordWizard.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');
        if (staffPasswordEl) {
            staffPasswordEl.value = '';
            staffPasswordEl.focus();
        }
        if (remarksEl) {
            remarksEl.value = '';
        }
    }

    function closePasswordWizard() {
        passwordWizard.hidden = true;
        passwordWizard.setAttribute('aria-hidden', 'true');
        if (modal.hidden) {
            document.body.classList.remove('pay-modal-open');
        } else if (amountEl) {
            amountEl.focus();
        }
    }

    function submitWithPassword() {
        var password = staffPasswordEl ? String(staffPasswordEl.value || '').trim() : '';
        if (!password) {
            if (staffPasswordEl) {
                staffPasswordEl.focus();
                if (typeof staffPasswordEl.setCustomValidity === 'function') {
                    staffPasswordEl.setCustomValidity('Staff password is required.');
                    staffPasswordEl.reportValidity();
                    staffPasswordEl.setCustomValidity('');
                }
            }
            return;
        }
        if (staffPasswordHidden) {
            staffPasswordHidden.value = password;
        }
        if (remarksHidden) {
            remarksHidden.value = remarksEl ? remarksEl.value : '';
        }
        form.submit();
    }

    document.querySelectorAll('.js-open-pay-modal').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openPayModal();
        });
    });

    // After Pay submits the invoice form, reopen the payment modal on reload.
    if (@json(session('open_pay', false)) || new URLSearchParams(window.location.search).get('open_pay') === '1') {
        window.setTimeout(function () {
            openPayModal();
        }, 50);
    }

    document.querySelectorAll('.js-close-pay-modal').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            closePasswordWizard();
            closePayModal();
            document.body.classList.remove('pay-modal-open');
        });
    });

    document.querySelectorAll('.js-close-password-wizard').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            closePasswordWizard();
        });
    });

    var openWizardBtn = document.getElementById('pay-open-password-wizard');
    if (openWizardBtn) {
        openWizardBtn.addEventListener('click', function (e) {
            e.preventDefault();
            openPasswordWizard();
        });
    }

    var submitPwdBtn = document.getElementById('pay-password-submit');
    if (submitPwdBtn) {
        submitPwdBtn.addEventListener('click', function (e) {
            e.preventDefault();
            submitWithPassword();
        });
    }

    if (staffPasswordEl) {
        staffPasswordEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitWithPassword();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') {
            return;
        }
        if (!passwordWizard.hidden) {
            closePasswordWizard();
            return;
        }
        if (!modal.hidden) {
            closePayModal();
            document.body.classList.remove('pay-modal-open');
        }
    });

    if (amountEl) {
        amountEl.addEventListener('input', recalcPayBalance);
    }
    if (cashEl) {
        cashEl.addEventListener('input', recalcPayBalance);
    }
    if (modeEl) {
        modeEl.addEventListener('change', syncCashVisibility);
    }

    syncCashVisibility();
})();
</script>
