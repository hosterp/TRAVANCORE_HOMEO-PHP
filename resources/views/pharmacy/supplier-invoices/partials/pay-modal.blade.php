@php
    $payAmount = (float) ($invoice->balance ?? $invoice->total ?? 0);
    if ($payAmount <= 0) {
        $payAmount = (float) ($invoice->total ?? 0);
    }
    $payDate = now()->format('Y-m-d');
    $payRef = $invoice->displayNumber();
    $hasSavedSupplier = filled($invoice->pharmacy_supplier_id);
    $openPayPending = (bool) session('open_pay', false) || $errors->has('staff_password');
@endphp
{{-- Early flag so the invoice form can skip supplier autofocus before scripts run. --}}
<script>
window.pharmacySupplierPayPasswordPending = @json($openPayPending)
    || new URLSearchParams(window.location.search).get('open_pay') === '1';
</script>
{{-- Pay fields stay hidden; Pay goes straight to the password wizard (no Register Payment). --}}
<form method="post" action="{{ route('supplier-invoices.pay', $invoice) }}" id="pay-modal-form" hidden aria-hidden="true">
    @csrf
    <input type="hidden" name="staff_password" id="pay-staff-password-hidden" value="">
    <input type="hidden" name="remarks" id="pay-remarks-hidden" value="">
    <input type="hidden" name="payment_amount" id="pay-amount" value="{{ number_format($payAmount, 2, '.', '') }}">
    <input type="hidden" name="payment_mode" id="pay-mode" value="cash">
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
            @if ($errors->has('staff_password'))
                <div class="pay-modal-error" id="pay-staff-password-error" role="alert">
                    {{ $errors->first('staff_password') }}
                </div>
            @else
                <div class="pay-modal-error" id="pay-staff-password-error" role="alert" hidden></div>
            @endif
            <div class="pay-modal-field">
                <label for="pay-staff-password">Staff Password</label>
                <div class="password-field">
                    <input
                        type="password"
                        id="pay-staff-password"
                        class="pay-modal-input"
                        placeholder="Enter password"
                        autocomplete="current-password"
                        data-no-uppercase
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

