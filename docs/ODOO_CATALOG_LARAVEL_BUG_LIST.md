# Odoo pharmacy_mgmnt catalog → Laravel detailed bug list

**Source catalog:** Pharmacy Management module `17.0.1.0.635` · DB `Homeo_09_07_2026` · commit `0b6b778` · 2026-07-22 · tags=`/pharmacy_mgmnt`  
**Odoo automated result:** 82/82 passed  
**Target app:** `homeo-laravel` (Laravel 11)  
**Document date:** 2026-11-05 (Asia/Calcutta)

This document expands the parity cross-check into a concrete bug register. It distinguishes:

| Kind | Meaning |
|------|---------|
| Missing feature | Catalog behavior not implemented in Laravel |
| Wrong behavior | Implemented, but differs from catalog / Odoo |
| Missing test | Behavior looks OK; no Feature test proves it |
| Failing test | Current Laravel Feature suite failure (may be product bug or test drift) |

---

## Verdict

**Partial parity — not a 1:1 pass of the Odoo 82 cases.**

- Strong: credit limit, GST tax report Excel, invoice history, sales report, SI stock sync, SI totals, supplier QR, CI/SI/HOLD/STOCK/PAY/RPT UI areas.
- Credit note stock (product decision 2026-11-05): sales return **removes** qty from the linked `entry_stocks` batch on draft save (same allocate/resync path as CI). Odoo-style “create dedicated return stock” (TC-AUTO-006–009) is **not** the Laravel target — see Closed P0 below.
- Other P1 gaps: Stock Load supplier filter, Create Order duplicate grouping, SI group-discount rules, GST PLUS math, PO→SI load, Flutter `mfd_date` 500, quotation MFG parse.

Catalog files (`COMPLETE_TEST_CASES.md`, `QA_MANUAL_TEST_CASES.md`, XLSX/CSV) are **not** in this repo; they live with the Odoo `pharmacy_mgmnt` docs. Laravel tracks migration intent in `docs/MIGRATION_PARITY.md`.

---

## Summary counts

| Severity | Count | Focus |
|----------|------:|-------|
| P0 | 0 open | CN return-stock create path closed (deduct-on-save) |
| P1 | 11 | Purchase order, SI discount, GST PLUS, PO→SI, Flutter, quotation MFG |
| P2 | 13 | Flags, CGST store math, security, ForceUppercase / suite noise |
| **Total** | **24 open** | Real defects/gaps only (3 CN P0 closed) |

| Kind | Count |
|------|------:|
| Missing feature | 9 |
| Wrong behavior | 8 |
| Failing test | 9 |
| Missing test only (noted, not filed as bugs) | see “Not bugs” |

Latest local Laravel run (context): **380 passed, 10 failed**, ~32s.

---

## P0 — Credit note return stock (CLOSED — product decision)

**Decision (2026-11-05 Asia/Calcutta):** Credit Note = sales return to customer. Returned product qty is **removed** from the linked pharmacy stock batch on draft save via `allocateStockForInvoice` / `resyncStockAllocations`. Cancel restores qty. Laravel does **not** create a separate Odoo-style return `entry.stock` row.

| Bug | Catalog | Status |
|-----|---------|--------|
| BUG-001 create return EntryStock | TC-AUTO-006/008 | Closed — won't implement; deduct source batch instead |
| BUG-002 grow return EntryStock | TC-AUTO-007 | Closed — N/A under deduct model |
| BUG-003 unlink return EntryStock | TC-AUTO-009 | Closed — rewrite/resync releases previous allocations |

Coverage: `CreditNoteFormTest::test_supplier_return_credit_note_save_removes_qty_from_stock`, `test_credit_note_medicine_line_without_stock_id_still_removes_qty`, `test_credit_note_rejects_return_line_when_no_stock_batch_exists`.

---

## P1 — Wrong behavior / missing feature

### BUG-004 — Stock Load ignores supplier filter

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Wrong behavior |
| Catalog | TC-AUTO-002 (also weakens TC-AUTO-001) |
| Area | Purchase / Create Order |
| Suite / method | `TestCreateOrder::test_stock_load_filters_by_supplier_only` |
| Expected | Stock Load only includes `entry.stock` received on posted supplier bills for the selected supplier. |
| Actual | `PurchaseOrderController::filteredStocks()` filters medicine / potency / company / group / packing / dates only — **never** supplier. Other suppliers’ batches can appear. |
| Evidence | `app/Http/Controllers/Pharmacy/PurchaseOrderController.php` (`filteredStocks`) |
| Suggested fix | Restrict load to stocks linked via posted SI lines for that supplier (join SI lines by `line_uid` / stock id). |

