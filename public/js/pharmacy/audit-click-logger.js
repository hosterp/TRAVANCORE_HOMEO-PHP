(function () {
    'use strict';

    function meta(name) {
        var el = document.querySelector('meta[name="' + name + '"]');
        return el ? String(el.getAttribute('content') || '') : '';
    }

    if (meta('audit-click-enabled') !== '1') {
        return;
    }

    var endpoint = meta('audit-click-url');
    var csrf = meta('csrf-token');
    var extraEnabled = meta('audit-extra-enabled') === '1';
    var pageRoute = meta('audit-route-name');
    var pageInvoice = meta('audit-invoice-number');

    if (!endpoint) {
        return;
    }

    var CONTROL_SELECTOR = 'button, input[type="submit"], input[type="button"], input[type="reset"], input[type="image"], a[class*="btn"], a[id^="btn"], a[role="button"], [role="button"]:not(tr)';
    var COOKIE_NAME = 'pharmacy_audit_click';
    var lastPointer = { type: 'Mouse', ts: 0 };
    var activeShortcut = null;
    var keyboardActivation = null;

    function now() {
        return Date.now();
    }

    function normalizeName(value) {
        return String(value || '').replace(/\s+/g, ' ').trim().replace(/\s*\(F\d+\)\s*$/i, '').trim();
    }

    function getControl(target) {
        if (!target || !target.closest) {
            return null;
        }
        var el = target.closest(CONTROL_SELECTOR);
        if (!el || el.disabled) {
            return null;
        }
        if (el.closest('[data-audit-ignore]')) {
            return null;
        }
        return el;
    }

    function labelFor(el, shortcutName) {
        if (shortcutName) {
            return shortcutName;
        }

        var explicit = el.getAttribute('data-audit-label') || el.getAttribute('data-label');
        if (explicit) {
            return normalizeName(explicit);
        }

        var id = String(el.id || '');
        if (id === 'btn-holding-f12-wizard' || id === 'btn-hold-invoice-wizard') {
            return 'Hold';
        }
        if (id === 'btn-packing-f12-wizard') {
            return 'Save';
        }
        if (id === 'btn-pay-invoice' || id === 'btn-pay-invoice-cn') {
            return 'Pay';
        }
        if (id === 'btn-credit-pay') {
            return 'Credit Pay';
        }
        if (id === 'btn-save-invoice') {
            return 'Save';
        }
        if (id === 'btn-print-invoice') {
            return 'Print Invoice';
        }
        if (id === 'btn-new-invoice') {
            return 'New';
        }

        var text = normalizeName(el.textContent || '');
        var href = String(el.getAttribute('href') || '').toLowerCase();
        var id = String(el.id || '').toLowerCase();
        var isEnquiryPrint = href.indexOf('/enquiries/') !== -1;
        if (isEnquiryPrint && href.indexOf('/print-pdf') !== -1) {
            return 'Print PDF';
        }
        if (isEnquiryPrint && href.indexOf('/print-excel') !== -1) {
            return 'Export Excel';
        }
        if (text === 'PDF' || /(^|[-_ ])pdf($|[-_ ])/.test(text.toLowerCase()) || href.indexOf('pdf') !== -1 || id.indexOf('pdf') !== -1) {
            return 'Export PDF';
        }
        if (text && text !== '×' && text !== '&times;') {
            return text;
        }

        var aria = normalizeName(el.getAttribute('aria-label') || '');
        if (aria) {
            return aria;
        }

        var title = normalizeName(el.getAttribute('title') || '');
        if (title) {
            return title;
        }

        if (el.tagName === 'INPUT') {
            var val = normalizeName(el.value || '');
            if (val) {
                return val;
            }
        }

        if (id) {
            return normalizeName(id.replace(/^btn-/, '').replace(/[-_]+/g, ' '));
        }

        return el.tagName === 'A' ? 'Link' : 'Button';
    }

    function invoiceFor(el) {
        if (pageInvoice) {
            return pageInvoice;
        }
        if (el && el.closest) {
            var holder = el.closest('[data-invoice-number]');
            if (holder) {
                var value = holder.getAttribute('data-invoice-number');
                if (value) {
                    return String(value);
                }
            }
        }
        var input = document.querySelector('input[name="invoice_number"]');
        if (input && input.value) {
            return String(input.value);
        }
        return '';
    }

    function resolveF12Name() {
        var path = String(window.location.pathname || '');
        if (path.indexOf('/masters/') === 0) {
            return 'Save';
        }

        var form = document.getElementById('invoice-form');
        if (form) {
            if (form.getAttribute('data-is-holding') === '1') {
                return 'Hold';
            }
            if (form.getAttribute('data-is-packing') === '1') {
                return 'Save';
            }
            if (path.indexOf('/supplier-invoices/') === 0) {
                return 'Save';
            }
            if (form.getAttribute('data-paid-readonly') === '1') {
                return 'Save';
            }
            var paySelect = form.querySelector('select[name="payment_mode"]');
            if (paySelect && String(paySelect.value || '').toLowerCase() === 'credit') {
                var creditBtn = document.getElementById('btn-credit-pay');
                if (creditBtn && !creditBtn.hidden && !creditBtn.disabled) {
                    return 'Credit Pay';
                }
            }
            return 'Pay';
        }

        if (path.indexOf('/supplier-invoices/') === 0) {
            return 'Save';
        }
        return 'Save';
    }

    function shortcutName(key) {
        if (key === 'F2') {
            return 'New Customer Invoice';
        }
        if (key === 'F3') {
            return 'Search Stock';
        }
        if (key === 'F5') {
            return 'New Packing Slip';
        }
        if (key === 'F6') {
            return 'New Holding Invoice';
        }
        if (key === 'F10') {
            return 'Print Invoice';
        }
        if (key === 'F12') {
            return resolveF12Name();
        }
        if (key === 'Escape') {
            return 'Escape';
        }
        return key;
    }

    function makePayload(name, inputType, shortcutKey, control, result) {
        return {
            name: name,
            input_type: inputType,
            shortcut_key: shortcutKey || '',
            page: String(window.location.pathname || '/'),
            route_name: pageRoute,
            invoice_number: invoiceFor(control),
            result: result || 'success',
            ts: now()
        };
    }

    function sendStandalone(payload) {
        var body = JSON.stringify({
            name: payload.name,
            input_type: payload.input_type,
            shortcut_key: payload.shortcut_key,
            page: payload.page,
            route_name: payload.route_name,
            invoice_number: payload.invoice_number,
            result: payload.result || 'success',
            _token: csrf
        });

        try {
            if (navigator.sendBeacon) {
                var blob = new Blob([body], { type: 'application/json' });
                if (navigator.sendBeacon(endpoint, blob)) {
                    return;
                }
            }
        } catch (err) {
            // Fall through to fetch.
        }

        try {
            if (window.fetch) {
                window.fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: body
                }).catch(function () {});
            }
        } catch (err) {
            // Logging must never change page behaviour.
        }
    }

    function setClickCookie(payload) {
        try {
            document.cookie = COOKIE_NAME + '=' + encodeURIComponent(JSON.stringify(payload)) + '; path=/; max-age=8; SameSite=Lax';
        } catch (err) {
            // Ignore cookie errors and log directly below.
        }
    }

    function clearClickCookie() {
        try {
            document.cookie = COOKIE_NAME + '=; path=/; max-age=0; SameSite=Lax';
        } catch (err) {
            // Ignore cookie errors.
        }
    }

    window.addEventListener('pointerdown', function (e) {
        if (e.pointerType === 'touch') {
            lastPointer = { type: 'Touch', ts: now() };
        } else if (e.pointerType === 'mouse' || e.pointerType === 'pen' || !e.pointerType) {
            lastPointer = { type: 'Mouse', ts: now() };
        }
    }, true);

    window.addEventListener('touchstart', function () {
        lastPointer = { type: 'Touch', ts: now() };
    }, true);

    window.addEventListener('keydown', function (e) {
        if (e.repeat) {
            return;
        }

        var key = e.key;
        if (!e.ctrlKey && !e.altKey && !e.metaKey && !e.shiftKey
            && (key === 'Escape' || key === 'F2' || key === 'F3' || key === 'F5' || key === 'F6' || key === 'F10' || key === 'F12')) {
            var sc = {
                key: key,
                name: shortcutName(key),
                ts: now(),
                handled: false,
                event: e
            };
            activeShortcut = sc;

            if (key === 'F10' && extraEnabled) {
                var f10Payload = makePayload(sc.name, 'Keyboard', sc.key, document.activeElement, 'success');
                window.__pharmacyAuditSubmitted = false;
                setClickCookie(f10Payload);
                var f10Fallback = window.setTimeout(function () {
                    var stillPresent = String(document.cookie || '').split(';').some(function (part) {
                        return part.trim().indexOf(COOKIE_NAME + '=') === 0;
                    });
                    if (stillPresent) {
                        clearClickCookie();
                        sendStandalone(f10Payload);
                    }
                }, 2000);
                var f10Poll = window.setInterval(function () {
                    var cleared = !String(document.cookie || '').split(';').some(function (part) {
                        return part.trim().indexOf(COOKIE_NAME + '=') === 0;
                    });
                    if (cleared) {
                        window.clearTimeout(f10Fallback);
                        window.clearInterval(f10Poll);
                    }
                }, 100);
                window.setTimeout(function () {
                    window.clearInterval(f10Poll);
                }, 2500);
            }

            window.setTimeout(function () {
                if (activeShortcut !== sc || sc.handled) {
                    return;
                }
                if (sc.key === 'F10') {
                    return;
                }
                var hasOpenModal = false;
                try {
                    hasOpenModal = !!document.querySelector('[aria-modal="true"]:not([hidden]), .modal:not([hidden]), .overlay:not([hidden]), .pay-modal:not([hidden])');
                } catch (err) {
                    hasOpenModal = false;
                }
                if ((sc.event && sc.event.defaultPrevented) || (sc.key === 'Escape' && hasOpenModal)) {
                    sc.handled = true;
                    sendStandalone(makePayload(sc.name, 'Keyboard', sc.key, document.activeElement, 'success'));
                }
            }, 0);
            return;
        }

        if (key === 'Enter' || key === ' ') {
            var control = getControl(e.target);
            if (control && (control.tagName === 'BUTTON' || control.tagName === 'A' || control.tagName === 'INPUT')) {
                keyboardActivation = {
                    key: key === ' ' ? 'Space' : 'Enter',
                    ts: now(),
                    control: control
                };
            }
        }
    }, true);

    document.addEventListener('submit', function (e) {
        window.__pharmacyAuditSubmitted = !e.defaultPrevented;
    }, false);

    window.addEventListener('click', function (e) {
        var control = getControl(e.target);
        if (!control) {
            return;
        }

        var inputType = 'Mouse';
        var shortcutKey = '';
        var shortcutLabel = '';

        if (activeShortcut
            && (now() - activeShortcut.ts) <= 1000
            && !activeShortcut.handled
            && (!e.isTrusted || e.detail === 0)) {
            inputType = 'Keyboard';
            shortcutKey = activeShortcut.key;
            shortcutLabel = activeShortcut.name;
            activeShortcut.handled = true;
        } else if (keyboardActivation
            && (now() - keyboardActivation.ts) <= 1000
            && (keyboardActivation.control === control || control.contains(e.target))) {
            inputType = 'Keyboard';
            shortcutKey = keyboardActivation.key;
            keyboardActivation = null;
        } else if (lastPointer.ts && (now() - lastPointer.ts) <= 1000 && lastPointer.type === 'Touch') {
            inputType = 'Touch';
        }

        var name = labelFor(control, shortcutLabel);
        var payload = makePayload(name, inputType, shortcutKey, control, 'success');

        var isSubmit = false;
        if (control.tagName === 'BUTTON') {
            var btnType = String(control.getAttribute('type') || 'submit').toLowerCase();
            isSubmit = btnType === 'submit' && !!control.form;
        } else if (control.tagName === 'INPUT' && (control.type === 'submit' || control.type === 'image')) {
            isSubmit = !!control.form;
        }

        var href = control.tagName === 'A' ? String(control.getAttribute('href') || '') : '';
        var isExternalBlankTarget = false;
        if (control.tagName === 'A' && control.target === '_blank') {
            try {
                isExternalBlankTarget = new URL(control.href, window.location.href).origin !== window.location.origin;
            } catch (err) {
                isExternalBlankTarget = false;
            }
        }
        var isTrackedAnchor = control.tagName === 'A'
            && href !== ''
            && href.charAt(0) !== '#'
            && href.indexOf('javascript:') !== 0
            && !control.hasAttribute('download')
            && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey;

        if (extraEnabled && (isSubmit || isTrackedAnchor)) {
            window.__pharmacyAuditSubmitted = false;
            setClickCookie(payload);
            var clickEvent = e;
            var fallbackTimer = window.setTimeout(function () {
                if (isSubmit) {
                    if (!window.__pharmacyAuditSubmitted) {
                        clearClickCookie();
                        sendStandalone(payload);
                    }
                } else if (clickEvent.defaultPrevented || isExternalBlankTarget) {
                    clearClickCookie();
                    sendStandalone(payload);
                }
            }, 1500);
            var pollTimer = window.setInterval(function () {
                var cookieCleared = !String(document.cookie || '').split(';').some(function (part) {
                    return part.trim().indexOf(COOKIE_NAME + '=') === 0;
                });
                if (cookieCleared) {
                    window.clearTimeout(fallbackTimer);
                    window.clearInterval(pollTimer);
                }
            }, 100);
            window.setTimeout(function () {
                window.clearInterval(pollTimer);
            }, 2000);
            return;
        }

        sendStandalone(payload);
    }, true);
})();
