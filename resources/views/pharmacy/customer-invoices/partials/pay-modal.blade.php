@php
    // Credit notes store signed (negative) totals/balances; Pay always uses absolute amount.
    $payAmount = (float) ($invoice->balance ?? 0);
    if (abs($payAmount) < 0.01) {
        $payAmount = (float) ($invoice->total ?? 0);
    }
    $payAmount = abs($payAmount);
    $payDate = now()->format('Y-m-d');
    $payRef = $invoice->displayNumber();
    $defaultMode = in_array((string) $invoice->payment_mode, ['cash', 'credit', 'upi', 'card', 'cheque'], true)
        ? (string) $invoice->payment_mode
        : 'cash';
@endphp
{{-- Pay (F12) opens password immediately; submit saves invoice then pays and opens print. --}}
<form method="post" action="{{ route('customer-invoices.pay', $invoice) }}" id="pay-modal-form" hidden aria-hidden="true">
    @csrf
    <input type="hidden" name="staff_password" id="pay-staff-password-hidden" value="">
    <input type="hidden" name="remarks" id="pay-remarks-hidden" value="">
    <input type="hidden" name="timer_started_at" id="pay-timer-started-at" value="">
    <input type="hidden" name="timer_ended_at" id="pay-timer-ended-at" value="">
    <input type="hidden" name="timer_break_seconds" id="pay-timer-break-seconds" value="0">
    <input type="hidden" name="timer_breaks_json" id="pay-timer-breaks-json" value="[]">
    <input type="hidden" name="payment_amount" id="pay-amount" value="{{ number_format($payAmount, 2, '.', '') }}">
    <input type="hidden" name="payment_mode" id="pay-mode" value="{{ $defaultMode }}">
    <input type="hidden" name="cash_given" id="pay-cash-given" value="{{ number_format($payAmount, 2, '.', '') }}">
    <input type="hidden" name="payment_date" id="pay-date" value="{{ $payDate }}">
    <input type="hidden" name="payment_ref" id="pay-ref" value="{{ $payRef }}">
