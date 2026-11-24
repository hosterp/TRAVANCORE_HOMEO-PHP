/**
 * Calendar selection for report date text fields.
 * Keeps visible value as DD/MM/YYYY while using a native date picker for selection.
 */
(function () {
    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function toDisplay(iso) {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) {
            return '';
        }
        var parts = iso.split('-');
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    function toIso(display) {
        var raw = String(display || '').trim();
        if (!raw) {
            return '';
        }
        if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
            return raw;
        }
        var match = raw.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2}|\d{4})$/);
        if (!match) {
            return '';
        }
        var day = parseInt(match[1], 10);
        var month = parseInt(match[2], 10);
        var year = parseInt(match[3], 10);
        if (year < 100) {
            year += 2000;
        }
        if (month < 1 || month > 12 || day < 1 || day > 31) {
            return '';
        }
        var iso = year + '-' + pad(month) + '-' + pad(day);
        var check = new Date(year, month - 1, day);
        if (
            check.getFullYear() !== year ||
            check.getMonth() !== month - 1 ||
            check.getDate() !== day
        ) {
            return '';
        }
        return iso;
    }

    function enhance(input) {
        if (!input || input.dataset.rptDateReady === '1') {
            return;
        }
        input.dataset.rptDateReady = '1';
        input.setAttribute('placeholder', 'DD/MM/YYYY');
        input.setAttribute('inputmode', 'numeric');

        var wrap = document.createElement('div');
        wrap.className = 'rpt-date-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var native = document.createElement('input');
        native.type = 'date';
        native.className = 'rpt-date-native';
        native.tabIndex = -1;
        native.setAttribute('aria-hidden', 'true');
        wrap.appendChild(native);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'rpt-date-cal-btn';
        btn.title = 'Select date';
        btn.setAttribute('aria-label', 'Open calendar');
        btn.innerHTML = '<i class="fa fa-calendar" aria-hidden="true"></i>';
        wrap.appendChild(btn);

        function syncNativeFromText() {
            var iso = toIso(input.value);
            native.value = iso;
            if (iso) {
                input.value = toDisplay(iso);
            }
        }

        function openPicker() {
            syncNativeFromText();
            if (typeof native.showPicker === 'function') {
                try {
                    native.showPicker();
                    return;
                } catch (e) {
                    // fall through
                }
            }
            native.focus();
            native.click();
        }

        native.addEventListener('change', function () {
            if (!native.value) {
                return;
            }
            input.value = toDisplay(native.value);
            input.dispatchEvent(new Event('change', { bubbles: true }));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });

        input.addEventListener('blur', syncNativeFromText);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'F4' || (e.altKey && e.key === 'ArrowDown')) {
                e.preventDefault();
                openPicker();
            }
        });

        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openPicker();
        });

        // Also open calendar when clicking the tinted date field (Odoo-like).
        input.addEventListener('click', function () {
            if (!input.value) {
                openPicker();
            }
        });

        syncNativeFromText();
    }

    function boot() {
        document.querySelectorAll('input.rpt-date-input').forEach(enhance);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
