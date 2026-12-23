{{-- Credit bills: Credit Pay → staff password → Submit opens the bill and shows print. --}}
<div class="pay-modal" id="paid-password-wizard" hidden aria-hidden="true">
    <div class="pay-modal-backdrop js-close-paid-wizard"></div>
    <div class="pay-modal-dialog pay-modal-dialog-sm" role="dialog" aria-modal="true" aria-labelledby="paid-password-title">
        <div class="pay-modal-header">
            <h2 id="paid-password-title">Staff Password</h2>
            <button type="button" class="pay-modal-close js-close-paid-wizard" aria-label="Close">&times;</button>
        </div>
        <div class="pay-modal-body">
            <div class="pay-modal-field">
                <label for="paid-staff-password">Staff Password</label>
                <div class="password-field">
                    <input
                        type="password"
                        id="paid-staff-password"
                        class="pay-modal-input"
                        placeholder="Enter password"
                        autocomplete="current-password"
                        data-password-field="1"
                    >
                    <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                </div>
            </div>
            <div class="pay-modal-footer pay-modal-footer-start">
                <button type="button" class="btn-primary" id="paid-password-submit">Submit</button>
                <button type="button" class="btn-ghost js-close-paid-wizard">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var wizard = document.getElementById('paid-password-wizard');
    var invoiceForm = document.getElementById('invoice-form');
    if (!wizard || !invoiceForm) {
        return;
    }

    var passwordEl = document.getElementById('paid-staff-password');
    var submitBtn = document.getElementById('paid-password-submit');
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

    function openWizard() {
        if (typeof window.pharmacyValidateResponsibleForCredit === 'function'
            && ! window.pharmacyValidateResponsibleForCredit()) {
            return false;
        }
        if (passwordEl) {
            passwordEl.value = '';
        }
        rememberProductFocus();
        wizard.hidden = false;
        wizard.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');
        if (passwordEl) {
            window.setTimeout(function () {
                passwordEl.focus();
            }, 30);
        }
        return true;
    }

    function closeWizard() {
        wizard.hidden = true;
        wizard.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pay-modal-open');
        restoreProductFocus();
    }

    function requireField(el, message) {
        if (!el) {
            return true;
        }
        var value = String(el.value || '').trim();
        if (value !== '') {
            el.setCustomValidity && el.setCustomValidity('');
            return true;
        }
        if (el.setCustomValidity && typeof el.reportValidity === 'function') {
            el.setCustomValidity(message);
            el.reportValidity();
            el.setCustomValidity('');
        } else {
            window.alert(message);
        }
        el.focus();
        return false;
    }

    function ensureHidden(name, value) {
        var el = invoiceForm.querySelector('input[name="' + name + '"]');
        if (!el) {
            el = document.createElement('input');
            el.type = 'hidden';
            el.name = name;
            invoiceForm.appendChild(el);
        }
        el.value = value == null ? '' : String(value);
    }

    function submitPaid() {
        if (!requireField(passwordEl, 'Staff password is required.')) {
            return;
        }

        // Save the bill first so unsaved lines are kept, then open it and print.
        ensureHidden('staff_password', String(passwordEl.value || '').trim());
        ensureHidden('credit_pay_after_save', '1');

        invoiceForm.querySelectorAll('[name="open_pay"]').forEach(function (el) {
            if (el.tagName === 'INPUT' && el.type === 'hidden') {
                el.remove();
            } else {
                el.disabled = true;
            }
        });

        if (typeof window.pharmacyAllowUnload === 'function') {
            window.pharmacyAllowUnload();
        }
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
    }

    document.querySelectorAll('.js-open-paid-wizard, #btn-credit-pay').forEach(function (btn) {
        if (btn.getAttribute('data-paid-wizard-bound') === '1') {
            return;
        }
        btn.setAttribute('data-paid-wizard-bound', '1');
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openWizard();
        });
    });

    document.querySelectorAll('.js-close-paid-wizard').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            closeWizard();
        });
    });

    if (submitBtn) {
        submitBtn.addEventListener('click', function (e) {
            e.preventDefault();
            submitPaid();
        });
    }

    [passwordEl].forEach(function (el) {
        if (!el) {
            return;
        }
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                submitPaid();
            }
        });
    });

    // While payment is open, the grid must not take focus from the password field.
    document.addEventListener('focusin', function (e) {
        if (wizard.hidden) {
            return;
        }
        if (wizard.contains(e.target)) {
            return;
        }
        if (passwordEl) {
            try {
                passwordEl.focus({ preventScroll: true });
            } catch (err) {
                passwordEl.focus();
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (wizard.hidden) {
            return;
        }
        if (e.key === 'Escape') {
            closeWizard();
        }
    }, true);

    // Failed password check reopens the popup with the server error.
    if (@json($errors->has('staff_password'))) {
        window.setTimeout(openWizard, 50);
    }
})();
</script>
