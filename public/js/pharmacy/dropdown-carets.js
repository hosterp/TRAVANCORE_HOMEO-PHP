/**
 * Visible, clickable dropdown carets for native selects and searchable comboboxes
 * on all pharmacy pages.
 */
(function () {
    'use strict';

    var SKIP_SELECT =
        '.invoice-master-select-sr, .sr-only, [hidden], [aria-hidden="true"], .pharm-select-skip';

    function isHiddenSelect(select) {
        if (!select || select.tagName !== 'SELECT') {
            return true;
        }
        if (select.matches(SKIP_SELECT)) {
            return true;
        }
        if (select.multiple || select.getAttribute('size')) {
            return true;
        }
        var style = window.getComputedStyle(select);
        if (style.display === 'none' || style.visibility === 'hidden') {
            return true;
        }
        return false;
    }

    function openNativeSelect(select) {
        if (!select || select.disabled) {
            return;
        }
        select.focus();
        if (typeof select.showPicker === 'function') {
            try {
                select.showPicker();
                return;
            } catch (err) {
                // Fall through.
            }
        }
        select.click();
    }

    function closeCombobox(search) {
        if (!search) {
            return;
        }
        try {
            search.dispatchEvent(new KeyboardEvent('keydown', {
                key: 'Escape',
                bubbles: true,
                cancelable: true,
            }));
        } catch (err) {
            // Fall through to blur, which also closes the list.
        }
    }

    function openCombobox(wrap) {
        var search = wrap.querySelector(
            '.js-master-combobox-search, .invoice-customer-search, .cci-lookup-search, .pharmacy-select-search-input'
        );
        if (!search || search.disabled) {
            return;
        }
        // Caret is a toggle: a second click closes an already-open dropdown.
        if (search.getAttribute('aria-expanded') === 'true') {
            closeCombobox(search);
            return;
        }
        var hadListAll = wrap.getAttribute('data-list-all-on-focus');
        wrap.setAttribute('data-list-all-on-focus', '1');
        search.focus();
        try {
            search.dispatchEvent(new KeyboardEvent('keydown', {
                key: 'ArrowDown',
                bubbles: true,
                cancelable: true,
            }));
        } catch (err) {
            // Older engines: input event is enough for some handlers.
        }
        search.dispatchEvent(new Event('input', { bubbles: true }));
        if (hadListAll === null) {
            wrap.removeAttribute('data-list-all-on-focus');
        } else {
            wrap.setAttribute('data-list-all-on-focus', hadListAll);
        }
    }

    function makeCaret(onClick) {
        var caret = document.createElement('button');
        caret.type = 'button';
        caret.className = 'pharm-dropdown-caret';
        caret.tabIndex = -1;
        caret.setAttribute('aria-label', 'Open dropdown');
        caret.addEventListener('mousedown', function (e) {
            e.preventDefault();
            e.stopPropagation();
        });
        caret.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            onClick();
        });
        return caret;
    }

    function enhanceSelect(select) {
        if (isHiddenSelect(select)) {
            return;
        }
        if (select.closest('.pharm-select-wrap') || select.closest('.line-select-wrap')) {
            return;
        }
        if (select.dataset.pharmCaret === '1') {
            return;
        }
        select.dataset.pharmCaret = '1';

        var wrap = document.createElement('span');
        wrap.className = 'pharm-select-wrap';
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(makeCaret(function () {
            openNativeSelect(select);
        }));
    }

    function enhanceCombobox(wrap) {
        if (!wrap || wrap.dataset.pharmCaret === '1') {
            return;
        }
        if (wrap.querySelector(':scope > .pharm-dropdown-caret')) {
            wrap.dataset.pharmCaret = '1';
            return;
        }
        wrap.dataset.pharmCaret = '1';
        wrap.classList.add('pharm-combobox-wrap');
        wrap.appendChild(makeCaret(function () {
            openCombobox(wrap);
        }));
    }

    function enhanceRoot(root) {
        root = root || document;
        root.querySelectorAll('select').forEach(enhanceSelect);
        root.querySelectorAll(
            '.invoice-master-combobox, .invoice-customer-combobox, .cci-invoice-lookup'
        ).forEach(enhanceCombobox);
    }

    function boot() {
        enhanceRoot(document);
        if (typeof MutationObserver === 'undefined') {
            return;
        }
        var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (!node || node.nodeType !== 1) {
                        return;
                    }
                    if (node.matches && (node.matches('select') || node.matches('.invoice-master-combobox, .invoice-customer-combobox, .cci-invoice-lookup'))) {
                        if (node.matches('select')) {
                            enhanceSelect(node);
                        } else {
                            enhanceCombobox(node);
                        }
                    }
                    if (node.querySelectorAll) {
                        enhanceRoot(node);
                    }
                });
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
