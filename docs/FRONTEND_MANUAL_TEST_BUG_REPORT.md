# Pharmacy Frontend — Manual UI Test Cases & Bug Report

| Field | Value |
|-------|-------|
| Sheet style | Same columns as Google Sheet `04/11/2026-homeo` |
| Focus | **Frontend / UI only** (layout, navigation, forms, browser UX) |
| Tester | `admin@homeo.local` |
| App | `http://127.0.0.1:8000` (homeo-laravel) |
| Report time | 2026-11-05 ~13:10 Asia/Kolkata |
| Method | Authenticated HTML crawl of 25 key screens + Blade/layout review + FTC frontend rows |

**Status key:** Pass = UI Expected met · Fail = UX/UI defect · N/A = not applicable for that screen

---

## Summary

| Status | Count |
|--------|------:|
| Pass | 22 |
| Fail | 6 |
| **Total rows** | **28** |

| Severity | Open Fail count |
|----------|----------------:|
| P0 | 0 |
| P1 | 4 |
| P2 | 2 |

Backend suite after recent fixes: **396 passed / 0 failed** (separate from this UI report).

---

## Test case sheet

| Test Case ID | Module | Form / Submenu | Preconditions | Test Data | Test Steps | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|---|---|
| FT-001 | Home | Dashboard | User logged in. | Menu: Home | 1. Open `/home`.<br>2. Confirm layout/header/nav render. | Dashboard loads; no PHP error banner. | WORKING — HTTP 200; page renders. | Pass |
| FT-002 | ON PROJECT MODULE | Top navigation | User logged in on any page. | Click Home / Invoices / Master menu links | 1. Open any pharmacy page.<br>2. Click several top-nav links (single click, no Ctrl).<br>3. Observe tabs. | Same-tab navigation (or documented new-tab only for Print). | **Fail** — JS forces `target="_blank"` on every `.pharmacy-nav nav a`. Many tabs open. | Fail |
| FT-003 | ON PROJECT MODULE | Tab close warning | User on Home or list page (no dirty form). | Close browser tab | 1. Open Home.<br>2. Close the tab (without editing a form).<br>3. Observe browser dialog. | No “Leave site?” on clean Home/list; warn only on dirty invoice forms. | **Fail** — global `beforeunload` always arms; closing Home still prompts. | Fail |
| FT-004 | Invoices | Customer Invoice Create/Edit | User logged in; draft CI. | Open create → edit | 1. Invoices → Customer Invoice → New.<br>2. Confirm Back control.<br>3. Confirm line grid / Search Stock UI. | Back to list; form usable; hotkeys mentioned. | WORKING — Back present; Search Stock/F3 UI present. | Pass |
| FT-005 | Invoices | Quotation Create/Edit | User logged in. | Open quotation edit | 1. Invoices → Quotation → New/Edit.<br>2. Look for Back button next to status pills. | Back button returns to Quotations list (same as CI). | **Fail** — Blade hides Back when `$isQuotationForm` (`@if (! $isQuotationForm)`). | Fail |
| FT-006 | Invoices | Credit Note form | User logged in. | Open CN edit | 1. Open Credit Note.<br>2. Check Customer combobox.<br>3. Check Responsible placeholder.<br>4. Check Back. | Customer party UI; Responsible filter-only; Back works. | WORKING — Back present; Responsible “Type to filter…”. | Pass |
| FT-007 | Invoices | Debit Note form | User logged in. | Open DN edit | 1. Open Debit Note.<br>2. Check Supplier combobox list-all-on-focus.<br>3. Check Back. | Supplier UI; Back works. | WORKING — supplier combobox + Back. | Pass |
| FT-008 | Invoices | Packing Slip form | User logged in. | Open packing create | 1. Open Packing Slip.<br>2. Responsible field.<br>3. Back. | Filter-only Responsible (by design); Back works. | WORKING — filter-only Responsible; Back present. | Pass |
| FT-009 | Invoices | Holding / B2B forms | User logged in. | Open Holding + B2B create | 1. Open each form.<br>2. Confirm Back + line UI. | Forms load with Back. | WORKING. | Pass |
| FT-010 | Supplier Invoices | SI Create/Edit | User logged in. | Open SI create | 1. Supplier Invoice → New.<br>2. Confirm Back + MFG/EXP month-year fields. | Back + editable bill UI. | WORKING — Back + MFG UI present. | Pass |
| FT-011 | Supplier Invoices | SI List tabs | User logged in. | Unpaid / Paid / Cancelled | 1. Open list filters.<br>2. Confirm table renders. | Lists load. | WORKING. | Pass |
| FT-012 | Stock Entry | Stock List | User logged in. | `/stock/entries` | 1. Open Stock.<br>2. Scan table/filters. | List loads; no fatal UI error. | WORKING. | Pass |
| FT-013 | Payments | Customer Payments | User logged in. | Open payments list | 1. Open Customer Payments.<br>2. Confirm tree/actions UI. | List loads. | WORKING. | Pass |
| FT-014 | Payments | Cheque Details | User logged in. | Open cheques | 1. Open Cheque Details.<br>2. Confirm branch field accepts mixed case visually. | Branch not force-uppercased in UI. | WORKING after ForceUppercase skip (branch/IFSC). | Pass |
| FT-015 | Master | Product/Medicine Create | User logged in. | Name with spaces | 1. Master → Product/Medicine → New.<br>2. Confirm Back.<br>3. Confirm no Pharmacy Group / Classification fields.<br>4. Enter ` arnica ` → Save. | Back present; Group/Classification removed; name saves trimmed UPPERCASE. | WORKING — Back present; Group/Classification gone; name save fixed. | Pass |
| FT-016 | Master | Potency / Packing / Company forms | User logged in. | Open each create | 1. Open Potency, Packing, Company New.<br>2. Confirm Back. | Each form has Back to list. | WORKING — Back present on crawled masters. | Pass |
| FT-017 | Master | Responsible / Users Create | User logged in. | Open create | 1. Open Responsible New.<br>2. Open Users New.<br>3. Confirm Back. | Back returns to list. | WORKING — Back added/verified. | Pass |
| FT-018 | Master | Customer / Supplier / Doctor Create | User logged in. | Open create forms | 1. Open each.<br>2. Confirm Back + main fields. | Forms load with Back. | WORKING. | Pass |
| FT-019 | Reports | Expense Types list | User logged in. | Open expense types | 1. Open Expense Types.<br>2. Confirm list + New. | List loads (Back N/A on list). | WORKING — list OK. | Pass |
| FT-020 | Reports | Sales Report | User logged in. | Open sales report | 1. Open Sales Report.<br>2. Confirm page. | Report UI loads. | WORKING. | Pass |
| FT-021 | ON PROJECT MODULE | F12 / shortcut new docs | User logged in on invoice screen | Press F12 (or UI shortcut) for new CI / packing / holding | 1. From invoice UI trigger new-doc shortcut.<br>2. Observe window. | Prefer same tab or single controlled popup. | **Fail** — layout JS `window.open(..., '_blank')` for CI/packing/holding create. | Fail |
| FT-022 | Invoices | Invoice line accessibility | CI edit open | Tab through line inputs | 1. Open CI edit with lines.<br>2. Count visible `<label>` vs inputs.<br>3. Use screen-reader / tab order roughly. | Inputs associated with labels or `aria-label`. | **Fail** — header-cell UX; many inputs, few `<label>`s (crawl: few_labels_vs_inputs). | Fail |
| FT-023 | Master | Packing save flash | User logged in; Packing New | Name `10ML` | 1. Enter name.<br>2. Save.<br>3. Read flash. | Flash text **Packing Created.** | **Fail** — flash is `Packing created.` (case / copy mismatch vs FTC-176). | Fail |
| FT-024 | Master | All master forms save feel | User logged in | Save Medicine/Potency/Packing | 1. Save a master record.<br>2. Time perceived wait. | Snappy save (&lt;1s typical). | WORKING — SQL pager; deferred fonts/FA; Saving… on submit. MasterSavePerformanceTest Pass. | Pass |
| FT-025 | ON PROJECT MODULE | CAPS on name fields | User logged in | Type name on Medicine / Expense Type | 1. Type mixed-case name.<br>2. Blur/save.<br>3. Check stored/display. | Names UPPERCASE; emails lowercase. | WORKING — ForceUppercase + email skip. | Pass |
| FT-026 | Invoices | Quotation MFG field UI | Quotation edit | Type MFG `1/12/2022` | 1. Enter MFG.<br>2. Save.<br>3. Reload field. | Accepts day/month/year; shows MM/YYYY. | WORKING — backend accepts; month-year input present. | Pass |
| FT-027 | Home | Viewport meta | Any page | View source / mobile width | 1. Check `<meta name="viewport">`.<br>2. Narrow browser. | Viewport meta present. | WORKING — present in pharmacy layout. | Pass |
| FT-028 | Invoices | Paid invoice readonly UI | Paid CI if available | Open paid invoice | 1. Open paid CI.<br>2. Confirm `is-paid-readonly` / disabled controls. | Paid bills not freely editable. | WORKING — `data-paid-readonly` / class present on form. | Pass |