### BUG-005 — Create Order does not group duplicate product lines

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Missing feature / wrong behavior |
| Catalog | TC-AUTO-005 |
| Area | Purchase / Create Order |
| Suite / method | `TestCreateOrder::test_create_order_groups_duplicate_lines` |
| Expected | On Create Order, multiple stock rows with same medicine / pack / potency / company merge into one placed line with summed qty. |
| Actual | `store()` creates one `PurchaseOrderLine` per selected stock id / history line; no grouping key. |
| Evidence | `PurchaseOrderController.php` (order line create loop) |
| Suggested fix | Group by `(medicine, packing, potency, company)` when writing order lines; sum qtys. |

### BUG-007 — Supplier group discount has no persisted invoice rules / no auto-apply

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Missing feature |
| Catalog | TC-AUTO-062 (completeness of TC-AUTO-060) |
| Area | Supplier Group Discount |
| Suite / method | `TestSupplierGroupDiscount::test_group_discount_auto_applies_when_new_line_matches_rule` |
| Expected | Applying group discount upserts an invoice-scoped rule; later matching lines auto-get discount %. |
| Actual | UI is wired (`toggle-group-discount` → `supplier-invoices.group-discount`). `SupplierInvoiceService::applyGroupDiscount` only writes `discount_percent` on **current** lines with matching `group_id`. No `supplier_invoice_group_discounts` (or equivalent) table. New lines after apply do not inherit. |
| Evidence | `app/Services/Pharmacy/SupplierInvoiceService.php` (`applyGroupDiscount`); `SupplierInvoiceController::groupDiscount`; SI form group-discount panel |
| Suggested fix | Persist per-invoice discount rules (group / potency / packing) and apply on line create / onchange. |

### BUG-008 — Group discount matcher is group-only (no potency / packing)

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Missing feature |
| Catalog | TC-AUTO-060 |
| Area | Supplier Group Discount |
| Suite / method | `TestSupplierGroupDiscount::test_group_discount_applies_to_matching_line_on_current_invoice` |
| Expected | Wizard can filter by group and/or potency and/or packing with match scoring. |
| Actual | Form posts only `group_id` + `discount_percent`; service matches `group_id` equality only. |
| Evidence | SI form group-discount panel; `applyGroupDiscount` |
| Suggested fix | Extend UI + service to Odoo rule shape. |

### BUG-009 — SI line sets Group from product master alone

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Wrong behavior |
| Catalog | TC-AUTO-067 |
| Area | Supplier Group Discount / SI line onchange |
| Suite / method | `TestSupplierGroupDiscount::test_supplier_group_not_set_from_product_alone` |
| Expected | Product alone must not set group / HSN / tax; only full group-link combo or explicit manual group. |
| Actual | `applyMedicineMasterDefaults` copies `data-group-id` from the medicine option into the line group whenever present. |
| Evidence | `resources/views/pharmacy/supplier-invoices/form.blade.php` (`applyMedicineMasterDefaults`) |
| Suggested fix | Only set group via group-link match (medicine+potency+packing+company) or manual selection. |

### BUG-011 — GST PLUS totals diverge from Odoo

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Wrong behavior |
| Catalog | TC-AUTO-021 |
| Area | Customer Invoice Totals / GST Print |
| Suite / method | `TestCustomerInvoiceTotals::test_customer_tax_exclude_total_gst_plus` |
| Expected | MRP 1000 @ 5% GST PLUS → tax-exclude ≈ 952.38, tax ≈ 47.62, **total ≈ 1000** (`unit_p = mrp / (1 + tax)`). |
| Actual | Laravel treats PLUS as tax-exclusive add-on → base 1000, tax 50, **total 1050**. |
| Evidence | `app/Services/Pharmacy/GstCalculator.php`; `CustomerInvoiceService::recalculate`; CI form `lineTotals` JS |
| Suggested fix | Align PLUS with Odoo customer amount helper, or document intentional divergence and waive the catalog mapping. |