</form>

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
                <div class="password-field">
                    <input
                        type="password"
                        id="pay-staff-password"
                        class="pay-modal-input"
                        placeholder="Enter password"
                        autocomplete="current-password"
                        data-password-field="1"
                    >
                    <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                </div>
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
    var passwordWizard = document.getElementById('pay-password-wizard');
    var form = document.getElementById('pay-modal-form');
    if (!passwordWizard || !form) {
        return;
    }

    var amountEl = document.getElementById('pay-amount');
    var cashEl = document.getElementById('pay-cash-given');
    var modeEl = document.getElementById('pay-mode');
    var dateEl = document.getElementById('pay-date');
    var refEl = document.getElementById('pay-ref');
    var staffPasswordEl = document.getElementById('pay-staff-password');
    var remarksEl = document.getElementById('pay-remarks');
    var staffPasswordHidden = document.getElementById('pay-staff-password-hidden');
    var remarksHidden = document.getElementById('pay-remarks-hidden');
    var payInvoiceId = @json($invoice->id ?? null);
    var printAfterPayStorageKey = 'cci_print_after_pay_id';
    var productFocusBeforeOpen = null;

    function focusProductField() {
        if (typeof window.pharmacyFocusProductField === 'function' && window.pharmacyFocusProductField()) {
            return true;
        }
        var product = document.querySelector('#invoice-form .invoice-line-row .js-line-medicine-search, #invoice-form .invoice-line-row .js-master-combobox-search');
        if (!product) {
            return false;
        }
        try {
            product.focus({ preventScroll: true });
        } catch (err) {
            product.focus();
        }
        return true;
    }

    function rememberProductFocus() {
        var active = document.activeElement;
        if (!active || !active.closest || !active.classList) {
            return;
        }
        var row = active.closest('.invoice-line-row');
        if (!row || !row.querySelector('.js-line-medicine')) {
            return;
        }
        if (active.classList.contains('js-line-medicine-search')
            || active.classList.contains('js-master-combobox-search')) {
            productFocusBeforeOpen = active;
        }
    }

    function restoreProductFocus() {
        var target = productFocusBeforeOpen;
        productFocusBeforeOpen = null;
        if (target && target.isConnected && !target.disabled && target.offsetParent !== null) {
            try {
                target.focus({ preventScroll: true });
            } catch (err) {
                target.focus();
            }
            return;
        }
        focusProductField();
    }

    function money(n) {
        var v = parseFloat(n);
        if (isNaN(v)) {
            v = 0;
        }
        return Math.round(v * 100) / 100;
    }

    function syncPayAmountFromInvoice() {
        var balanceEl = document.getElementById('summary-balance');
        var totalEl = document.getElementById('summary-total');
        var invoiceForm = document.getElementById('invoice-form');
        var invoiceMode = invoiceForm ? invoiceForm.querySelector('[name="payment_mode"]') : null;
        if (modeEl && invoiceMode && invoiceMode.value) {
            modeEl.value = invoiceMode.value;
        }
        var amount = 0;
        if (balanceEl) {
            amount = money(balanceEl.value);
        }
        // Credit notes show negative balance/total — treat near-zero as empty, then take abs.
        if (Math.abs(amount) < 0.01 && totalEl) {
            amount = money(totalEl.value);
        }
        if (Math.abs(amount) < 0.01 && amountEl) {
            amount = money(amountEl.value);
        }
        amount = Math.abs(amount);
        if (amountEl) {
            amountEl.value = amount.toFixed(2);
        }
        if (cashEl && (!modeEl || modeEl.value === 'cash')) {
            cashEl.value = amount.toFixed(2);
        }
        return amount;
    }

    function openPasswordWizard() {
        // Credit bills cannot open F12 / Pay without a responsible person.
        if (typeof window.pharmacyValidateResponsibleForCredit === 'function'
            && ! window.pharmacyValidateResponsibleForCredit()) {
            return false;
        }
        var amount = syncPayAmountFromInvoice();
        if (amount < 0.01) {
            window.alert('Add products and save before paying this bill.');
            return false;
        }
        try {
            sessionStorage.removeItem(printAfterPayStorageKey);
        } catch (err) {}
        rememberProductFocus();
        passwordWizard.hidden = false;
        passwordWizard.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');
        if (staffPasswordEl) {
            staffPasswordEl.value = '';
            window.setTimeout(function () {
                staffPasswordEl.focus();
            }, 30);
        }
        if (remarksEl) {
            remarksEl.value = '';
        }
        return true;
    }

    function closePasswordWizard(options) {
        passwordWizard.hidden = true;
        passwordWizard.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pay-modal-open');
        if (!options || options.restoreFocus !== false) {
            restoreProductFocus();
        }
    }

    function ensureHiddenOnForm(targetForm, name, value) {
        var el = targetForm.querySelector('input[name="' + name + '"]');
        if (!el) {
            el = document.createElement('input');
            el.type = 'hidden';
            el.name = name;
            targetForm.appendChild(el);
        }
        el.value = value == null ? '' : String(value);
        return el;
    }

    function submitWithPassword() {
        if (typeof window.pharmacyValidateResponsibleForCredit === 'function'
            && ! window.pharmacyValidateResponsibleForCredit()) {
            closePasswordWizard({ restoreFocus: false });
            var responsibleSearch = document.getElementById('invoice-responsible-search');
            if (responsibleSearch) {
                window.setTimeout(function () {
                    responsibleSearch.focus({ preventScroll: true });
                }, 0);
            }
            return;
        }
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

        var amount = syncPayAmountFromInvoice();
        if (amount < 0.01) {
            window.alert('Add products before paying this bill.');
            return;
        }

        if (staffPasswordHidden) {
            staffPasswordHidden.value = password;
        }
        if (remarksHidden) {
            remarksHidden.value = remarksEl ? remarksEl.value : '';
        }

        // Do not stash print-after-pay in sessionStorage before the server accepts the
        // password — a failed Enter would reload the wizard and auto-open print.
        try {
            sessionStorage.removeItem(printAfterPayStorageKey);
        } catch (err) {}
        if (typeof window.pharmacyAllowUnload === 'function') {
            window.pharmacyAllowUnload();
        }

        // Prefer save-then-pay on the invoice form so unsaved lines are kept, then print opens.
        var invoiceForm = document.getElementById('invoice-form');
        if (invoiceForm && payInvoiceId) {
            ensureHiddenOnForm(invoiceForm, 'pay_after_save', '1');
            ensureHiddenOnForm(invoiceForm, 'staff_password', password);
            ensureHiddenOnForm(invoiceForm, 'remarks', remarksEl ? remarksEl.value : '');
            ensureHiddenOnForm(invoiceForm, 'payment_amount', amountEl ? amountEl.value : amount.toFixed(2));
            ensureHiddenOnForm(invoiceForm, 'payment_mode', modeEl ? modeEl.value : 'cash');
            ensureHiddenOnForm(invoiceForm, 'cash_given', cashEl ? cashEl.value : amount.toFixed(2));
            ensureHiddenOnForm(invoiceForm, 'payment_date', dateEl ? dateEl.value : '');
            ensureHiddenOnForm(invoiceForm, 'payment_ref', refEl ? refEl.value : '');
            ['timer_started_at', 'timer_ended_at', 'timer_break_seconds', 'timer_breaks_json'].forEach(function (name) {
                var fromPay = form.querySelector('[name="' + name + '"]');
                var fromInvoice = invoiceForm.querySelector('[name="' + name + '"]');
                var value = fromPay ? fromPay.value : (fromInvoice ? fromInvoice.value : '');
                ensureHiddenOnForm(invoiceForm, name, value || (name === 'timer_break_seconds' ? '0' : (name === 'timer_breaks_json' ? '[]' : '')));
            });

            // Do not re-open password wizard after this save.
            invoiceForm.querySelectorAll('[name="open_pay"]').forEach(function (el) {
                if (el.tagName === 'INPUT' && el.type === 'hidden') {
                    el.remove();
                } else {
                    el.disabled = true;
                }
            });

            var hadNoValidate = invoiceForm.noValidate;
            invoiceForm.noValidate = true;
            try {
                if (typeof invoiceForm.requestSubmit === 'function') {
                    invoiceForm.requestSubmit();
                } else {
                    invoiceForm.submit();
                }
            } finally {
                invoiceForm.noValidate = hadNoValidate;
            }
            return;
        }

        form.submit();
    }

    function openPrintWizard() {
        var printBtn = document.getElementById('btn-print-invoice');
        var path = '';
        if (printBtn && printBtn.href) {
            try {
                path = new URL(printBtn.href, window.location.origin).pathname;
            } catch (err) {
                path = printBtn.getAttribute('href') || '';
            }
        }
        if (!path && payInvoiceId) {
            path = '/customer-invoices/' + encodeURIComponent(String(payInvoiceId)) + '/print';
        }
        if (!path) {
            return false;
        }
        if (typeof window.openPharmacyPrintOverlay === 'function') {
            // Same as F10 / Print Invoice: open preview of this invoice (no auto system print).
            return !!window.openPharmacyPrintOverlay(path, {
                autoPrint: false,
                skipExpenseAppend: false
            });
        }
        if (printBtn && printBtn.href) {
            window.location.assign(printBtn.href);
            return true;
        }
        return false;
    }

    function handlePayF12() {
        if (!passwordWizard.hidden) {
            return true;
        }
        // Always consume F12 after the attempt. Returning false when the bill is empty
        // used to fall through to Pay click and show the same alert a second time.
        openPasswordWizard();
        return true;
    }

    function bindPayButtonsToPasswordWizard() {
        ['btn-pay-invoice', 'btn-pay-invoice-cn'].forEach(function (id) {
            var btn = document.getElementById(id);
            if (!btn || btn.getAttribute('data-pay-wizard-bound') === '1') {
                return;
            }
            btn.setAttribute('data-pay-wizard-bound', '1');
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                openPasswordWizard();
            });
        });
    }

    window.pharmacyPayFlow = {
        openPayModal: openPasswordWizard,
        openPasswordWizard: openPasswordWizard,
        openPrintWizard: openPrintWizard,
        handleF12: handlePayF12
    };

    bindPayButtonsToPasswordWizard();

    // After legacy open_pay save redirect, open password wizard.
    if (@json(session('open_pay', false)) || new URLSearchParams(window.location.search).get('open_pay') === '1') {
        window.setTimeout(function () {
            openPasswordWizard();
        }, 50);
    }

    if (@json(session('open_print', false))) {
        window.setTimeout(function () {
            var overlay = document.getElementById('pay-print-overlay');
            if (overlay && overlay.getAttribute('aria-hidden') === 'false') {
                return;
            }
            openPrintWizard();
        }, 120);
    }

    if (@json($errors->has('staff_password'))) {
        window.setTimeout(function () {
            openPasswordWizard();
            if (staffPasswordEl) {
                staffPasswordEl.focus();
            }
        }, 50);
    }

    document.querySelectorAll('.js-close-password-wizard').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            closePasswordWizard();
        });
    });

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
                e.stopPropagation();
                if (typeof e.stopImmediatePropagation === 'function') {
                    e.stopImmediatePropagation();
                }
                submitWithPassword();
            }
        });
    }

    // While payment is open, the grid must not take focus from the password field.
    document.addEventListener('focusin', function (e) {
        if (passwordWizard.hidden) {
            return;
        }
        if (passwordWizard.contains(e.target)) {
            return;
        }
        if (staffPasswordEl) {
            try {
                staffPasswordEl.focus({ preventScroll: true });
            } catch (err) {
                staffPasswordEl.focus();
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (passwordWizard.hidden) {
            return;
        }
        if (e.key === 'Escape') {
            closePasswordWizard();
            return;
        }
        // While the password wizard is open, F10 must not open print.
        if (e.key === 'F10') {
            e.preventDefault();
            e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') {
                e.stopImmediatePropagation();
            }
        }
    }, true);
})();
</script>
