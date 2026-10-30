/**
 * Typeahead + inline create for invoice master selects (customer-name style).
 * Wrap a <select> in .invoice-master-combobox with data-create-url and a search input.
 */
(function (global) {
    'use strict';

    function csrfToken(form) {
        if (form) {
            var tokenInput = form.querySelector('input[name="_token"]');
            if (tokenInput && tokenInput.value) {
                return tokenInput.value;
            }
        }
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function optionLabel(opt) {
        return opt ? String(opt.textContent || '').trim() : '';
    }

    function nameMatchesQuery(name, query) {
        name = String(name || '').trim().toLowerCase();
        query = String(query || '').trim().toLowerCase();
        if (!name || !query) {
            return false;
        }
        if (name.indexOf(query) === 0) {
            return true;
        }
        return name.split(/\s+/).some(function (word) {
            return word.indexOf(query) === 0;
        });
    }

    function selectedOption(select) {
        if (!select || select.selectedIndex < 0) {
            return null;
        }
        return select.options[select.selectedIndex] || null;
    }

    function filterOptions(select, query) {
        query = String(query || '').trim();
        if (!query || !select) {
            return [];
        }
        var starts = [];
        var wordStarts = [];
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.value) {
                return;
            }
            var name = optionLabel(opt);
            var lower = name.toLowerCase();
            var q = query.toLowerCase();
            if (!name) {
                return;
            }
            if (lower.indexOf(q) === 0) {
                starts.push(opt);
            } else if (nameMatchesQuery(name, query)) {
                wordStarts.push(opt);
            }
        });
        return starts.concat(wordStarts).slice(0, 50);
    }

    function ensureOption(select, id, name, extraAttrs) {
        if (!select || !id) {
            return null;
        }
        id = String(id);
        var existing = null;
        Array.prototype.forEach.call(select.options, function (opt) {
            if (String(opt.value) === id) {
                existing = opt;
            }
        });
        if (existing) {
            existing.textContent = name || existing.textContent;
            if (extraAttrs) {
                Object.keys(extraAttrs).forEach(function (key) {
                    if (extraAttrs[key] != null) {
                        existing.setAttribute(key, String(extraAttrs[key]));
                    }
                });
            }
            return existing;
        }
        var opt = document.createElement('option');
        opt.value = id;
        opt.textContent = name || id;
        if (extraAttrs) {
            Object.keys(extraAttrs).forEach(function (key) {
                if (extraAttrs[key] != null) {
                    opt.setAttribute(key, String(extraAttrs[key]));
                }
            });
        }
        select.appendChild(opt);
        return opt;
    }

    function propagateOption(selectClass, id, name, extraAttrs) {
        document.querySelectorAll('select.' + selectClass).forEach(function (select) {
            ensureOption(select, id, name, extraAttrs);
        });
        var tpl = document.getElementById('invoice-line-row-tpl');
        if (tpl) {
            tpl.querySelectorAll('select.' + selectClass).forEach(function (select) {
                ensureOption(select, id, name, extraAttrs);
            });
        }
    }

    function syncSearchFromSelect(wrap) {
        if (!wrap) {
            return;
        }
        var select = wrap.querySelector('select');
        var search = wrap.querySelector('.js-master-combobox-search');
        if (!select || !search) {
            return;
        }
        var opt = selectedOption(select);
        if (opt && opt.value) {
            search.value = optionLabel(opt);
        } else if (document.activeElement !== search) {
            search.value = '';
        }
    }

    function hideSuggestions(wrap) {
        var list = wrap && wrap.querySelector('.invoice-master-suggestions');
        var search = wrap && wrap.querySelector('.js-master-combobox-search');
        if (!list) {
            return;
        }
        list.hidden = true;
        list.innerHTML = '';
        wrap._masterFiltered = [];
        wrap._masterActiveIndex = -1;
        if (search) {
            search.setAttribute('aria-expanded', 'false');
        }
    }

    function updateActiveSuggestion(wrap) {
        var list = wrap.querySelector('.invoice-master-suggestions');
        if (!list) {
            return;
        }
        var items = list.querySelectorAll('.invoice-master-suggestion');
        var active = wrap._masterActiveIndex;
        items.forEach(function (el, index) {
            el.classList.toggle('is-active', index === active);
        });
    }

    function renderSuggestions(wrap, query) {
        var select = wrap.querySelector('select');
        var list = wrap.querySelector('.invoice-master-suggestions');
        var search = wrap.querySelector('.js-master-combobox-search');
        if (!select || !list || !search) {
            return;
        }
        var typed = String(query || '').trim();
        if (!typed) {
            hideSuggestions(wrap);
            return;
        }
        var filtered = filterOptions(select, typed);
        list.innerHTML = '';
        wrap._masterFiltered = [];

        if (!filtered.length) {
            var empty = document.createElement('li');
            empty.className = 'invoice-master-suggestion is-create';
            empty.setAttribute('role', 'option');
            empty.textContent = 'Create "' + typed + '"';
            empty.dataset.create = '1';
            list.appendChild(empty);
            wrap._masterFiltered = [{ __create: true, name: typed }];
        } else {
            filtered.forEach(function (opt, index) {
                var li = document.createElement('li');
                li.className = 'invoice-master-suggestion';
                li.setAttribute('role', 'option');
                li.dataset.index = String(index);
                li.textContent = optionLabel(opt);
                list.appendChild(li);
                wrap._masterFiltered.push(opt);
            });
            var hasExact = filtered.some(function (opt) {
                return optionLabel(opt).toLowerCase() === typed.toLowerCase();
            });
            if (!hasExact) {
                var createLi = document.createElement('li');
                createLi.className = 'invoice-master-suggestion is-create';
                createLi.setAttribute('role', 'option');
                createLi.textContent = 'Create "' + typed + '"';
                createLi.dataset.create = '1';
                list.appendChild(createLi);
                wrap._masterFiltered.push({ __create: true, name: typed });
            }
        }
        wrap._masterActiveIndex = wrap._masterFiltered.length ? 0 : -1;
        updateActiveSuggestion(wrap);
        list.hidden = false;
        search.setAttribute('aria-expanded', 'true');
    }

    function applySelection(wrap, opt) {
        var select = wrap.querySelector('select');
        var search = wrap.querySelector('.js-master-combobox-search');
        if (!select) {
            return;
        }
        if (!opt || !opt.value) {
            select.value = '';
            if (search) {
                search.value = '';
            }
        } else {
            select.value = String(opt.value);
            if (search) {
                search.value = optionLabel(opt);
            }
        }
        hideSuggestions(wrap);
        if (typeof select.dispatchEvent === 'function') {
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function createRecord(wrap, name) {
        var url = wrap.getAttribute('data-create-url') || '';
        var select = wrap.querySelector('select');
        var form = select ? select.closest('form') : null;
        name = String(name || '').trim();
        if (!url || !name) {
            return Promise.reject(new Error('Name is required.'));
        }
        wrap.classList.add('is-creating');
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(form),
            },
            body: JSON.stringify({ name: name }),
        })
            .then(function (res) {
                return res.text().then(function (raw) {
                    var body = null;
                    try {
                        body = raw ? JSON.parse(raw) : null;
                    } catch (err) {
                        throw new Error(res.ok ? 'Unexpected response from server.' : ('Could not save (HTTP ' + res.status + ').'));
                    }
                    if (!res.ok) {
                        var msg = 'Could not save.';
                        if (body && body.errors) {
                            var first = Object.values(body.errors)[0];
                            if (first && first[0]) {
                                msg = first[0];
                            }
                        } else if (body && body.message) {
                            msg = body.message;
                        }
                        throw new Error(msg);
                    }
                    if (!body || !body.id) {
                        throw new Error('Saved but response was incomplete.');
                    }
                    return body;
                });
            })
            .finally(function () {
                wrap.classList.remove('is-creating');
            });
    }

    function resolveInput(wrap, options) {
        options = options || {};
        if (!wrap || wrap._masterResolveBusy) {
            return Promise.resolve();
        }
        var select = wrap.querySelector('select');
        var search = wrap.querySelector('.js-master-combobox-search');
        if (!select || !search) {
            return Promise.resolve();
        }
        wrap._masterResolveBusy = true;

        var finish = function () {
            wrap._masterResolveBusy = false;
            return Promise.resolve();
        };

        var typed = String(search.value || '').trim();
        if (!typed) {
            applySelection(wrap, null);
            return finish();
        }

        var current = selectedOption(select);
        if (current && current.value && optionLabel(current).toLowerCase() === typed.toLowerCase()) {
            hideSuggestions(wrap);
            return finish();
        }

        if (options.fromSuggestionIndex != null && wrap._masterFiltered && wrap._masterFiltered[options.fromSuggestionIndex]) {
            var picked = wrap._masterFiltered[options.fromSuggestionIndex];
            if (picked && picked.__create) {
                typed = picked.name || typed;
                options.forceCreate = true;
            } else if (picked && picked.value) {
                applySelection(wrap, picked);
                return finish();
            }
        }

        var lowered = typed.toLowerCase();
        var exact = null;
        var prefixMatches = [];
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.value) {
                return;
            }
            var name = optionLabel(opt);
            var nameLower = name.toLowerCase();
            if (nameLower === lowered) {
                exact = opt;
            } else if (nameMatchesQuery(name, typed)) {
                prefixMatches.push(opt);
            }
        });

        if (!options.forceCreate) {
            if (exact) {
                applySelection(wrap, exact);
                return finish();
            }
            if (options.allowCreate === false) {
                if (prefixMatches.length === 1) {
                    applySelection(wrap, prefixMatches[0]);
                } else if (current && current.value) {
                    search.value = optionLabel(current);
                }
                hideSuggestions(wrap);
                return finish();
            }
            if (options.preferMatch !== false && prefixMatches.length === 1) {
                applySelection(wrap, prefixMatches[0]);
                return finish();
            }
            if (prefixMatches.length > 0) {
                renderSuggestions(wrap, typed);
                return finish();
            }
        }

        var selectClass = '';
        Array.prototype.forEach.call(select.classList, function (cls) {
            if (cls.indexOf('js-line-') === 0 || cls === 'js-invoice-supplier') {
                selectClass = cls;
            }
        });

        return createRecord(wrap, typed)
            .then(function (rec) {
                var extra = {};
                if (rec.address != null && selectClass === 'js-invoice-supplier') {
                    extra['data-address'] = rec.address || '';
                }
                if (selectClass) {
                    propagateOption(selectClass, rec.id, rec.name, extra);
                } else {
                    ensureOption(select, rec.id, rec.name, extra);
                }
                var opt = ensureOption(select, rec.id, rec.name, extra);
                applySelection(wrap, opt);
            })
            .catch(function (err) {
                window.alert(err && err.message ? err.message : 'Could not create.');
            })
            .finally(function () {
                wrap._masterResolveBusy = false;
            });
    }

    function bindWrap(wrap) {
        if (!wrap || wrap.dataset.masterComboboxBound === '1') {
            syncSearchFromSelect(wrap);
            return;
        }
        wrap.dataset.masterComboboxBound = '1';
        wrap._masterFiltered = [];
        wrap._masterActiveIndex = -1;
        wrap._masterIgnoreBlur = false;

        var select = wrap.querySelector('select');
        var search = wrap.querySelector('.js-master-combobox-search');
        var list = wrap.querySelector('.invoice-master-suggestions');
        if (!select || !search || !list) {
            return;
        }

        syncSearchFromSelect(wrap);

        select.addEventListener('change', function () {
            syncSearchFromSelect(wrap);
        });

        search.addEventListener('input', function () {
            renderSuggestions(wrap, search.value);
        });

        search.addEventListener('focus', function () {
            if (String(search.value || '').trim()) {
                renderSuggestions(wrap, search.value);
            } else {
                hideSuggestions(wrap);
            }
        });

        search.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                if (select.classList.contains('js-line-medicine') && typeof wrap._onMedicineArrowDown === 'function') {
                    if (wrap._onMedicineArrowDown(e)) {
                        return;
                    }
                }
                e.preventDefault();
                if (list.hidden) {
                    renderSuggestions(wrap, search.value);
                }
                if (wrap._masterFiltered && wrap._masterFiltered.length) {
                    wrap._masterActiveIndex = (wrap._masterActiveIndex + 1) % wrap._masterFiltered.length;
                    updateActiveSuggestion(wrap);
                }
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (wrap._masterFiltered && wrap._masterFiltered.length) {
                    wrap._masterActiveIndex = wrap._masterActiveIndex <= 0
                        ? wrap._masterFiltered.length - 1
                        : wrap._masterActiveIndex - 1;
                    updateActiveSuggestion(wrap);
                }
                return;
            }
            if (e.key === 'Escape') {
                hideSuggestions(wrap);
                return;
            }
            if (e.key === 'Enter') {
                // Synthetic pass-through after resolve so invoice Enter navigation can run.
                if (wrap._masterEnterPass) {
                    wrap._masterEnterPass = false;
                    hideSuggestions(wrap);
                    return;
                }

                var typedEnter = String(search.value || '').trim();
                var currentOpt = selectedOption(select);
                var alreadyMatched = !!(
                    currentOpt
                    && currentOpt.value
                    && typedEnter
                    && optionLabel(currentOpt).toLowerCase() === typedEnter.toLowerCase()
                );
                var hasSuggestions = !!(wrap._masterFiltered && wrap._masterFiltered.length && list && !list.hidden);
                var idx = wrap._masterActiveIndex;
                var item = idx >= 0 && wrap._masterFiltered ? wrap._masterFiltered[idx] : null;

                // Empty field: let the invoice form handle Enter navigation / required checks.
                if (!typedEnter && !hasSuggestions) {
                    return;
                }

                // Value already selected and matches the search text: close list and let
                // the invoice form move focus to the next field (do not stopPropagation).
                if (alreadyMatched && (!item || !item.__create)) {
                    hideSuggestions(wrap);
                    return;
                }

                e.preventDefault();
                e.stopPropagation();

                var prevValue = String(select.value || '');
                var continueEnterNavigation = function () {
                    wrap._masterEnterPass = true;
                    window.setTimeout(function () {
                        search.dispatchEvent(new KeyboardEvent('keydown', {
                            key: 'Enter',
                            code: 'Enter',
                            keyCode: 13,
                            which: 13,
                            bubbles: true,
                            cancelable: true,
                        }));
                    }, 0);
                };

                var pending;
                if (item && item.__create) {
                    pending = resolveInput(wrap, { forceCreate: true, fromSuggestionIndex: idx });
                } else if (item && item.value) {
                    applySelection(wrap, item);
                    pending = Promise.resolve();
                } else {
                    pending = resolveInput(wrap, { preferMatch: true });
                }

                Promise.resolve(pending).then(function () {
                    var selected = selectedOption(select);
                    if (!selected || !selected.value) {
                        return;
                    }
                    var nextValue = String(select.value || '');
                    // Line rows already advance on select 'change' when the value changes.
                    if (select.closest('.invoice-line-row') && nextValue !== prevValue) {
                        return;
                    }
                    continueEnterNavigation();
                });
            }
        });

        search.addEventListener('blur', function () {
            window.setTimeout(function () {
                if (wrap._masterIgnoreBlur) {
                    wrap._masterIgnoreBlur = false;
                    return;
                }
                resolveInput(wrap, { preferMatch: true, allowCreate: false });
            }, 150);
        });

        list.addEventListener('mousedown', function (e) {
            var li = e.target.closest('.invoice-master-suggestion');
            if (!li) {
                return;
            }
            e.preventDefault();
            wrap._masterIgnoreBlur = true;
            if (li.dataset.create === '1') {
                resolveInput(wrap, { forceCreate: true });
                return;
            }
            var index = Number(li.dataset.index);
            if (!isNaN(index) && wrap._masterFiltered && wrap._masterFiltered[index]) {
                applySelection(wrap, wrap._masterFiltered[index]);
            }
        });
    }

    function bindAll(root) {
        root = root || document;
        root.querySelectorAll('.invoice-master-combobox').forEach(bindWrap);
    }

    global.PharmacyInvoiceMasterCombobox = {
        bindAll: bindAll,
        bindWrap: bindWrap,
        syncSearchFromSelect: syncSearchFromSelect,
        syncRow: function (row) {
            if (!row) {
                return;
            }
            row.querySelectorAll('.invoice-master-combobox').forEach(syncSearchFromSelect);
        },
        ensureOption: ensureOption,
        propagateOption: propagateOption,
    };
})(window);