### BUG-012 — Stored invoice CGST / SGST can fail to sum to tax

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Wrong behavior |
| Catalog | TC-AUTO-026 / TC-AUTO-027 (CGST/SGST integrity) |
| Area | Customer Invoice Totals / GST Print |
| Expected | CGST + SGST = tax exactly. |
| Actual | Print HTML splits correctly (`sgst = tax - cgst`). Service stores **both** as `round(tax / 2)` → e.g. tax `0.05` → cgst=sgst=`0.03` → sum `0.06`. |
| Evidence | `CustomerInvoiceService.php` (cgst/sgst assign); `resources/views/pharmacy/customer-invoices/print.blade.php` |
| Suggested fix | Store `cgst = round(tax / 2)`, `sgst = tax - cgst` like print. |

### BUG-015 — PO → SI copy-lines intentionally unwired

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Missing feature (documented intentional / FTC-210) |
| Catalog | TC-AUTO-074, TC-AUTO-075 |
| Area | PO → Supplier Invoice |
| Suite / method | `TestSupplierPurchaseOrderLoad::test_purchase_order_onchange_keeps_invoice_lines`, `test_purchase_order_write_loads_invoice_lines` |
| Expected | Selecting/writing PO loads SI lines; onchange must not wipe existing lines. |
| Actual | SI form PO field is plain text. API `purchase-orders.copy-lines` exists but UI does not call it. Feature test asserts form does **not** wire PO copy. |
| Evidence | `resources/views/pharmacy/supplier-invoices/form.blade.php`; `tests/Feature/PurchaseOrderOptionsTest.php` (`test_supplier_invoice_form_does_not_wire_po_copy_lines`) |
| Suggested fix | Restore PO picker + safe load (replace lines only when empty / confirm), **or** formally waive TC-AUTO-074/075. |

### BUG-016 — Loading PO into SI does not create stock at load time

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Missing feature |
| Catalog | TC-AUTO-076 |
| Area | PO → Supplier Invoice |
| Suite / method | `TestSupplierPurchaseOrderLoad::test_purchase_order_load_creates_single_stock_entry` |
| Expected | Assigning a PO with a new batch creates one `entry.stock` for that batch at load time. |
| Actual | Stock is created on SI **post/pay** via `SupplierInvoiceService::postAndCreateStock`, not on PO reference. With PO UI unwired, load path does not exist. |
| Evidence | `SupplierInvoiceService` stock create on post |
| Suggested fix | When implementing PO load, create/link `EntryStock` per Odoo, **or** defer and accept post-only stock with a catalog waiver. |

### BUG-017 — GST entry does not auto-set B2B

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Wrong behavior / missing feature |
| Catalog | TC-AUTO-055 |
| Area | Customer / Supplier GST Flags |
| Suite / method | `TestPharmacyPartyGstFlags::test_gst_entry_sets_b2b_without_clearing_interstate` |
| Expected | Entering valid GSTIN sets B2B and does not clear interstate. |
| Actual | Controllers validate GST when B2B is checked; they do **not** auto-set `is_b2b` from GSTIN. Flags are independent checkboxes. |
| Evidence | Customer / supplier master save validation |
| Suggested fix | On valid `gst_no`, set `is_b2b=true`, `is_b2c=false`, leave `is_interstate` unchanged. |

### BUG-019 — No batch balance-due map helper

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Missing feature / missing test |
| Catalog | TC-AUTO-052 |
| Area | Customer Balance Performance |
| Suite / method | `TestPharmacyBalanceBatch::test_balance_due_map_matches_single_lookup` |
| Expected | `_get_pharmacy_balance_due_map(moves)` matches per-move lookup. |
| Actual | No batch map helper; balances read per invoice (`balance` / Flutter `balance_due`). Unpaid dues UI works; no performance-parity helper/test. |
| Evidence | No Laravel equivalent of Odoo balance-batch helper |
| Suggested fix | Add batched map used by payment / Flutter list endpoints if N+1 appears. |

### BUG-020 — Flutter `get_stock_list` 500 on `mfd_date`

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Wrong behavior |
| Catalog | TC-API / Flutter |
| Area | Flutter API |
| Suite / method | `FlutterApiTest::test_get_stock_list_returns_items` (**failing**) |
| Expected | `POST /api/flutter/get_stock_list` → 200 + items. |
| Actual | 500 `Call to a member function toDateString() on string` because `EntryStock` does not cast `mfd_date` to `date`, but `FlutterApiService::getStockList` calls `$row->mfd_date?->toDateString()`. |
| Evidence | `app/Services/.../FlutterApiService.php` (stock list); `app/Models/EntryStock.php` casts |
| Suggested fix | Add `'mfd_date' => 'date'` cast, or stringify safely. |

