/**
 * Force text entry to uppercase while typing and before save.
 * Skips passwords, emails, numbers, dates, files, and [data-no-uppercase].
 */
(function () {
    var UPPER_TYPES = {
        text: true,
        search: true,
        tel: true,
        '': true,
    };

    function shouldUppercase(el) {
        if (!el || typeof el.getAttribute !== 'function' || el.disabled || el.readOnly) {
            return false;
        }
        if (el.dataset && el.dataset.noUppercase !== undefined) {
            return false;
        }

        var tag = (el.tagName || '').toLowerCase();
        if (tag === 'textarea') {
            return !isEmailField(el) && !isPasswordField(el);
        }
        if (tag !== 'input') {
            return false;
        }

        var type = (el.getAttribute('type') || 'text').toLowerCase();
        // Password managers sometimes rewrite type="password" to type="text".
        // Skip by type AND by name so staff/login secrets keep their casing.
        if (
            type === 'password'
            || type === 'email'
            || isEmailField(el)
            || isPasswordField(el)
            || isSkippedNameField(el)
        ) {
            return false;
        }
        return !!UPPER_TYPES[type];
    }

    function isPasswordField(el) {
        if (!el || typeof el.getAttribute !== 'function') {
            return false;
        }
        var type = (el.getAttribute('type') || '').toLowerCase();
        if (type === 'password') {
            return true;
        }
        var raw = String(el.getAttribute('name') || el.id || '').toLowerCase();
        if (!raw) {
            return false;
        }
        var bracket = raw.match(/\[([^\[\]]+)\]$/);
        var key = bracket ? bracket[1] : raw;
        return key === 'password'
            || key === 'password_confirmation'
            || key === 'current_password'
            || key === 'staff_password'
            || key.slice(-9) === '_password';
    }

    function isEmailField(el) {
        if (!el || typeof el.getAttribute !== 'function') {
            return false;
        }
        var type = (el.getAttribute('type') || '').toLowerCase();
        if (type === 'email') {
            return true;
        }
        var name = String(el.getAttribute('name') || el.id || '').toLowerCase();
        // Matches email, work_email, private_email, lines[0][email], etc.
        return name === 'email'
            || name.slice(-6) === '_email'
            || /(^|\[)email]$/.test(name)
            || /_email]$/.test(name);
    }

    /** Place / bank / code / date fields — keep original casing. */
    var SKIP_NAME_EXACT = {
        branch: true,
        cheque_branch: true,
        ifsc: true,
        cheque_ifsc: true,
        cheque_no: true,
        phone: true,
        phone_no: true,
        mobile: true,
        gst_no: true,
        hsn: true,
        hsn_code: true,
        mfg: true,
        exp: true,
        mfd_date: true,
        exp_date: true,
        mode: true,
        transfer_mode: true,
        office: true,
        office_key: true,
        from_office_key: true,
        to_office_key: true,
    };

    function isSkippedNameField(el) {
        if (!el || typeof el.getAttribute !== 'function') {
            return false;
        }
        var raw = String(el.getAttribute('name') || el.id || '').toLowerCase();
        if (!raw) {
            return false;
        }
        // lines[0][mfg] → mfg; cheque_branch → cheque_branch
        var bracket = raw.match(/\[([^\[\]]+)\]$/);
        var key = bracket ? bracket[1] : raw;
        return !!SKIP_NAME_EXACT[key];
    }

    function forceEmailLowercase(el) {
        if (!el || el.disabled || el.readOnly || !isEmailField(el)) {
            return;
        }
        var value = el.value;
        if (typeof value !== 'string' || value === '') {
            return;
        }
        var lower = value.toLowerCase();
        if (lower === value) {
            return;
        }
        var start = el.selectionStart;
        var end = el.selectionEnd;
        el.value = lower;
        if (typeof start === 'number' && typeof end === 'number' && el === document.activeElement) {
            try {
                el.setSelectionRange(start, end);
            } catch (e) {}
        }
    }

    function forceUppercase(el) {
        if (!shouldUppercase(el)) {
            return;
        }

        var value = el.value;
        if (typeof value !== 'string' || value === '') {
            return;
        }

        var upper = value.toUpperCase();
        if (upper === value) {
            return;
        }

        var start = el.selectionStart;
        var end = el.selectionEnd;
        el.value = upper;

        if (typeof start === 'number' && typeof end === 'number' && el === document.activeElement) {
            try {
                el.setSelectionRange(start, end);
            } catch (e) {
                // Some input types do not support selection APIs.
            }
        }
    }

    function onEditableEvent(e) {
        forceEmailLowercase(e.target);
        forceUppercase(e.target);
    }

    document.addEventListener('input', onEditableEvent, true);
    document.addEventListener('change', onEditableEvent, true);
    document.addEventListener('blur', onEditableEvent, true);

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.querySelectorAll) {
            return;
        }
        form.querySelectorAll('input, textarea').forEach(function (el) {
            forceEmailLowercase(el);
            forceUppercase(el);
        });
    }, true);

    function uppercaseAll() {
        document.querySelectorAll('input, textarea').forEach(function (el) {
            forceEmailLowercase(el);
            forceUppercase(el);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', uppercaseAll);
    } else {
        uppercaseAll();
    }
})();
