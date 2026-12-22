/**
 * Typeahead + inline create/edit for invoice master selects (customer-name style).
 * Wrap a <select> in .invoice-master-combobox with data-create-url / data-edit-url.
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

    /**
     * A-wise match only: full name starts with query, or any word token starts with query.
     * Tokens split on non-alphanumeric so "ADONIS VER" matches "ver", but "ADAM&EVE" does
     * not match "v" (contains-anywhere matching is intentionally not used).
     */
    function nameTokens(name) {
        return String(name || '').toLowerCase().match(/[a-z0-9]+/g) || [];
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
        // Word-prefix only — never substring "contains" (ADAM&EVE must not match "v").
        return nameTokens(name).some(function (word) {
            return word.indexOf(query) === 0;
        });
    }

    function selectedOption(select) {
        if (!select || select.selectedIndex < 0) {
            return null;
        }
        return select.options[select.selectedIndex] || null;
    }

    function filterOptions(select, query, listAllWhenEmpty) {
        query = String(query || '').trim();
        if (!select) {
            return [];
        }
        if (!query) {
            if (!listAllWhenEmpty) {
                return [];
            }
            var all = [];
            Array.prototype.forEach.call(select.options, function (opt) {
                if (!opt.value) {
                    return;
                }
                if (optionLabel(opt)) {
                    all.push(opt);
                }
            });
            return all.slice(0, 100);
        }
        var starts = [];
        var wordStarts = [];
        var q = query.toLowerCase();
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.value) {
                return;
            }
            var name = optionLabel(opt);
            if (!name) {
                return;
            }
            var lower = name.toLowerCase();
            // Prefix of full name first (A-wise), then prefix of a word token — never "contains".
            if (lower.indexOf(q) === 0) {
                starts.push(opt);
            } else if (nameTokens(name).some(function (word) {
                return word.indexOf(q) === 0;
            })) {
                wordStarts.push(opt);
            }
        });
        return starts.concat(wordStarts).slice(0, 50);
    }

    /** First real master option in an A-wise list (skip Create / Rename rows). */
    function firstSelectableMatch(items) {
        if (!items || !items.length) {
            return null;
        }
        for (var i = 0; i < items.length; i += 1) {
            var item = items[i];
            if (item && item.value && !item.__create && !item.__edit) {
                return item;
            }
        }
        return null;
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

    /**
     * Classes that identify a line master. `js-line-required` is a validation marker,
     * not a master identity — treating it as one clones a new medicine into every
     * required line field (potency / company / pack / group).
     */
    var LINE_MASTER_CLASSES = [
        'js-line-medicine',
        'js-line-potency',
        'js-line-company',
        'js-line-packing',
        'js-line-group',
        'js-line-rack',
    ];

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
        var snapshot = wrap.querySelector('.js-master-name-snapshot');
        if (!select || !search) {
            return;
        }
        // Never overwrite while the user is typing a filter query.
        if (document.activeElement === search) {
            return;
        }
        var opt = selectedOption(select);
        if (opt && opt.value) {
            search.value = optionLabel(opt);
            if (snapshot) {
                snapshot.value = search.value;
            }
        } else {
            // Keep orphaned labels when the master FK was cleared after a delete.
            // Do not wipe an in-progress A-wise filter query still sitting in the input.
            var typed = String(search.value || '').trim();
            var kept = snapshot ? String(snapshot.value || '').trim() : '';
            if (!typed) {
                search.value = kept;
            }
        }
    }

    function getSuggestionsList(wrap) {
        if (!wrap) {
            return null;
        }
        if (wrap._masterSuggestionsList && document.documentElement.contains(wrap._masterSuggestionsList)) {
            return wrap._masterSuggestionsList;
        }
        var list = wrap.querySelector('.invoice-master-suggestions');
        if (list) {
            wrap._masterSuggestionsList = list;
        }
        return list;
    }

    function clearSuggestionPlacement(list) {
        if (!list) {
            return;
        }
        list.classList.remove('is-fixed-placement');
        list.style.top = '';
        list.style.left = '';
        list.style.width = '';
        list.style.maxHeight = '';
        list.style.right = '';
        list.style.minWidth = '';
    }

    function restoreSuggestionsList(wrap, list) {
        if (!wrap || !list) {
            return;
        }
        // Return the portaled list to the combobox so markup stays self-contained when closed.
        if (list.parentNode !== wrap) {
            wrap.appendChild(list);
        }
    }

    function placeSuggestions(wrap) {
        var list = getSuggestionsList(wrap);
        var search = wrap && wrap.querySelector('.js-master-combobox-search');
        if (!list || !search || list.hidden) {
            return;
        }
        var keepInWrap = wrap && wrap._masterKeepInWrap;
        var rect = search.getBoundingClientRect();
        var viewportPad = 8;
        var gap = 2;
        var spaceBelow = Math.max(0, window.innerHeight - rect.bottom - viewportPad);
        var spaceAbove = Math.max(0, rect.top - viewportPad);
        // Prefer below the input; only flip up when there is clearly more room above.
        var openUp = spaceBelow < 120 && spaceAbove > spaceBelow;
        // Never pull the panel up into the input — shrink height to the available space instead.
        var maxPanel = 280;
        var preferred = openUp
            ? Math.min(maxPanel, Math.max(96, spaceAbove))
            : Math.min(maxPanel, Math.max(96, spaceBelow || maxPanel));
        var top = openUp
            ? Math.max(viewportPad, rect.top - preferred - gap)
            : rect.bottom + gap;
        var width = Math.max(rect.width, 220);
        var left = Math.min(
            Math.max(viewportPad, rect.left),
            Math.max(viewportPad, window.innerWidth - width - viewportPad)
        );

        if (!keepInWrap) {
            // Portal to <body> so header-table stacking (Doctor row, etc.) cannot paint through the list.
            if (list.parentNode !== document.body) {
                document.body.appendChild(list);
            }
        }

        list.classList.add('is-fixed-placement');
        list.style.top = Math.round(top) + 'px';
        list.style.left = Math.round(left) + 'px';
        list.style.width = Math.round(width) + 'px';
        list.style.minWidth = Math.round(width) + 'px';
        list.style.maxHeight = Math.round(preferred) + 'px';
        list.style.right = 'auto';
    }

    function hideSuggestions(wrap) {
        var list = getSuggestionsList(wrap);
        var search = wrap && wrap.querySelector('.js-master-combobox-search');
        if (!list) {
            return;
        }
        clearSuggestionPlacement(list);
        list.hidden = true;
        list.innerHTML = '';
        if (wrap && !wrap._masterKeepInWrap) {
            restoreSuggestionsList(wrap, list);
        }
        wrap._masterFiltered = [];
        wrap._masterActiveIndex = -1;
        if (search) {
            search.setAttribute('aria-expanded', 'false');
        }
    }

    function updateActiveSuggestion(wrap) {
        var list = getSuggestionsList(wrap);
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
        var list = getSuggestionsList(wrap);
        var search = wrap.querySelector('.js-master-combobox-search');
        if (!select || !list || !search) {
            return;
        }
        var typed = String(query || '').trim();
        var listAllOnFocus = wrap.getAttribute('data-list-all-on-focus') === '1';
        var canCreate = !!(wrap.getAttribute('data-create-url') || '');
        if (!typed && !listAllOnFocus) {
            hideSuggestions(wrap);
            return;
        }
        var filtered = filterOptions(select, typed, listAllOnFocus && !typed);
        list.innerHTML = '';
        wrap._masterFiltered = [];

        if (!filtered.length) {
            var empty = document.createElement('li');
            empty.setAttribute('role', 'option');
            if (canCreate && typed) {
                empty.className = 'invoice-master-suggestion is-create';
                empty.textContent = 'Create "' + typed + '"';
                empty.dataset.create = '1';
                wrap._masterFiltered = [{ __create: true, name: typed }];
            } else {
                empty.className = 'invoice-master-suggestion';
                empty.textContent = typed ? 'No matches' : 'No suppliers';
                empty.dataset.create = '0';
                wrap._masterFiltered = [];
            }
            list.appendChild(empty);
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
            if (typed && !hasExact) {
                var selected = selectedOption(select);
                var canEdit = !!(wrap.getAttribute('data-edit-url') || '')
                    && selected
                    && selected.value
                    && optionLabel(selected).toLowerCase() !== typed.toLowerCase();
                if (canEdit) {
                    var editLi = document.createElement('li');
                    editLi.className = 'invoice-master-suggestion is-create';
                    editLi.setAttribute('role', 'option');
                    editLi.textContent = 'Rename to "' + typed + '"';
                    editLi.dataset.edit = '1';
                    editLi.dataset.index = String(wrap._masterFiltered.length);
                    list.appendChild(editLi);
                    wrap._masterFiltered.push({ __edit: true, name: typed, id: selected.value });
                }
                if (canCreate) {
                    var createLi = document.createElement('li');
                    createLi.className = 'invoice-master-suggestion is-create';
                    createLi.setAttribute('role', 'option');
                    createLi.textContent = 'Create "' + typed + '"';
                    createLi.dataset.create = '1';
                    createLi.dataset.index = String(wrap._masterFiltered.length);
                    list.appendChild(createLi);
                    wrap._masterFiltered.push({ __create: true, name: typed });
                }
            }
        }
        wrap._masterActiveIndex = wrap._masterFiltered.length ? 0 : -1;
        updateActiveSuggestion(wrap);
        list.hidden = false;
        search.setAttribute('aria-expanded', 'true');
        placeSuggestions(wrap);
        // Ignore clicks for a beat after open — re-clicking the field often lands on the
        // first suggestion and would advance focus to the next cell.
        armSuggestionClickGuard(list);
    }

    function armSuggestionClickGuard(list) {
        if (!list) {
            return;
        }
        var token = (list._suggestionGuardToken || 0) + 1;
        list._suggestionGuardToken = token;
        list.style.pointerEvents = 'none';
        window.setTimeout(function () {
            if (list._suggestionGuardToken === token) {
                list.style.pointerEvents = '';
            }
        }, 320);
    }

    // Grid rows that walk Enter / picks to the next cell: invoice lines and
    // purchase-order draft lines (both tag their cells with data-field).
    function isLineField(select) {
        return !!select.closest('.invoice-line-row, tr.po-manual-draft-line');
    }

    function scheduleLineAdvance(select) {
        if (!select || !String(select.value || '').trim()) {
            return;
        }
        var inLine = isLineField(select);
        var isDoctor = select.id === 'invoice-doctor' || select.name === 'pharmacy_doctor_id';
        // Line masters + Doctor header: notify the form to move focus after pick.
        if (!inLine && !isDoctor) {
            return;
        }
        var wrap = select.closest('.invoice-master-combobox');
        // Suppress blur resolver while we move — otherwise it refocuses the previous
        // field and the caret visibly blinks backward.
        if (wrap) {
            wrap._masterIgnoreBlur = true;
            wrap._masterAdvanceGen = (wrap._masterAdvanceGen || 0) + 1;
        }
        var gen = wrap ? wrap._masterAdvanceGen : 0;
        // Move focus in the same turn (no 30ms gap) so the purple focus ring does not
        // linger on the previous cell.
        select.dispatchEvent(new CustomEvent('invoice-master-advance', { bubbles: true }));
        window.setTimeout(function () {
            if (wrap && wrap._masterAdvanceGen === gen) {
                wrap._masterIgnoreBlur = false;
            }
        }, 250);
    }

    function applySelection(wrap, opt, options) {
        options = options || {};
        var select = wrap.querySelector('select');
        var search = wrap.querySelector('.js-master-combobox-search');
        var snapshot = wrap.querySelector('.js-master-name-snapshot');
        if (!select) {
            return;
        }
        var previousValue = String(select.value || '');
        var nextValue = opt && opt.value ? String(opt.value) : '';
        var valueChanged = previousValue !== nextValue;
        if (!opt || !opt.value) {
            select.value = '';
            if (search) {
                search.value = '';
            }
            if (snapshot) {
                snapshot.value = '';
            }
        } else {
            select.value = nextValue;
            if (search) {
                search.value = optionLabel(opt);
            }
            if (snapshot) {
                snapshot.value = optionLabel(opt);
            }
        }
        hideSuggestions(wrap);
        if (valueChanged && typeof select.dispatchEvent === 'function') {
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        // After picking a line master (click or Enter), move to the next field once.
        // Skip advance when the value did not change (e.g. re-clicking the same suggestion),
        // so the caret/focus stays for editing instead of jumping away.
        if (options.advance === true && opt && opt.value && valueChanged) {
            scheduleLineAdvance(select);
        }
        // Do not call search.focus() here — that pulls the caret back to the previous
        // field when a blur/resolve races with next-field navigation.
    }

    function parseJsonResponse(res) {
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
    }

    function notifyMastersChanged() {
        try {
            localStorage.setItem('pharmacy-masters-rev', String(Date.now()));
            if (typeof BroadcastChannel !== 'undefined') {
                new BroadcastChannel('pharmacy-masters').postMessage({
                    type: 'masters-changed',
                    at: Date.now(),
                });
            }
        } catch (e) {}
    }

    var masterOptionsFetchByUrl = {};
    var masterOptionsFetchedAtByUrl = {};

    function itemExtraAttrs(item) {
        var extra = null;
        if (!item) {
            return extra;
        }
        if (item.address != null) {
            extra = extra || {};
            extra['data-address'] = item.address || '';
        }
        if (item.pharmacy_group_id != null && item.pharmacy_group_id !== '') {
            extra = extra || {};
            extra['data-group-id'] = String(item.pharmacy_group_id);
        }
        return extra;
    }

    function applyItemsToSelect(select, items) {
        if (!select) {
            return;
        }
        var selected = select.value;
        var blank = document.createElement('option');
        blank.value = '';
        blank.textContent = '—';
        select.innerHTML = '';
        select.appendChild(blank);
        (items || []).forEach(function (item) {
            if (!item || item.id == null) {
                return;
            }
            ensureOption(select, item.id, item.name, itemExtraAttrs(item));
        });
        if (selected) {
            select.value = String(selected);
        }
    }

    function wrapsForOptionsUrl(url) {
        var wraps = [];
        document.querySelectorAll('.invoice-master-combobox[data-options-url]').forEach(function (wrap) {
            if (wrap.getAttribute('data-options-url') === url) {
                wraps.push(wrap);
            }
        });
        var tpl = document.getElementById('invoice-line-row-tpl');
        if (tpl) {
            tpl.querySelectorAll('.invoice-master-combobox[data-options-url]').forEach(function (wrap) {
                if (wrap.getAttribute('data-options-url') === url) {
                    wraps.push(wrap);
                }
            });
        }
        return wraps;
    }

    function refreshOptionsFromUrl(wrap, force) {
        var url = wrap ? wrap.getAttribute('data-options-url') : '';
        if (!wrap || !url) {
            return Promise.resolve();
        }
        var now = Date.now();
        if (!force && masterOptionsFetchedAtByUrl[url] && (now - masterOptionsFetchedAtByUrl[url]) < 3000) {
            return Promise.resolve();
        }
        if (masterOptionsFetchByUrl[url]) {
            return masterOptionsFetchByUrl[url];
        }
        masterOptionsFetchByUrl[url] = fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(parseJsonResponse)
            .then(function (body) {
                var items = body && Array.isArray(body.items) ? body.items : [];
                var fetchedAt = Date.now();
                masterOptionsFetchedAtByUrl[url] = fetchedAt;
                wrapsForOptionsUrl(url).forEach(function (targetWrap) {
                    applyItemsToSelect(targetWrap.querySelector('select'), items);
                    targetWrap._masterOptionsFetchedAt = fetchedAt;
                    syncSearchFromSelect(targetWrap);
                });
                return items;
            })
            .catch(function () {
                return null;
            })
            .finally(function () {
                delete masterOptionsFetchByUrl[url];
            });
        return masterOptionsFetchByUrl[url];
    }

    function refreshAllOptions(force) {
        var seen = {};
        document.querySelectorAll('.invoice-master-combobox[data-options-url]').forEach(function (wrap) {
            var url = wrap.getAttribute('data-options-url') || '';
            if (!url || seen[url]) {
                return;
            }
            seen[url] = true;
            refreshOptionsFromUrl(wrap, force !== false);
        });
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
            .then(parseJsonResponse)
            .then(function (body) {
                notifyMastersChanged();
                return body;
            })
            .finally(function () {
                wrap.classList.remove('is-creating');
            });
    }

    function updateRecord(wrap, id, name) {
        var tpl = wrap.getAttribute('data-edit-url') || '';
        var select = wrap.querySelector('select');
        var form = select ? select.closest('form') : null;
        name = String(name || '').trim();
        id = String(id || '').trim();
        if (!tpl || !id || !name) {
            return Promise.reject(new Error('Name is required.'));
        }
        var url = tpl.replace('__ID__', encodeURIComponent(id));
        wrap.classList.add('is-creating');
        return fetch(url, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(form),
            },
            body: JSON.stringify({ name: name }),
        })
            .then(parseJsonResponse)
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

        var advanceOpts = { advance: options.advance === true };
        var current = selectedOption(select);
        if (current && current.value && optionLabel(current).toLowerCase() === typed.toLowerCase()) {
            hideSuggestions(wrap);
            if (advanceOpts.advance) {
                if (
                    select.classList.contains('js-line-medicine')
                    && typeof wrap._onMedicineArrowDown === 'function'
                    && wrap._onMedicineArrowDown({
                        preventDefault: function () {},
                        stopPropagation: function () {},
                    })
                ) {
                    return finish();
                }
                scheduleLineAdvance(select);
            }
            return finish();
        }

        if (options.fromSuggestionIndex != null && wrap._masterFiltered && wrap._masterFiltered[options.fromSuggestionIndex]) {
            var picked = wrap._masterFiltered[options.fromSuggestionIndex];
            if (picked && picked.__create) {
                typed = picked.name || typed;
                options.forceCreate = true;
            } else if (picked && picked.__edit) {
                typed = picked.name || typed;
                options.forceEdit = true;
                options.editId = picked.id;
            } else if (picked && picked.value) {
                applySelection(wrap, picked, advanceOpts);
                return finish();
            }
        }

        var lowered = typed.toLowerCase();
        var exact = null;
        // Same A-wise order as the suggestion list: name starts-with, then word starts-with.
        var prefixMatches = filterOptions(select, typed);
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.value) {
                return;
            }
            if (optionLabel(opt).toLowerCase() === lowered) {
                exact = opt;
            }
        });

        if (!options.forceCreate) {
            if (exact) {
                applySelection(wrap, exact, advanceOpts);
                return finish();
            }
            if (options.allowCreate === false) {
                // Blur / Tab: commit the highlighted or top A-wise row. Never auto-create.
                var blurPick = null;
                var blurActiveIdx = wrap._masterActiveIndex;
                var blurActive = (blurActiveIdx >= 0 && wrap._masterFiltered)
                    ? wrap._masterFiltered[blurActiveIdx]
                    : null;
                if (blurActive && blurActive.value && !blurActive.__create && !blurActive.__edit) {
                    blurPick = blurActive;
                } else {
                    blurPick = firstSelectableMatch(wrap._masterFiltered) || firstSelectableMatch(prefixMatches);
                }
                if (blurPick) {
                    applySelection(wrap, blurPick, advanceOpts);
                } else if (current && current.value) {
                    search.value = optionLabel(current);
                }
                hideSuggestions(wrap);
                return finish();
            }
            // Enter / explicit preferMatch: commit unique or highlighted/top A-wise hit
            // so leaving the field (Enter advances) actually keeps the filtered value.
            if (options.preferMatch !== false && prefixMatches.length >= 1) {
                var enterActiveIdx = wrap._masterActiveIndex;
                var enterActive = (enterActiveIdx >= 0 && wrap._masterFiltered)
                    ? wrap._masterFiltered[enterActiveIdx]
                    : null;
                var enterPick = null;
                if (enterActive && enterActive.value && !enterActive.__create && !enterActive.__edit) {
                    enterPick = enterActive;
                } else {
                    enterPick = firstSelectableMatch(wrap._masterFiltered) || firstSelectableMatch(prefixMatches);
                }
                if (enterPick) {
                    applySelection(wrap, enterPick, advanceOpts);
                    return finish();
                }
            }
            if (prefixMatches.length > 0) {
                renderSuggestions(wrap, typed);
                return finish();
            }
        }

        var selectClass = '';
        Array.prototype.forEach.call(select.classList, function (cls) {
            if (selectClass === '' && (cls === 'js-invoice-supplier' || LINE_MASTER_CLASSES.indexOf(cls) !== -1)) {
                selectClass = cls;
            }
        });

        var savePromise;
        if (options.forceEdit) {
            var editId = options.editId || (current && current.value);
            savePromise = updateRecord(wrap, editId, typed);
        } else {
            savePromise = createRecord(wrap, typed);
        }

        return savePromise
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
                applySelection(wrap, opt, advanceOpts);
            })
            .catch(function (err) {
                window.alert(err && err.message ? err.message : 'Could not save.');
            })
            .finally(function () {
                wrap._masterResolveBusy = false;
            });
    }

    function bindWrap(wrap, keepSuggestionsInWrap) {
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
        var list = getSuggestionsList(wrap);
        if (!select || !search || !list) {
            return;
        }
        wrap._masterSuggestionsList = list;
        if (keepSuggestionsInWrap) {
            wrap._masterKeepInWrap = true;
        }

        syncSearchFromSelect(wrap);

        select.addEventListener('change', function () {
            syncSearchFromSelect(wrap);
        });

        search.addEventListener('input', function () {
            var typed = String(search.value || '').trim();
            var current = selectedOption(select);
            var currentLabel = current && current.value ? optionLabel(current) : '';
            var snapshot = wrap.querySelector('.js-master-name-snapshot');

            if (!typed) {
                if (select.value !== '') {
                    select.value = '';
                    if (snapshot) {
                        snapshot.value = '';
                    }
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
            } else if (currentLabel && typed.toLowerCase() !== currentLabel.toLowerCase()) {
                // User edited the visible text away from the committed selection.
                // Clear the underlying value so required checks/navigation cannot pass stale data.
                select.value = '';
                if (snapshot) {
                    snapshot.value = '';
                }
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            renderSuggestions(wrap, search.value);
        });

        search.addEventListener('focus', function () {
            // Type-to-open masters (e.g. Responsible) stay quiet until the user types,
            // so focus arriving from Enter/Tab does not pop the option list.
            if (wrap.getAttribute('data-open-on-type-only') === '1') {
                refreshOptionsFromUrl(wrap, false);
                return;
            }
            var show = function () {
                // The options fetch is async: do not re-open the list after the user
                // has already tabbed/clicked away from the field.
                if (document.activeElement !== search) {
                    return;
                }
                // The caret/ArrowDown already opened the list synchronously; this late
                // fetch must not hide it again (first caret click used to open then close).
                if (list && !list.hidden) {
                    return;
                }
                var typed = String(search.value || '').trim();
                var currentOpt = selectedOption(select);
                var currentLabel = currentOpt && currentOpt.value ? optionLabel(currentOpt) : '';
                // Selection-only field: focusing a field that already shows its picked value
                // (e.g. the options fetch resolving just after Enter) must not re-open it.
                // But when the caret/ArrowDown already opened the list, this late async
                // fetch must not close it again (that made the first caret click a no-op).
                if (
                    wrap.getAttribute('data-select-only') === '1'
                    && typed
                    && currentLabel
                    && typed.toLowerCase() === currentLabel.toLowerCase()
                ) {
                    if (list.hidden) {
                        hideSuggestions(wrap);
                    }
                    return;
                }
                if (typed || wrap.getAttribute('data-list-all-on-focus') === '1') {
                    renderSuggestions(wrap, search.value);
                } else {
                    hideSuggestions(wrap);
                }
            };
            refreshOptionsFromUrl(wrap, false).then(show).catch(show);
        });

        search.addEventListener('keydown', function (e) {
            if (e.key === ' ') {
                // Typed a multi-word product ("ars iod") and changed your mind: Space
                // closes the list, drops the product from the line and keeps the caret
                // in the Product field. A single-word name still gets its space.
                var spaceListOpen = !list.hidden && !!wrap._masterFiltered && wrap._masterFiltered.length > 0;
                var spaceTyped = String(search.value || '');
                if (spaceListOpen && spaceTyped.indexOf(' ') !== -1 && select.classList.contains('js-line-medicine')) {
                    e.preventDefault();
                    hideSuggestions(wrap);
                    search.value = '';
                    if (select.value !== '') {
                        select.value = '';
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    syncSearchFromSelect(wrap);
                    search.focus();
                    return;
                }
            }
            if (e.key === 'ArrowDown') {
                // While the suggestion list is showing, the arrow keys belong to that list,
                // otherwise typing a letter and pressing Down never reaches the match.
                var hasOpenList = !list.hidden && !!wrap._masterFiltered && wrap._masterFiltered.length > 0;
                if (
                    !hasOpenList
                    && select.classList.contains('js-line-medicine')
                    && typeof wrap._onMedicineArrowDown === 'function'
                ) {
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
            if (
                e.key === 'Tab'
                && !e.shiftKey
                && wrap.getAttribute('data-select-only') === '1'
            ) {
                // Selection-only fields never commit typed text: close and let Tab move on.
                hideSuggestions(wrap);
                return;
            }
            if (e.key === 'Enter' || (e.key === 'Tab' && !e.shiftKey)) {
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
                var inLine = isLineField(select);

                // Empty field: clear any stale committed value, then let the invoice form
                // handle Enter/Tab navigation / required checks.
                if (!typedEnter) {
                    var snapshot = wrap.querySelector('.js-master-name-snapshot');
                    if (select.value !== '' || (snapshot && String(snapshot.value || '').trim() !== '')) {
                        applySelection(wrap, null, { advance: false });
                    } else {
                        hideSuggestions(wrap);
                    }
                    wrap._masterIgnoreBlur = true;
                    window.setTimeout(function () {
                        wrap._masterIgnoreBlur = false;
                    }, 220);
                    return;
                }

                // Already selected: Product Search mode opens the wizard; otherwise advance.
                if (alreadyMatched && (!item || (!item.__create && !item.__edit))) {
                    hideSuggestions(wrap);
                    if (
                        select.classList.contains('js-line-medicine')
                        && typeof wrap._onMedicineArrowDown === 'function'
                        && wrap._onMedicineArrowDown(e)
                    ) {
                        return;
                    }
                    var isDoctor = select.id === 'invoice-doctor' || select.name === 'pharmacy_doctor_id';
                    if (inLine || isDoctor) {
                        e.preventDefault();
                        e.stopPropagation();
                        scheduleLineAdvance(select);
                    }
                    return;
                }

                e.preventDefault();
                e.stopPropagation();

                if (item && item.__edit) {
                    resolveInput(wrap, { forceEdit: true, editId: item.id, fromSuggestionIndex: idx, advance: true });
                } else if (item && item.__create) {
                    resolveInput(wrap, { forceCreate: true, fromSuggestionIndex: idx, advance: true });
                } else if (item && item.value) {
                    // Product Search on: pick medicine then open the product search wizard.
                    var openProductSearchAfterPick = select.classList.contains('js-line-medicine')
                        && typeof wrap._onMedicineArrowDown === 'function'
                        && (
                            typeof wrap._isMedicineProductSearchEnabled !== 'function'
                            || wrap._isMedicineProductSearchEnabled()
                        );
                    applySelection(wrap, item, { advance: !openProductSearchAfterPick });
                    if (openProductSearchAfterPick) {
                        wrap._onMedicineArrowDown(e);
                    }
                } else {
                    resolveInput(wrap, { preferMatch: true, advance: true });
                }
            }
        });

        search.addEventListener('blur', function () {
            // Selection-only fields: close the list and keep the last picked value.
            // Typed text is never auto-committed on blur.
            if (wrap.getAttribute('data-select-only') === '1') {
                hideSuggestions(wrap);
                var pickedOpt = selectedOption(select);
                search.value = pickedOpt && pickedOpt.value ? optionLabel(pickedOpt) : '';
                return;
            }
            // Capture A-wise state immediately — the delay can clear the list
            // or wipe the query via syncSearchFromSelect before resolve runs.
            var pendingTyped = String(search.value || '').trim();
            var pendingActive = wrap._masterActiveIndex;
            var pendingFiltered = (wrap._masterFiltered || []).slice();
            var listWasOpen = !!(list && !list.hidden);
            var blurGen = wrap._masterAdvanceGen || 0;
            window.setTimeout(function () {
                // Navigation away (Enter/Tab/pick): do not clear the ignore flag here —
                // scheduleLineAdvance owns that, and clearing early causes caret blink-back.
                if (wrap._masterIgnoreBlur || (wrap._masterAdvanceGen || 0) !== blurGen) {
                    return;
                }
                // Focus briefly left the field (e.g. suggestion mousedown / OS chrome).
                // Keep filtering if focus returned or the user is still mid-query.
                if (document.activeElement === search) {
                    return;
                }
                // If focus already moved to another invoice field, only sync quietly —
                // never focus() this search again.
                if (pendingTyped && !String(search.value || '').trim()) {
                    search.value = pendingTyped;
                }
                if (pendingTyped && (!wrap._masterFiltered || !wrap._masterFiltered.length)) {
                    wrap._masterFiltered = pendingFiltered.length
                        ? pendingFiltered
                        : filterOptions(select, pendingTyped);
                    wrap._masterActiveIndex = pendingActive >= 0
                        ? pendingActive
                        : (wrap._masterFiltered.length ? 0 : -1);
                }
                var selectedLabel = '';
                var opt = selectedOption(select);
                if (opt && opt.value) {
                    selectedLabel = optionLabel(opt);
                }
                // While filtering with an open list and a query that is not yet the
                // selected label, do not auto-commit — that steals focus mid-type.
                // Opt-in masters (data-close-on-blur) instead close the list on blur.
                // If focus has already moved to another field, close the list and
                // commit the best A-wise match (no auto-create) so typed values are
                // not lost when the user tabs/enters out of the field.
                var focusLeftWrap = !wrap.contains(document.activeElement)
                    && document.activeElement !== search;
                if (
                    wrap.getAttribute('data-close-on-blur') !== '1'
                    && listWasOpen
                    && pendingTyped
                    && pendingTyped !== selectedLabel
                    && !focusLeftWrap
                ) {
                    return;
                }
                if (focusLeftWrap && list) {
                    hideSuggestions(wrap);
                }
                resolveInput(wrap, { preferMatch: true, allowCreate: false, advance: false });
            }, 150);
        });

        list.addEventListener('mousedown', function (e) {
            var li = e.target.closest('.invoice-master-suggestion');
            if (!li) {
                return;
            }
            e.preventDefault();
            wrap._masterIgnoreBlur = true;
            if (li.dataset.edit === '1') {
                var editIdx = Number(li.dataset.index);
                resolveInput(wrap, { forceEdit: true, fromSuggestionIndex: editIdx, advance: true });
                return;
            }
            if (li.dataset.create === '1') {
                resolveInput(wrap, { forceCreate: true, fromSuggestionIndex: Number(li.dataset.index), advance: true });
                return;
            }
            var index = Number(li.dataset.index);
            if (!isNaN(index) && wrap._masterFiltered && wrap._masterFiltered[index]) {
                var picked = wrap._masterFiltered[index];
                var current = selectedOption(select);
                var same = !!(current && current.value && picked && String(picked.value) === String(current.value));
                applySelection(wrap, picked, { advance: !same });
                if (same) {
                    window.setTimeout(function () {
                        search.focus();
                        if (typeof search.setSelectionRange === 'function') {
                            var len = String(search.value || '').length;
                            search.setSelectionRange(len, len);
                        }
                    }, 0);
                }
            }
        });

        // Keep caret when the user re-clicks the same search box (don't let blur/advance steal focus).
        search.addEventListener('mousedown', function () {
            wrap._masterIgnoreBlur = true;
            window.setTimeout(function () {
                wrap._masterIgnoreBlur = false;
            }, 200);
        });
    }

    function bindAll(root, keepSuggestionsInWrap) {
        root = root || document;
        root.querySelectorAll('.invoice-master-combobox').forEach(function (w) {
            bindWrap(w, keepSuggestionsInWrap);
        });
    }

    function repositionOpenSuggestions() {
        document.querySelectorAll('.invoice-master-combobox').forEach(function (wrap) {
            var list = getSuggestionsList(wrap);
            if (list && !list.hidden) {
                placeSuggestions(wrap);
            }
        });
    }

    function closeAllOpenSuggestions() {
        document.querySelectorAll('.invoice-master-combobox').forEach(function (wrap) {
            var list = getSuggestionsList(wrap);
            if (list && !list.hidden) {
                hideSuggestions(wrap);
            }
        });
    }

    if (!global.__pharmacyMasterComboboxPlacementBound) {
        global.__pharmacyMasterComboboxPlacementBound = true;
        window.addEventListener('resize', repositionOpenSuggestions);
        window.addEventListener('scroll', repositionOpenSuggestions, true);
    }

    global.PharmacyInvoiceMasterCombobox = {
        bindAll: bindAll,
        bindWrap: bindWrap,
        syncSearchFromSelect: syncSearchFromSelect,
        placeSuggestions: placeSuggestions,
        closeAllOpenSuggestions: closeAllOpenSuggestions,
        filterOptions: filterOptions,
        nameMatchesQuery: nameMatchesQuery,
        syncRow: function (row) {
            if (!row) {
                return;
            }
            row.querySelectorAll('.invoice-master-combobox').forEach(syncSearchFromSelect);
        },
        ensureOption: ensureOption,
        propagateOption: propagateOption,
        refreshOptionsFromUrl: refreshOptionsFromUrl,
        refreshAllOptions: refreshAllOptions,
    };
})(window);
