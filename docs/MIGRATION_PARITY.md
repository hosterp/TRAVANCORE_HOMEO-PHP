# HOMEO_17 → Laravel parity checklist

Reference Odoo module: `pharmacy_mgmnt` (v17.0.1.0.x).
Source test catalog: Complete Test Case Scenarios PDF.

## Phase 0 (bootstrap) ✓

- [x] Laravel + Docker + Boost
- [x] Login + session auth (`admin@homeo.local` / `password`, staff password `staff123`)
- [x] Home dashboard cards (13) + KPI service
- [x] Payment Book web + API
- [x] Sample customer invoice data

## Phase 1 — Master data ✓

- [x] Medicines, groups (tax 5/12/18), potency, packing, company, rack, stock locations
- [x] Customer & supplier discount masters
- [x] Supplier (GST validation), Customer (credit remaining)
- [x] Responsible person, bank details
- [x] Fiscal year / periods

## Phase 2 — Inventory ✓

- [x] `entry_stocks` + expiry color states
- [x] Stock search / expiry search / transfers

## Phase 3 — Supplier ✓

- [x] Supplier invoice + lines + QR download
- [x] Group discount + pay → stock in

## Phase 4 — Customer sales ✓

- [x] Customer invoice form + GST MINUS/PLUS
- [x] Credit limit validation
- [x] Holding / packing / quotation
- [x] Staff password verify + hold

## Phase 5 — Payments ✓

- [x] Partner payments FIFO allocation
- [x] Cheque entry post/clear

## Phase 6 — Reports ✓

- [x] GST tax report CSV export
- [x] Cashbook view/print

## Phase 7 — Flutter API (partial)

- [x] Login, payment book, stock, unpaid dues, cheques stubs
- [ ] Full parity with Odoo `controllers/main.py`

## How to run

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Login: `admin@homeo.local` / `password`