---

## Fail rows only (frontend bug report)

| Test Case ID | Severity | Module | Form / Submenu | Expected Result | Actual Result | Status | Suggested fix |
|---|---|---|---|---|---|---|---|
| FT-002 | P1 | ON PROJECT MODULE | Top navigation | Same-tab nav by default | Every nav link forced `target="_blank"` in `layouts/pharmacy.blade.php` | Fail | Remove global `_blank` assignment; keep only for Print / explicit “Open in new tab”. |
| FT-003 | P1 | ON PROJECT MODULE | Tab close warning | Warn only on dirty forms | Global `beforeunload` on all pharmacy pages including Home | Fail | Bind `beforeunload` only when invoice form is dirty / unpaid draft. |
| FT-005 | P1 | Invoices | Quotation | Back button like CI | Back omitted for quotations in Blade | Fail | Remove `@if (! $isQuotationForm)` around Back; link to `quotations.index`. |
| FT-021 | P1 | ON PROJECT MODULE | F12 / shortcut new docs | Controlled navigation | `window.open(..., '_blank')` for CI / packing / holding create | Fail | Prefer `location.assign` or one reusable tab policy. |
| FT-022 | P2 | Invoices | Line grid a11y | Labels / aria on inputs | Few labels vs many inputs on CI/SI forms | Fail | Add `aria-label` on line inputs (Medicine, Qty, MRP, …) matching column headers. |
| FT-023 | P2 | Master | Packing flash | Exact copy `Packing Created.` | `Packing created.` | Fail | Change flash string in `PackingController@store`. |
---

