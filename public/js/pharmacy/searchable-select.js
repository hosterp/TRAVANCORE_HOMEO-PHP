/**
 * Type-to-filter search for long <select> fields (invoice dropdowns).
 * Opens a filter panel on printable key / Alt+ArrowDown while a select is focused.
 */
(function () {
    var panel = null;
    var listEl = null;
    var inputEl = null;
    var activeSelect = null;
    var activeIndex = -1;
    var filtered = [];
    var closeTimer = null;

    function ensurePanel() {
        if (panel) {
            return panel;
        }

        panel = document.createElement('div');
        panel.className = 'pharmacy-select-search';
        panel.hidden = true;
        panel.innerHTML =
            '<input type="search" class="pharmacy-select-search-input" data-no-uppercase placeholder="Type to search…" autocomplete="off">' +
            '<ul class="pharmacy-select-search-list" role="listbox"></ul>';
        document.body.appendChild(panel);

        inputEl = panel.querySelector('.pharmacy-select-search-input');
        listEl = panel.querySelector('.pharmacy-select-search-list');

        inputEl.addEventListener('input', function () {
            renderList(inputEl.value);
        });

        inputEl.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                moveActive(1);
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                moveActive(-1);
                return;
            }
            if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIndex >= 0 && filtered[activeIndex]) {
                    choose(filtered[activeIndex]);
                }
                return;
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                closePanel(true);
            }
        });

        inputEl.addEventListener('blur', function () {
            closeTimer = window.setTimeout(function () {
                closePanel(false);
            }, 150);
        });

        listEl.addEventListener('mousedown', function (e) {
            var li = e.target.closest('[data-value]');
            if (!li) {
                return;
            }
            e.preventDefault();
            choose({
                value: li.getAttribute('data-value'),
                text: li.textContent,
            });
        });

        return panel;
    }

    function optionEntries(select) {
        var out = [];
        Array.prototype.forEach.call(select.options, function (opt) {
            out.push({
                value: String(opt.value),
                text: String(opt.textContent || '').trim(),
                disabled: !!opt.disabled,
            });
        });
        return out;
    }

    function renderList(query) {
        if (!activeSelect || !listEl) {
            return;
        }

        var q = String(query || '').trim().toLowerCase();
        var entries = optionEntries(activeSelect);
        filtered = entries.filter(function (opt) {
            if (opt.disabled) {
                return false;
            }
            if (opt.value === '' && q !== '') {
                return false;
            }
            if (!q) {
                return true;
            }
            // A-wise only (same as invoice-master-combobox): name or word prefix, not contains.
            var lower = String(opt.text || '').trim().toLowerCase();
            if (lower.indexOf(q) === 0) {
                return true;
            }
            var tokens = lower.match(/[a-z0-9]+/g) || [];
            return tokens.some(function (word) {
                return word.indexOf(q) === 0;
            });
        });

        listEl.innerHTML = '';
        if (!filtered.length) {
            var empty = document.createElement('li');
            empty.className = 'pharmacy-select-search-empty';
            empty.textContent = 'No matches';
            listEl.appendChild(empty);
            activeIndex = -1;
            return;
        }

        filtered.forEach(function (opt, index) {
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.setAttribute('data-value', opt.value);
            li.textContent = opt.text || '—';
            if (String(activeSelect.value) === opt.value) {
                li.classList.add('is-current');
            }
            listEl.appendChild(li);
            if (activeIndex === index) {
                li.classList.add('is-active');
            }
        });

        if (activeIndex < 0 || activeIndex >= filtered.length) {
            activeIndex = 0;
        }
        updateActive();
    }

    function updateActive() {
        if (!listEl) {
            return;
        }
        var items = listEl.querySelectorAll('[data-value]');
        items.forEach(function (el, index) {
            el.classList.toggle('is-active', index === activeIndex);
            if (index === activeIndex && typeof el.scrollIntoView === 'function') {
                el.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    function moveActive(delta) {
        if (!filtered.length) {
            return;
        }
        activeIndex = (activeIndex + delta + filtered.length) % filtered.length;
        updateActive();
    }

    function placePanel(select) {
        var rect = select.getBoundingClientRect();
        panel.style.minWidth = Math.max(rect.width, 220) + 'px';
        panel.style.left = Math.max(8, rect.left + window.scrollX) + 'px';
        panel.style.top = (rect.bottom + window.scrollY + 4) + 'px';
    }

    function openPanel(select, seed) {
        ensurePanel();
        if (closeTimer) {
            window.clearTimeout(closeTimer);
            closeTimer = null;
        }
        activeSelect = select;
        activeIndex = -1;
        panel.hidden = false;
        placePanel(select);
        inputEl.value = seed || '';
        renderList(inputEl.value);
        inputEl.focus();
        if (seed) {
            inputEl.select();
        }
    }

    function closePanel(refocus) {
        if (!panel || panel.hidden) {
            return;
        }
        panel.hidden = true;
        var select = activeSelect;
        activeSelect = null;
        filtered = [];
        activeIndex = -1;
        if (refocus && select) {
            select.focus();
        }
    }

    function choose(opt) {
        if (!activeSelect || !opt) {
            return;
        }
        var select = activeSelect;
        select.value = opt.value;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        closePanel(true);
    }

    function shouldEnhance(select) {
        if (!select || select.tagName !== 'SELECT' || select.disabled || select.multiple) {
            return false;
        }
        if (select.dataset.noSearch !== undefined) {
            return false;
        }
        if (select.classList.contains('js-no-searchable-select')) {
            return false;
        }
        // Combobox-backed masters already have A-wise typeahead — do not attach contains search.
        if (select.classList.contains('invoice-master-select-sr')
            || select.closest('.invoice-master-combobox')) {
            return false;
        }
        if (select.getAttribute('aria-hidden') === 'true' || select.tabIndex < 0) {
            return false;
        }
        // Invoice / billing forms: long master dropdowns need type-to-search.
        if (select.closest('.invoice-form-page, .si-odoo-header, .cash-credit-invoice, .odoo-form-page')) {
            return select.options.length > 7;
        }
        return select.classList.contains('js-searchable-select');
    }

    document.addEventListener('keydown', function (e) {
        var select = e.target;
        if (!select || select.tagName !== 'SELECT' || !shouldEnhance(select)) {
            return;
        }
        if (e.ctrlKey || e.metaKey || e.altKey) {
            return;
        }

        if (e.key === 'F4' || (e.key === 'ArrowDown' && e.altKey)) {
            e.preventDefault();
            openPanel(select, '');
            return;
        }

        // Printable character: open filter panel seeded with that character.
        if (e.key.length === 1 && !e.altKey) {
            e.preventDefault();
            openPanel(select, e.key);
        }
    }, true);

    document.addEventListener('mousedown', function (e) {
        if (!panel || panel.hidden) {
            return;
        }
        if (panel.contains(e.target) || e.target === activeSelect) {
            return;
        }
        closePanel(false);
    });

    window.addEventListener('resize', function () {
        if (panel && !panel.hidden && activeSelect) {
            placePanel(activeSelect);
        }
    });
})();
