(function () {
    var GST_PATTERN = /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/;

    function sanitizeGst(value) {
        return String(value || '')
            .toUpperCase()
            .replace(/[^0-9A-Z]/g, '')
            .slice(0, 15);
    }

    function bindGstInput(input) {
        if (!input || input.dataset.gstBound === '1') {
            return;
        }
        input.dataset.gstBound = '1';
        input.setAttribute('maxlength', '15');
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('spellcheck', 'false');
        input.setAttribute('inputmode', 'text');
        input.setAttribute('pattern', '[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}');
        input.setAttribute('title', 'Indian GSTIN: 15 characters (e.g. 32AAAAA0000A1Z5)');
        if (!input.getAttribute('placeholder')) {
            input.setAttribute('placeholder', '32AAAAA0000A1Z5');
        }

        function apply() {
            var next = sanitizeGst(input.value);
            if (input.value !== next) {
                input.value = next;
            }
            if (next === '' || GST_PATTERN.test(next)) {
                input.setCustomValidity('');
            } else if (next.length === 15) {
                input.setCustomValidity('Enter a valid 15-character Indian GSTIN.');
            } else {
                input.setCustomValidity('');
            }
        }

        input.addEventListener('input', apply);
        input.addEventListener('blur', apply);
        apply();
    }

    function init(root) {
        (root || document).querySelectorAll('input.js-gst-input, input[name="gst_no"]').forEach(bindGstInput);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            init(document);
        });
    } else {
        init(document);
    }

    window.PharmacyGstInput = { init: init, sanitize: sanitizeGst };
})();
