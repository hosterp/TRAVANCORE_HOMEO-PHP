# Client Requirements — Remaining Issues After Fix Pass

| Field | Value |
|-------|-------|
| Report time | 2026-11-05 ~16:00 Asia/Kolkata |
| Branch | `cursor/client-bugs-remaining-571b` |
| Method | Code + feature tests after fix pass |

**Status key:** Pass = fixed this pass · Fail = still open · Partial = partly done

---

## Summary

| Status | Count |
|--------|------:|
| Pass (fixed this pass) | ~40+ |
| Fail / Partial remaining | ~5 |
| **Previously open** | **47** |

---

## Fixed this pass (was Fail/Partial)

| ID | Fix |
|----|-----|
| NF-CI-7d | CGST/SGST split without 0.01 drift (service + print) |
| NF-CI-7e | Item table grid borders removed |
| NF-CI-11 / H-8 / P-7 | Expense + amount on print (not on Credit Note) |
| NF-CI-13 / H-16 | EXPIRY column removed from print |
| NF-CI-14 / H-17 / P-14 / CN-13 | `moved_to_holding` → readonly + actions hidden |
| NF-H-1 / P-1 / CN-1 | Color & Status legend always shown |
| NF-H-4 / P-3 | Credit type button removed on Holding/Packing |
| NF-H-6 / P-5 / CN-5 / DN-9 | Print title Holding Invoice / Packing Slip / Credit Note / Debit Note; Arial font |
| NF-H-7 | Holding: Pay removed; F12 = Save + staff password |
| NF-H-9 | Holding Import → staff password wizard |
| NF-H-11 | Open holding bills readonly |
| NF-P-2 | Status renamed **Import from packing slip** |
| NF-P-6 | Packing F12 = Save then print (not hold popup) |
| NF-CN-2 | Status renamed **Move from credit note** |
| NF-CN-6 | Pay (F12) on Credit Note |
| NF-CN-7 | Expense fields removed from CN form |
| NF-CN-9 / CN-14 | Import to Invoice + staff password on CN |
| NF-DN-1…DN-8 | DN header/footer cleanup, Remark, focus, hide Hold Bill |
| NF-DN-10 | Print close navigates to matching create route (DN/CN/Holding/Packing) |
| NF-S-1 / S-3 | Expiry buckets 30–210 on Stock / Rack / Search |
| NF-S-2 | Purchase & Sales text+datalist + dd/mm/yyyy |
| NF-PAY-1 | Customer Payments customer/responsible text fields |

---

## Still open / partial

| Test Case ID | Module | Issue | Status | Notes |
|---|---|---|---|---|
| NF-P-8 | Packing Slip | Select Holding Invoice lookup | Partial | Packing + CI selects exist; Holding select still missing |
| NF-P-10 | Packing Slip | Import to invoice staff password | Partial | Holding/CN import password done; packing-specific import path may still be missing |
| NF-CN-8 | Credit Note | Select Hold Bill full Odoo-17 many2one | Partial | Text+datalist present; not full many2one UX |
| NF-H-6f / print font | Print | Exact client webm font match | Partial | Switched to Arial; may need tweak vs reference video |
| NF-CI-7d live R0044 | Print | Re-verify live bill R0044 in browser | Partial | Code/tests fixed; confirm on server bill |

---

## How to verify

```bash
php artisan test --compact --filter='HoldingInvoicePayModalTest|HoldingInvoiceImportTest|CustomerInvoiceHeaderActionsTest|PackingSlipFormUiTest|DebitNoteFormTest|CreditNoteFormTest|StockEntryPageTest|PurchaseSalesDetailsPageTest|PartnerPaymentFieldsTest'
```
