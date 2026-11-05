# Pharmacy Full Project Test Cases (sheet) — detailed bug list

**Source:** Google Sheet *Pharmacy Full Project Test Cases* (Master / Product / Potency / Packing rows visible 2026-11-05)  
**Target app:** `homeo-laravel`  
**Document date:** 2026-11-05 (Asia/Calcutta)

Format matches `docs/ODOO_CATALOG_LARAVEL_BUG_LIST.md`.

| Kind | Meaning |
|------|---------|
| Missing feature | Expected UI/behavior not present |
| Wrong behavior | Feature exists but result differs from Expected |
| Performance | Slow / lag vs acceptable UX |
| Requirement | Standing product rule (e.g. CAPS) still marked Not fixed on sheet |
| Failing test | Sheet Status = Fail |

**Note:** Several rows show Status **Pass** but Bug Fixed Status **Not fixed**, or Actual Result describes a failure. Those are treated as open bugs below.

---

## Summary counts

| Severity | Count | Focus |
|----------|------:|-------|
| P0 | 1 | Medicine name not saved (FTC-001) |
| P1 | 3 | Save lag, remove Group/Classification, Packing menu Fail |
| P2 | 4 | CAPS requirement tracking, Back buttons, Packing success message |
| **Total** | **8** | From visible sheet rows only |

---

## P0

### BUG-FTC-001 — Medicine name is not saved (trim / uniqueness case)

| Field | Detail |
|-------|--------|
| Severity | P0 |
| Kind | Wrong behavior |
| Catalog | FTC-001 |
| Area | Master → Product/Medicine |
| Sheet Status | Pass (contradicts Actual) |
| Bug Fixed Status | Not fixed |
| Preconditions | User logged in; Master → Product/Medicine → New |
| Test Data | ` Arnica ` (leading/trailing spaces); then `ARNICA` |
| Expected | Spaces trimmed; first save as `Arnica` (or normalized name); second save of case-variant rejected as duplicate |
| Actual | **THE MEDICINE NAME IS NOT SAVED** |
| Suggested fix | On store/update: `trim` name; normalize uniqueness case-insensitively; persist trimmed value; return clear validation error on duplicate |

---

## P1

### BUG-FTC-PERF-001 — Master form save is slow (3–4 seconds)

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Performance |
| Catalog | (sheet precondition / note row; linked to Master forms) |
| Area | Master → Medicine / Potency / Packing (and “each form”) |
| Sheet Status | Pass |
| Bug Fixed Status | Not fixed |
| Preconditions | — |
| Test Data | Save any master record |
| Expected | Save completes without noticeable multi-second delay |
| Actual | **THERE IS A SLOW (3–4 SEC) WHEN SAVING EACH DATA ON EACH FORM LIKE MEDICINE/PRODUCT, POTENCY, PACKING** |
| Suggested fix | Profile store/update (N+1, redirects, sync jobs); cache master lists; avoid full-page round-trips where possible |

### BUG-FTC-002 — Pharmacy Group and Classification still on Medicine UI

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Wrong behavior / UI requirement |
| Catalog | FTC-002 |
| Area | Master → Product/Medicine |
| Sheet Status | Pass |
| Bug Fixed Status | Not fixed |
| Preconditions | User logged in; open Medicine form |
| Test Data | — |
| Expected | **REMOVE Pharmacy Group, Classification FROM THE UI** |
| Actual | Fields still present (requirement not applied) |
| Suggested fix | Hide/remove Pharmacy Group and Classification from medicine create/edit views (and stop requiring them on save if unused) |

### BUG-FTC-174 — Packing menu / access Fail

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Failing test |
| Catalog | FTC-174 |
| Area | Master → Packing |
| Sheet Status | **Fail** |
| Bug Fixed Status | (blank) |
| Preconditions | User logged in as Pharmacy Manager / User |
| Test Data | — |
| Test Steps | Master → Packing |
| Expected | Packing menu opens tree/form without error; visible to Pharmacy Manager and Pharmacy User |
| Actual | Sheet marks Fail (row notes menu opens for Pharmacy Manager — confirm Pharmacy User access / tree-form parity) |
| Suggested fix | Verify Packing route/menu ACL for Pharmacy User; fix visibility or sheet criteria if Manager-only was intentional |

---

## P2

### BUG-FTC-CAPS-001 — “ADD CAPS ON EVERY MODULE” still Not fixed

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Requirement |
| Catalog | (sheet note row: ADD CAPS ON EVERY MODULE) |
| Area | Global / All modules |
| Sheet Status | Pass |
| Bug Fixed Status | Not fixed |
| Expected | Caps / ForceUppercase on every module (emails excluded — stay lowercase) |
| Actual | Sheet still tracks as Not fixed; email must remain small letters while other text uppercases |
| Suggested fix | Keep ForceUppercase for normal fields; force email/`*_email` to lowercase (middleware + JS). Re-test sheet row and mark fixed when QA confirms |

### BUG-FTC-000 — Back button missing on Product/Medicine

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Missing feature |
| Catalog | FTC-000 |
| Area | Master → Product/Medicine |
| Sheet Status | Pass |
| Bug Fixed Status | Not fixed |
| Expected | **ADD BACK BUTTON** on Product/Medicine form |
| Actual | Back button not present / not fixed per sheet |
| Suggested fix | Add Back control to medicine form header (same pattern as other master forms) |

### BUG-FTC-BACK-POTENCY — Back button missing on Potency

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Missing feature |
| Catalog | (Potency row — ADD BACK BUTTON) |
| Area | Master → Potency |
| Sheet Status | Pass |
| Bug Fixed Status | Not fixed |
| Expected | Back button on Potency form |
| Actual | Not fixed per sheet |
| Suggested fix | Add Back control on Potency create/edit |

### BUG-FTC-176 — Packing create success message incomplete

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Wrong behavior |
| Catalog | FTC-176 |
| Area | Master → Packing |
| Sheet Status | Pass |
| Bug Fixed Status | Not fixed |
| Preconditions | Packing form open |
| Test Data | Name = `10ML` |
| Test Steps | Enter name → Save |
| Expected | Data saved; flash **Packing Created.** |
| Actual | Data saved; message incomplete — missing **Packing Created.** |
| Suggested fix | Set store redirect flash to exact copy `Packing Created.` (and align update message if required) |

---

## Related sheet notes (not separate bugs)

| Sheet note | Treatment |
|------------|-----------|
| New Tab for Potency/Product (row near top) | Track with navigation UX if still open; same “Not fixed” pattern |
| Status Pass + Bug Fixed Status Not fixed | Prefer Actual Result / Bug Fixed Status over Status when they conflict |

---

## Recommended fix order

1. **P0:** BUG-FTC-001 — medicine save / trim / uniqueness  
2. **P1:** BUG-FTC-PERF-001 (save lag), BUG-FTC-002 (remove Group/Classification), BUG-FTC-174 (Packing Fail)  
3. **P2:** CAPS+email (BUG-FTC-CAPS-001), Back buttons (BUG-FTC-000 / potency), Packing flash (BUG-FTC-176)

---

## Related docs

- `docs/ODOO_CATALOG_LARAVEL_BUG_LIST.md` — Odoo automated catalog parity bugs  
- `docs/MIGRATION_PARITY.md` — Laravel migration checklist  