### BUG-021 — No pharmacy role / permission matrix

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Missing feature |
| Catalog | TC-SEC (manual suite) |
| Area | Security |
| Expected | Pharmacy Manager vs User access matrix (Odoo groups). |
| Actual | Session auth + staff password wizards; no pharmacy role/permission matrix. |
| Evidence | `docs/MIGRATION_PARITY.md` Phase 0 |
| Suggested fix | Introduce roles/policies matching Odoo groups if required for parity. |

### BUG-028 — Quotation MFG `1/12/2022` rejected

| Field | Detail |
|-------|--------|
| Severity | P1 |
| Kind | Wrong behavior |
| Catalog | Related to CI MM/YYYY work; surfaces in quotation save |
| Area | Quotation / MFG |
| Suite / method | `QuotationFormTest` quotation save (**failing**) |
| Expected | Save persists; redirect to edit. |
| Actual | Validation `lines.0.mfg format invalid` — `normalizeMonthYearString` does not parse `d/m/Y` (`1/12/2022` returned unchanged) then regex requires `MM/YYYY`. |
| Evidence | Quotation form test; month-year normalize on customer-invoice controller path |
| Suggested fix | Accept/normalize `d/m/Y` → `MM/YYYY` before validate. |

---

## P2 — Failing Laravel Feature tests (suite noise / ForceUppercase)

These are current test failures. Some are product bugs; some are test/contract drift after ForceUppercase or intentional UI filters.

### BUG-022 — Cheque branch forced uppercase

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Failing test / ForceUppercase side-effect |
| Catalog | — |
| Area | Payments |
| Test | `ChequePaymentSyncTest` |
| Expected | `branch` stays `'Town'`. |
| Actual | Stored `'TOWN'`. |
| Suggested fix | Skip cheque branch/IFSC casing in ForceUppercase, or assert uppercase. |

### BUG-023 — Payment cancel overwrites seeded `credit_used`

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Failing test |
| Catalog | — |
| Area | Customer Payments |
| Test | `CustomerPaymentPageTest` (tree confirm and cancel) |
| Expected | After cancel, `credit_used_amount = 2000`. |
| Actual | Becomes invoice-derived `1000` via `syncCreditCountersFromInvoices`. |
| Suggested fix | Align fixture with sync semantics, or preserve non-invoice used amount. |

### BUG-024 — Employee `work_email` uppercased

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Failing test / ForceUppercase |
| Catalog | — |
| Area | HR |
| Test | `EmployeeFormFieldsTest` |
| Expected | `work_email` / email stay lowercased. |
| Actual | `ADMIN1@EXAMPLE.COM` — ForceUppercase skips `email` but not `work_email`. |
| Suggested fix | Add `work_email` to ForceUppercase `SKIP_KEYS`. |

### BUG-025 — ExampleTest expects `/` → 200

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Failing test |
| Catalog | — |
| Area | Bootstrap |
| Test | `ExampleTest` |
| Expected | `GET /` → 200. |
| Actual | 302 to login. |
| Suggested fix | Authenticate in test, or assert redirect. |

### BUG-026 — Expense type name uppercased

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Failing test / ForceUppercase |
| Catalog | — |
| Area | Masters |
| Test | `ExpenseTypePageTest` |
| Expected | Name stored as submitted. |
| Actual | Stored uppercase (`TRAVEL …`). |
| Suggested fix | Assert uppercase, or skip master names from ForceUppercase. |

### BUG-029 — Responsible quick-store missing on packing form

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Failing test / product contract |
| Catalog | — |
| Area | Packing / Masters |
| Test | `ResponsiblePersonMasterTest` (invoice forms hide / packing) |
| Expected | Packing form includes `responsibles.quick-store` URL. |
| Actual | Packing omits `data-create-url` by design (`@unless` packing / credit note). |
| Suggested fix | Exclude packing from that assertion, or restore create URL. |

### BUG-030 — Responsible quick-store missing on credit note

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Failing test / product contract |
| Catalog | — |
| Area | Credit Note / Masters |
| Test | `ResponsiblePersonMasterTest` (credit note) |
| Expected | CN form has quick-store. |
| Actual | Intentionally filter-only. |
| Suggested fix | Exclude CN from that assertion, or restore create URL. |

### BUG-031 — Work timer status uppercased to `ENDED`

