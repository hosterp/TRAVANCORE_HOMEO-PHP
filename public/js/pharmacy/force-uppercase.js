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
        if (!el || el.disabled || el.readOnly) {
            return false;
        }
        if (el.dataset && el.dataset.noUppercase !== undefined) {
            return false;
        }

        var tag = (el.tagName || '').toLowerCase();
        if (tag === 'textarea') {
            return true;
        }
        if (tag !== 'input') {
            return false;
        }

        var type = (el.getAttribute('type') || 'text').toLowerCase();
        return !!UPPER_TYPES[type];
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
        form.querySelectorAll('input, textarea').forEach(forceUppercase);
    }, true);

    function uppercaseAll() {
        document.querySelectorAll('input, textarea').forEach(forceUppercase);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', uppercaseAll);
    } else {
        uppercaseAll();
    }
})();