@push('scripts')
<script>
(function () {
    var passwordWizard = document.getElementById('pay-password-wizard');
    var form = document.getElementById('pay-modal-form');
    if (!passwordWizard || !form) {
        return;
    }

    var amountEl = document.getElementById('pay-amount');
    var cashEl = document.getElementById('pay-cash-given');
    var staffPasswordEl = document.getElementById('pay-staff-password');
    var remarksEl = document.getElementById('pay-remarks');
    var staffPasswordHidden = document.getElementById('pay-staff-password-hidden');
    var remarksHidden = document.getElementById('pay-remarks-hidden');
    var passwordErrorEl = document.getElementById('pay-staff-password-error');
    var hasSavedSupplier = @json($hasSavedSupplier);
    var payInvoiceId = @json($invoice->id ?? null);
    var printAfterPayStorageKey = 'si_print_after_pay_id';
    var openPayPending = !!window.pharmacySupplierPayPasswordPending;
    var openedOnce = false;
    var passwordHasFocus = false;
    var focusRetryTimers = [];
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

    function supplierIsSelected() {
        var supplierField = document.getElementById('invoice-supplier');
        if (supplierField) {
            return String(supplierField.value || '').trim() !== '';
        }
        return hasSavedSupplier;
    }

    function syncPayAmountFromInvoice() {
        var balanceEl = document.getElementById('summary-balance');
        var totalEl = document.getElementById('summary-total');
        var amount = 0;
        if (balanceEl) {
            amount = money(balanceEl.value);
        }
        if (amount <= 0 && totalEl) {
            amount = money(totalEl.value);
        }
        if (amount <= 0 && amountEl) {
            amount = money(amountEl.value);
        }
        if (amountEl) {
            amountEl.value = amount.toFixed(2);
        }
        if (cashEl) {
            cashEl.value = amount.toFixed(2);
        }
        return amount;
    }

    function clearCompetingAutofocus() {
        document.querySelectorAll('#invoice-supplier-search[autofocus], #invoice-supplier[autofocus]').forEach(function (el) {
            el.removeAttribute('autofocus');
        });
        var supplierSearch = document.getElementById('invoice-supplier-search');
        if (supplierSearch && document.activeElement === supplierSearch) {
            supplierSearch.blur();
        }
    }

    function clearFocusRetries() {
        focusRetryTimers.forEach(function (id) {
            window.clearTimeout(id);
        });
        focusRetryTimers = [];
    }

    function focusStaffPassword(options) {
        options = options || {};
        if (!staffPasswordEl || passwordWizard.hidden) {
            return false;
        }
        // Do not disturb typing — retries / focus traps must not re-select the field.
        if (document.activeElement === staffPasswordEl || passwordHasFocus) {
            return true;
        }
        clearCompetingAutofocus();
        try {
            staffPasswordEl.focus({ preventScroll: true });
        } catch (err) {
            staffPasswordEl.focus();
        }
        if (document.activeElement === staffPasswordEl) {
            passwordHasFocus = true;
            clearFocusRetries();
            // Select only on the first empty open so caret is ready; never while typing.
            if (options.select && !staffPasswordEl.value) {
                try {
                    staffPasswordEl.select();
                } catch (selectErr) {
                    // Password inputs may not support select() in every browser.
                }
            }
            return true;
        }
        return false;
    }

    function focusStaffPasswordSoon() {
        clearFocusRetries();
        passwordHasFocus = false;
        if (focusStaffPassword({ select: true })) {
            return;
        }
        if (typeof window.requestAnimationFrame === 'function') {
            window.requestAnimationFrame(function () {
                focusStaffPassword({ select: true });
            });
        }
        // Retry only until the password field actually has focus, then stop.
        [50, 100, 200, 400, 700].forEach(function (ms) {
            focusRetryTimers.push(window.setTimeout(function () {
                if (passwordWizard.hidden || passwordHasFocus) {
                    return;
                }
                focusStaffPassword({ select: true });
            }, ms));
        });
    }

    function openPasswordWizard(options) {
        options = options || {};
        if (!supplierIsSelected()) {
            window.alert('Select a supplier before paying this bill.');
            var supplierField = document.getElementById('invoice-supplier');
            var supplierSearch = document.getElementById('invoice-supplier-search');
            if (supplierSearch) {
                supplierSearch.focus();
            } else if (supplierField) {
                supplierField.focus();
            }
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
        clearCompetingAutofocus();
        rememberProductFocus();
        passwordWizard.hidden = false;
        passwordWizard.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');
        if (staffPasswordEl && !options.keepPassword) {
            staffPasswordEl.value = '';
        }
        if (remarksEl && !options.keepRemarks) {
            remarksEl.value = '';
        }
        passwordHasFocus = false;
        focusStaffPasswordSoon();
        openedOnce = true;
        return true;
    }

    function closePasswordWizard() {
        clearFocusRetries();
        passwordHasFocus = false;
        passwordWizard.hidden = true;
        passwordWizard.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pay-modal-open');
        window.pharmacySupplierPayPasswordPending = false;
        restoreProductFocus();
    }

    function submitWithPassword() {
        var password = staffPasswordEl ? String(staffPasswordEl.value || '').trim() : '';
        if (!password) {
            if (passwordErrorEl) {
                passwordErrorEl.hidden = false;
                passwordErrorEl.textContent = 'Staff password is required.';
            }
            passwordHasFocus = false;
            focusStaffPassword({ select: true });
            if (staffPasswordEl && typeof staffPasswordEl.setCustomValidity === 'function') {
                staffPasswordEl.setCustomValidity('Staff password is required.');
                staffPasswordEl.reportValidity();
                staffPasswordEl.setCustomValidity('');
            }
            return;
        }
        if (passwordErrorEl) {
            passwordErrorEl.hidden = true;
            passwordErrorEl.textContent = '';
        }
        syncPayAmountFromInvoice();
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
        var amount = syncPayAmountFromInvoice();
        if (invoiceForm && payInvoiceId) {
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

            ensureHiddenOnForm(invoiceForm, 'pay_after_save', '1');
            ensureHiddenOnForm(invoiceForm, 'staff_password', password);
            ensureHiddenOnForm(invoiceForm, 'remarks', remarksEl ? remarksEl.value : '');
            ensureHiddenOnForm(invoiceForm, 'payment_amount', amountEl ? amountEl.value : amount.toFixed(2));
            ensureHiddenOnForm(invoiceForm, 'payment_mode', 'cash');
            ensureHiddenOnForm(invoiceForm, 'cash_given', cashEl ? cashEl.value : amount.toFixed(2));
            ensureHiddenOnForm(invoiceForm, 'payment_date', document.getElementById('pay-date') ? document.getElementById('pay-date').value : '');
            ensureHiddenOnForm(invoiceForm, 'payment_ref', document.getElementById('pay-ref') ? document.getElementById('pay-ref').value : '');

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
            path = '/supplier-invoices/' + encodeURIComponent(String(payInvoiceId)) + '/print';
        }
        if (!path) {
            return false;
        }
        if (typeof window.openPharmacyPrintOverlay === 'function') {
            return !!window.openPharmacyPrintOverlay(path, { autoPrint: true });
        }
        if (printBtn && printBtn.href) {
            window.location.assign(printBtn.href);
            return true;
        }
        return false;
    }

    window.pharmacyPayFlow = {
        openPayModal: openPasswordWizard,
        openPasswordWizard: openPasswordWizard,
        openPrintWizard: openPrintWizard,
        focusStaffPassword: focusStaffPassword
    };

    document.querySelectorAll('.js-open-pay-modal').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openPasswordWizard();
        });
    });

    // Pay button opens the password wizard immediately (no separate Save step).
    var payBtn = document.getElementById('btn-pay-invoice');
    if (payBtn && payBtn.getAttribute('data-pay-wizard-bound') !== '1') {
        payBtn.setAttribute('data-pay-wizard-bound', '1');
        payBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openPasswordWizard();
        });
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
        staffPasswordEl.addEventListener('focus', function () {
            passwordHasFocus = true;
            clearFocusRetries();
        });
        staffPasswordEl.addEventListener('input', function () {
            passwordHasFocus = true;
            clearFocusRetries();
        });
        staffPasswordEl.addEventListener('keydown', function (e) {
            passwordHasFocus = true;
            clearFocusRetries();
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                submitWithPassword();
            }
        });
    }

    // After invalid password (or while the wizard is open), keep focus on the password
    // field only — do not let supplier/search autofocus win.
    document.addEventListener('focusin', function (e) {
        if (passwordWizard.hidden) {
            return;
        }
        if (passwordWizard.contains(e.target)) {
            // Allow remarks / buttons inside the wizard; only reclaim from outside.
            return;
        }
        passwordHasFocus = false;
        focusStaffPassword({ select: false });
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

    // Fallback open when no invoice-form script will call us (e.g. show page).
    if (openPayPending) {
        window.setTimeout(function () {
            if (!openedOnce) {
                openPasswordWizard({ keepPassword: false });
            } else if (!passwordHasFocus) {
                focusStaffPasswordSoon();
            }
        }, 80);
    }
})();
</script>
@endpush