| Field | Detail |
|-------|--------|
| Severity | P2 |
| Kind | Failing test / ForceUppercase |
| Catalog | — |
| Area | Customer Invoice / Timer |
| Test | `WorkTimerEditSaveTest` |
| Expected | Session status `'ended'`. |
| Actual | `'ENDED'`. |
| Suggested fix | Skip timer status keys in ForceUppercase, or normalize case when reading. |

---

## Not bugs (do not treat as catalog defects)

| Catalog / note | Why not a bug |
|----------------|---------------|
| TC-AUTO-003 / 004 | Create Order → `order` and Purchase → `purchased` work (`PurchaseOrderCreateTest`). |
| TC-AUTO-020 | Payment wizard amount uses full customer total (matches Odoo GST-minus expectation). |
| TC-AUTO-061 | Group discount does not carry to new invoice — Laravel has no persisted rules (passes by absence). |
| TC-AUTO-063–066 | Manual group keep / name search / group-link auto-set appear OK — **missing Feature tests only**. |
| TC-AUTO-053 / 054 | Interstate kept with B2B/GST — no clear-on-save defect found. |
| TC-AUTO-019 / 022–025 / much of 026–027 | GST minus + draft balance covered; main remaining gaps are PLUS (BUG-011) and stored CGST math (BUG-012). |

---

## Suite scorecard (14 Odoo automated areas)

| Suite | Catalog tests | Laravel vs catalog | Primary bugs |
|-------|--------------:|--------------------|--------------|
| TestCreateOrder | 5 | Partial | BUG-004, BUG-005 |
| TestCreditNoteReturnStock | 4 | Covered (deduct model) | BUG-001–003 closed |
| TestCustomerCreditLimit | 9 | Covered | — |
| TestCustomerInvoiceTotals | 9 | Partial | BUG-011, BUG-012 |
| TestGstTaxReport | 18 | Covered | — |
| TestInvoiceHistory | 6 | Covered | — |
| TestPharmacyBalanceBatch | 1 | Partial | BUG-019 |
| TestPharmacyPartyGstFlags | 3 | Partial | BUG-017 |
| TestSalesReport | 4 | Covered | — |
| TestSupplierGroupDiscount | 8 | Missing / Partial | BUG-007, BUG-008, BUG-009 |
| TestSupplierInvoiceStockSync | 2 | Covered | — |
| TestSupplierInvoiceTotals | 4 | Covered | — |
| TestSupplierPurchaseOrderLoad | 3 | Partial | BUG-015, BUG-016 |
| TestSupplierQrCode | 6 | Covered | — |

---

## Manual / UI catalog groups

| Suite ID | Area | Laravel status | Notes |
|----------|------|----------------|-------|
| TC-INST | Installation & Access | Missing (automated) | Login assumed; no install Feature suite |
| TC-MASTER | Master Data | Covered | Medicines, groups, suppliers, doctors, discounts, racks |
| TC-SI | Supplier Invoice UI | Covered | Create / calc / pay / cancel / QR / open-search |
| TC-CI | Customer Invoice UI | Covered | Create / calc / stock / pay / verify / print / credit / hold |
| TC-HOLD | Holding / Packing / Quotation | Covered | Holding + packing + quotation suites; MFG parse = BUG-028 |
| TC-STOCK | Stock Entry / Transfer / Expiry | Covered | Entry / transfer / expiry; CN deducts linked batch on save |
| TC-PAY | Payments | Covered | Partner payments, FIFO, cheques, advance |
| TC-RPT | Reports & Dashboards | Covered | GST, sales, cashbook, e-way, unpaid dues |
| TC-API | Flutter / API | Partial | BUG-020; full Odoo `main.py` parity incomplete |
| TC-SEC | Security & Access | Partial | BUG-021 |

---

## Recommended fix order

1. **P1 product:** BUG-020 (Flutter 500), BUG-028 (quotation MFG), BUG-011 (GST PLUS), BUG-004 / BUG-005 (Create Order), BUG-009 / BUG-007 (SI group discount).
2. **P1 product decision:** BUG-015 / BUG-016 — restore PO→SI load **or** waive catalog cases.
3. **P2:** BUG-012 (stored CGST/SGST), BUG-017 (auto B2B), ForceUppercase suite failures (BUG-022–031), BUG-019 / BUG-021 if required for parity.

---

## Related docs

- `docs/MIGRATION_PARITY.md` — Laravel migration checklist vs Odoo `pharmacy_mgmnt`
- Interactive matrix canvas (Cursor): `odoo-catalog-laravel-parity.canvas.tsx` in the workspace canvases folder
