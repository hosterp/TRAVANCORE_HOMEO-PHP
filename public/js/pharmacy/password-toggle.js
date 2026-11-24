(function () {
    'use strict';

    function toggle(btn) {
        var input = btn.previousElementSibling;
        if (!input || input.tagName !== 'INPUT') {
            // Fallback: search within parent
            input = btn.parentNode ? btn.parentNode.querySelector('input[data-password-field], input[type="password"], input[type="text"]') : null;
        }
        if (!input) {
            return;
        }
        var showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        var icon = btn.querySelector('i');
        if (icon) {
            icon.classList.remove('fa-eye', 'fa-eye-slash');
            icon.classList.add(showing ? 'fa-eye' : 'fa-eye-slash');
        }
        btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
    }

    function bind() {
        document.querySelectorAll('.password-toggle').forEach(function (btn) {
            if (btn.dataset.bound === '1') {
                return;
            }
            btn.dataset.bound = '1';
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                toggle(btn);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind);
    } else {
        bind();
    }

    // Handle dynamically injected password fields (modals, partials).
    if (typeof MutationObserver !== 'undefined') {
        var observer = new MutationObserver(function () {
            bind();
        });
        observer.observe(document.documentElement || document.body, { childList: true, subtree: true });
    }
})();