## Closed / working on frontend (do not re-file)

| Item | Result |
|------|--------|
| Medicine Back button | Present |
| Medicine Group/Classification removed from UI | Present (gone) |
| Medicine name trim/save | Fixed (backend + UI CAPS) |
| CN/DN/Packing Back | Present |
| Responsible filter-only on CN/Packing | By design |
| Cheque branch casing in UI | Fixed (skip ForceUppercase) |
| Quotation MFG field accepts `1/12/2022` | Fixed |
| Viewport meta | Present |

---

## Page smoke (frontend load)

All of: Home, SI list/create, CI/Holding/B2B/Packing/CN/DN/Quotation creates, Stock, Payments, Cheques, Medicine/Potency/Packing/Customer/Supplier/Doctor/Responsible/Users create, Expense Types, Sales Report → **HTTP 200**, no Whoops/undefined-variable in HTML.

---

## Recommended UI fix order

1. **FT-005** Quotation Back (small Blade change)  
2. **FT-002 / FT-021** Stop forcing `_blank` on all nav + shortcuts  
3. **FT-003** Scope `beforeunload` to dirty forms only  
4. **FT-023** Packing flash copy  
5. **FT-022** Line `aria-label`s  
6. ~~FT-024 Master save perf~~ (fixed)

---

## Related docs

- `docs/MANUAL_USER_PAGE_TEST_REPORT.md` — full page smoke + functional cases  
- `docs/FTC_SHEET_BUG_LIST.md` — original Google Sheet frontend rows  
- `docs/ODOO_CATALOG_LARAVEL_BUG_LIST.md` — catalog parity  

*Import tip: copy the sheet table into Google Sheets / Excel.*
