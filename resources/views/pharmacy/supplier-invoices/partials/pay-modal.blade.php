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
                <input
                    type="password"
                    id="pay-staff-password"
                    class="pay-modal-input"
                    placeholder="Enter password"
                    autocomplete="current-password"
                    data-no-uppercase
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
    var openPayPending = !!window.pharmacySupplierPayPasswordPending;
    var openedOnce = false;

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
        var active = document.activeElement;
        if (active && active !== staffPasswordEl && active.closest && !passwordWizard.contains(active)) {
            try {
                active.blur();
            } catch (err) {
                // Ignore elements that cannot blur.
            }
        }
    }

    function focusStaffPassword() {
        if (!staffPasswordEl || passwordWizard.hidden) {
            return;
        }
        clearCompetingAutofocus();
        try {
            staffPasswordEl.focus({ preventScroll: true });
        } catch (err) {
            staffPasswordEl.focus();
        }
        if (typeof staffPasswordEl.select === 'function') {
            try {
                staffPasswordEl.select();
            } catch (selectErr) {
                // Password inputs may not support select() in every browser.
            }
        }
    }

    function focusStaffPasswordSoon() {
        focusStaffPassword();
        if (typeof window.requestAnimationFrame === 'function') {
            window.requestAnimationFrame(focusStaffPassword);
        }
        // Retry after invoice form init / combobox bind / browser autofocus.
        [50, 100, 200, 400].forEach(function (ms) {
            window.setTimeout(focusStaffPassword, ms);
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
        clearCompetingAutofocus();
        passwordWizard.hidden = false;
        passwordWizard.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');
        if (staffPasswordEl && !options.keepPassword) {
            staffPasswordEl.value = '';
        }
        if (remarksEl && !options.keepRemarks) {
            remarksEl.value = '';
        }
        focusStaffPasswordSoon();
        openedOnce = true;
        return true;
    }

    function closePasswordWizard() {
        passwordWizard.hidden = true;
        passwordWizard.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pay-modal-open');
        window.pharmacySupplierPayPasswordPending = false;
    }

    function submitWithPassword() {
        var password = staffPasswordEl ? String(staffPasswordEl.value || '').trim() : '';
        if (!password) {
            if (passwordErrorEl) {
                passwordErrorEl.hidden = false;
                passwordErrorEl.textContent = 'Staff password is required.';
            }
            focusStaffPassword();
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
        form.submit();
    }

    function openPrintWizard() {
        var printBtn = document.getElementById('btn-print-invoice');
        if (!printBtn || !printBtn.href) {
            return false;
        }
        window.location.assign(printBtn.href);
        return true;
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
                submitWithPassword();
            }
        });
    }

    // Keep focus inside the wizard, but allow Tab between password / remarks / buttons.
    document.addEventListener('focusin', function (e) {
        if (passwordWizard.hidden) {
            return;
        }
        if (passwordWizard.contains(e.target)) {
            return;
        }
        focusStaffPassword();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !passwordWizard.hidden) {
            closePasswordWizard();
        }
    });

    // Fallback open when no invoice-form script will call us (e.g. show page).
    if (openPayPending) {
        window.setTimeout(function () {
            if (!openedOnce) {
                openPasswordWizard({ keepPassword: false });
            } else {
                focusStaffPasswordSoon();
            }
        }, 80);
    }
})();
</script>
@endpush
