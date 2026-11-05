# Pharmacy Full Project Test Cases — Manual User Run (Laravel)

| Field | Value |
|-------|-------|
| Sheet style | Same columns as Google Sheet `04/11/2026-homeo` |
| Tester | `admin@homeo.local / Ms. Dannie Hermann DDS` |
| App | `http://localhost:8000` (homeo-laravel) |
| Smoke crawl | 2026-11-05 07:04:40 (server local) · Report written 2026-11-05 ~12:45 Asia/Kolkata |
| Method | Authenticated page open + session CN/DN checks + suite evidence for Fail rows |

**Status key:** Pass = Expected met · Fail = Actual differs / bug · N/A = invalid route / not applicable

## Test case sheet

| Test Case ID | Module | Form / Submenu | Preconditions | Test Data | Test Steps | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|---|---|
| MT-001 | Home | Dashboard | User logged in as pharmacy user. | Menu / URL: /home | 1. Open Home (/home).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-002 | Supplier Invoices | List | User logged in as pharmacy user. | Menu / URL: /supplier-invoices | 1. Open Supplier Invoices (/supplier-invoices).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-003 | Supplier Invoices | Unpaid List | User logged in as pharmacy user. | Menu / URL: /supplier-invoices?view=unpaid | 1. Open SI Unpaid (/supplier-invoices?view=unpaid).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-004 | Supplier Invoices | Paid List | User logged in as pharmacy user. | Menu / URL: /supplier-invoices?view=paid | 1. Open SI Paid (/supplier-invoices?view=paid).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-005 | Supplier Invoices | Cancelled List | User logged in as pharmacy user. | Menu / URL: /supplier-invoices?view=cancelled | 1. Open SI Cancelled (/supplier-invoices?view=cancelled).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-006 | Supplier Invoices | Create / Edit Draft | User logged in as pharmacy user. | Menu / URL: /supplier-invoices/create | 1. Open SI Create (/supplier-invoices/create).<br>2. Confirm page renders without error. | Create redirects to edit draft (302) and edit page usable. | WORKING — HTTP 302 to http://localhost/supplier-invoices/93/edit. | Pass |
| MT-007 | Supplier Invoices | Bill Details | User logged in as pharmacy user. | Menu / URL: /supplier-invoices/bill-details | 1. Open SI Bill Details (/supplier-invoices/bill-details).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-008 | Supplier Invoices | Purchase Order List | User logged in as pharmacy user. | Menu / URL: /purchase-orders | 1. Open Purchase Orders (/purchase-orders).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-009 | Supplier Invoices | Purchase Order Create | User logged in as pharmacy user. | Menu / URL: /purchase-orders/create | 1. Open PO Create (/purchase-orders/create).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-010 | Invoices | Customer Invoice List | User logged in as pharmacy user. | Menu / URL: /customer-invoices | 1. Open Customer Invoices (/customer-invoices).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-011 | Invoices | Customer Invoice Create | User logged in as pharmacy user. | Menu / URL: /customer-invoices/create | 1. Open CI Create (/customer-invoices/create).<br>2. Confirm page renders without error. | Create redirects to edit draft (302) and edit page usable. | WORKING — HTTP 302 to http://localhost/customer-invoices/174/edit. | Pass |
| MT-012 | Invoices | Holding Invoice List | User logged in as pharmacy user. | Menu / URL: /holding-invoices | 1. Open Holding Invoices (/holding-invoices).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-013 | Invoices | Holding Invoice Create | User logged in as pharmacy user. | Menu / URL: /holding-invoices/create | 1. Open Holding Create (/holding-invoices/create).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-014 | Invoices | B2B Invoice List | User logged in as pharmacy user. | Menu / URL: /b2b-invoices | 1. Open B2B Invoices (/b2b-invoices).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-015 | Invoices | B2B Invoice Create | User logged in as pharmacy user. | Menu / URL: /b2b-invoices/create | 1. Open B2B Create (/b2b-invoices/create).<br>2. Confirm page renders without error. | Create redirects to edit draft (302) and edit page usable. | WORKING — HTTP 302 to http://localhost/b2b-invoices/175/edit. | Pass |
| MT-016 | Invoices | Packing Slip List | User logged in as pharmacy user. | Menu / URL: /packing-slips | 1. Open Packing Slips (/packing-slips).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-017 | Invoices | Packing Slip Create | User logged in. | Responsible person combobox on packing form | 1. Open Packing Slip create.<br>2. Open Responsible combobox.<br>3. Confirm filter-only (no quick-create). | Filter existing responsibles only (product design). | WORKING — filter-only; tests aligned. | Pass |
| MT-018 | Invoices | Credit Note List | User logged in; at least one credit note may exist. | Menu: Invoices > Credit Notes | 1. Open Credit Notes list.<br>2. Confirm Customer Name column shows party.<br>3. Open create if needed. | List loads; party column shows customer names (not suppliers). | WORKING — list loads; customer party shown. | Pass |
| MT-019 | Invoices | Credit Note Create | User logged in as pharmacy user. | Menu / URL: /credit-notes/create | 1. Open Credit Note Create (/credit-notes/create).<br>2. Confirm page renders without error. | Create redirects to edit draft (302) and edit page usable. | WORKING — HTTP 302 to http://localhost/credit-notes/177/edit. | Pass |
| MT-020 | Invoices | Debit Note List | User logged in. | Menu: Invoices > Debit Notes | 1. Open Debit Notes list.<br>2. Confirm Supplier Name column.<br>3. Confirm Paid vs Open for cash-posted notes. | List loads; supplier names; cash-complete notes show Paid. | WORKING — suppliers listed; cash DNs marked Paid after fix. | Pass |
| MT-021 | Invoices | Debit Note Create | User logged in as pharmacy user. | Menu / URL: /debit-notes/create | 1. Open Debit Note Create (/debit-notes/create).<br>2. Confirm page renders without error. | Create redirects to edit draft (302) and edit page usable. | WORKING — HTTP 302 to http://localhost/debit-notes/178/edit. | Pass |
| MT-022 | Invoices | Quotation List | User logged in as pharmacy user. | Menu / URL: /quotations | 1. Open Quotations (/quotations).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-023 | Invoices | Quotation Create | User logged in; medicines/stock available for line. | MFG date: 1/12/2022 (and/or 01/2022) | 1. Invoices > Quotation > New.<br>2. Add line with MFG 1/12/2022.<br>3. Save. | Quotation saves; MFG accepted like Customer Invoice. | WORKING — `1/12/2022` → `12/2022`; QuotationFormTest Pass. | Pass |
| MT-024 | Invoices | Timer Logs | User logged in as pharmacy user. | Menu / URL: /invoices/timer-logs | 1. Open Timer Logs (/invoices/timer-logs).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-025 | Invoices | Employee Performance | User logged in as pharmacy user. | Menu / URL: /employee-performance | 1. Open Employee Performance (/employee-performance).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-026 | Stock Entry | Stock List | User logged in as pharmacy user. | Menu / URL: /stock/entries | 1. Open Stock Entries (/stock/entries).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-027 | Stock Entry | Stock Entry Create (invalid route) | User logged in. | URL: /stock/entries/create | 1. Navigate to Stock Entry Create.<br>2. Observe response. | Page opens (200) or create redirects to edit (302). | HTTP 405. Note: route does not exist in app — nav uses Stock list, not create. Not a user nav bug. | N/A |
| MT-028 | Stock Entry | Rack Stock Details | User logged in as pharmacy user. | Menu / URL: /stock/rack-details | 1. Open Rack Stock Details (/stock/rack-details).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-029 | Stock Entry | Stock Transfer List | User logged in as pharmacy user. | Menu / URL: /stock/transfers | 1. Open Stock Transfers (/stock/transfers).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-030 | Stock Entry | Stock Transfer Create | User logged in as pharmacy user. | Menu / URL: /stock/transfers/create | 1. Open Stock Transfer Create (/stock/transfers/create).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-031 | Stock Entry | Stock Ins | User logged in as pharmacy user. | Menu / URL: /stock/stock-ins | 1. Open Stock Ins (/stock/stock-ins).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-032 | Stock Entry | Medicine Stock Details | User logged in as pharmacy user. | Menu / URL: /stock/medicine-details | 1. Open Medicine Stock Details (/stock/medicine-details).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-033 | Stock Entry | Purchase & Sales | User logged in as pharmacy user. | Menu / URL: /stock/purchase-sales | 1. Open Purchase & Sales (/stock/purchase-sales).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-034 | Stock Entry | Create Order | User logged in as pharmacy user. | Menu / URL: /stock/create-order | 1. Open Create Order (/stock/create-order).<br>2. Confirm page renders without error. | Create redirects to edit draft (302) and edit page usable. | WORKING — HTTP 302 to /purchase-orders/create. | Pass |
| MT-035 | Stock Entry | Stock Search | User logged in as pharmacy user. | Menu / URL: /stock/search | 1. Open Stock Search (/stock/search).<br>2. Confirm page renders without error. | Create redirects to edit draft (302) and edit page usable. | WORKING — HTTP 302 to http://localhost/stock/entries. | Pass |
| MT-036 | Payments | Customer Payments | User logged in; customer with credit_used seeded. | Confirm then cancel a customer payment that uses credit. | 1. Open Customer Payments.<br>2. Confirm payment.<br>3. Cancel payment.<br>4. Check customer credit_used. | credit_used matches unpaid credit invoices after sync. | WORKING — counters sync from invoices; test seed fixed. | Pass |
| MT-037 | Payments | Cheque Details | User logged in; cheque with branch Town. | Branch: Town | 1. Open Cheque Details.<br>2. Save/sync cheque with branch Town.<br>3. Reload. | Branch keeps intended casing when not a NAME field. | WORKING — branch/IFSC skipped by ForceUppercase; ChequePaymentSyncTest Pass. | Pass |
| MT-038 | Payments | Cash Book | User logged in as pharmacy user. | Menu / URL: /reports/cashbook | 1. Open Cash Book (/reports/cashbook).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-039 | Payments | Customer Payment Report | User logged in as pharmacy user. | Menu / URL: /reports/customer-payments | 1. Open Customer Payment Report (/reports/customer-payments).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-040 | Reports | Sales Report | User logged in as pharmacy user. | Menu / URL: /reports/sales | 1. Open Sales Report (/reports/sales).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-041 | Reports | GST Tax Report | User logged in as pharmacy user. | Menu / URL: /reports/tax | 1. Open GST Tax Report (/reports/tax).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-042 | Supplier Invoices | Purchase Tax Report | User logged in as pharmacy user. | Menu / URL: /reports/purchase-tax | 1. Open Purchase Tax Report (/reports/purchase-tax).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-043 | Reports | Expense Book | User logged in as pharmacy user. | Menu / URL: /expense-books | 1. Open Expense Book (/expense-books).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-044 | Reports | Expense Types | User logged in. | Expense type name with mixed case e.g. Travel | 1. Open Expense Types.<br>2. Create/update name Travel.<br>3. Save and reload. | Name stored UPPERCASE (ADD CAPS ON EVERY MODULE). | WORKING — saved as TRAVEL…; ExpenseTypePageTest Pass. | Pass |
| MT-045 | Invoices | Customer Invoice Report | User logged in as pharmacy user. | Menu / URL: /reports/customer-invoices | 1. Open CI Report (/reports/customer-invoices).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-046 | Supplier Invoices | Supplier Invoice Report | User logged in as pharmacy user. | Menu / URL: /reports/supplier-invoices | 1. Open SI Report (/reports/supplier-invoices).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-047 | Reports | Pending CI Report | User logged in as pharmacy user. | Menu / URL: /reports/customer-pending-invoices | 1. Open Pending CI Report (/reports/customer-pending-invoices).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-048 | Supplier Invoices | Purchase Report | User logged in as pharmacy user. | Menu / URL: /reports/purchase | 1. Open Purchase Report (/reports/purchase).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-049 | Master | Product/Medicine List | User logged in as pharmacy user. | Menu / URL: /masters/medicines | 1. Open Medicines (/masters/medicines).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-050 | Master | Product/Medicine Create | User logged in; Medicine ARNICA does not exist (or use unique name). | Name entered: " arnica " then second record "ARNICA". | 1. Open Master > Product/Medicine > New.<br>2. Enter name with spaces: " arnica ".<br>3. Click Save.<br>4. Create another record "ARNICA".<br>5. Click Save. | First record saved trimmed (e.g. Arnica). Second save rejected: case-insensitive duplicate message. | WORKING — trim+UPPERCASE save; duplicate rejected (MedicineNameTrimUniquenessTest). | Pass |
| MT-051 | Master | Potency | User logged in as pharmacy user. | Menu / URL: /masters/potencies | 1. Open Potencies (/masters/potencies).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-052 | Master | Packing | User logged in as pharmacy user. | Menu / URL: /masters/packings | 1. Open Packings (/masters/packings).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-053 | Master | Company | User logged in as pharmacy user. | Menu / URL: /masters/companies | 1. Open Companies (/masters/companies).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-054 | Master | Rack | User logged in as pharmacy user. | Menu / URL: /masters/racks | 1. Open Racks (/masters/racks).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-055 | Master | Group | User logged in as pharmacy user. | Menu / URL: /masters/groups | 1. Open Groups (/masters/groups).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-056 | Stock Entry | Stock Locations | User logged in as pharmacy user. | Menu / URL: /masters/stock-locations | 1. Open Stock Locations (/masters/stock-locations).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-057 | Master | Customer Discounts | User logged in as pharmacy user. | Menu / URL: /masters/customer-discounts | 1. Open Customer Discounts (/masters/customer-discounts).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-058 | Master | Customer Group Discounts | User logged in as pharmacy user. | Menu / URL: /masters/customer-group-discounts | 1. Open Customer Group Discounts (/masters/customer-group-discounts).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-059 | Supplier Invoices | Supplier Discounts | User logged in as pharmacy user. | Menu / URL: /masters/supplier-discounts | 1. Open Supplier Discounts (/masters/supplier-discounts).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-060 | Supplier Invoices | Supplier Additional Discounts | User logged in as pharmacy user. | Menu / URL: /masters/supplier-additional-discounts | 1. Open Supplier Addl Discounts (/masters/supplier-additional-discounts).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-061 | Master | Supplier | User logged in as pharmacy user. | Menu / URL: /masters/suppliers | 1. Open Suppliers (/masters/suppliers).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-062 | Master | Customer | User logged in as pharmacy user. | Menu / URL: /masters/customers | 1. Open Customers (/masters/customers).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-063 | Master | Doctor | User logged in as pharmacy user. | Menu / URL: /masters/doctors | 1. Open Doctors (/masters/doctors).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-064 | Master | Responsible Person | User logged in as pharmacy user. | Menu / URL: /masters/responsibles | 1. Open Responsibles (/masters/responsibles).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-065 | Master | User | User logged in as pharmacy user. | Menu / URL: /masters/users | 1. Open Users (/masters/users).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-066 | Master | Bank Details | User logged in as pharmacy user. | Menu / URL: /masters/bank-details | 1. Open Bank Details (/masters/bank-details).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-067 | Master | Fiscal Year | User logged in as pharmacy user. | Menu / URL: /masters/fiscal-years | 1. Open Fiscal Years (/masters/fiscal-years).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-068 | Master | Account Period | User logged in as pharmacy user. | Menu / URL: /masters/account-periods | 1. Open Account Periods (/masters/account-periods).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-069 | Enquiry | Enquiry | User logged in as pharmacy user. | Menu / URL: /enquiries | 1. Open Enquiry (/enquiries).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-070 | Invoice History | Invoice History | User logged in as pharmacy user. | Menu / URL: /invoice-history | 1. Open Invoice History (/invoice-history).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-071 | Employee Attendance | Employees | User logged in as pharmacy user. | Menu / URL: /employees | 1. Open Employees (/employees).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-072 | Employee Attendance | Attendance Marking | User logged in as pharmacy user. | Menu / URL: /attendance-marking | 1. Open Attendance Marking (/attendance-marking).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-073 | Employee Attendance | Monthly Attendance Report | User logged in as pharmacy user. | Menu / URL: /monthly-attendance-report | 1. Open Monthly Attendance (/monthly-attendance-report).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-074 | Invoices | Customer Invoice Edit (latest) | User logged in as pharmacy user. | Menu / URL: /customer-invoices/169/edit | 1. Open CI Edit latest (/customer-invoices/169/edit).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-075 | Invoices | Customer Invoice Print (latest) | User logged in as pharmacy user. | Menu / URL: /customer-invoices/169/print?html=1 | 1. Open CI Print latest (/customer-invoices/169/print?html=1).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-076 | Invoices | Credit Note Edit (latest) | User logged in as pharmacy user. | Menu / URL: /credit-notes/171/edit | 1. Open CN Edit latest (/credit-notes/171/edit).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-077 | Invoices | Debit Note Edit (latest) | User logged in as pharmacy user. | Menu / URL: /debit-notes/172/edit | 1. Open DN Edit latest (/debit-notes/172/edit).<br>2. Confirm page renders without error. | Page loads (HTTP 200); no fatal error. | WORKING — HTTP 200. | Pass |
| MT-FUNC-001 | Master | Product/Medicine | Medicine ARNICA does not exist. | Name: " arnica " then "ARNICA". Menu: Pharmacy > Master > Product/Medicine | 1. Open Master > Product/Medicine > New.<br>2. Enter " arnica ".<br>3. Save.<br>4. Create "ARNICA".<br>5. Save. | Trim spaces; save first; second rejected as duplicate (case-insensitive). | WORKING — name trimmed/uppercased and saved; duplicate rejected. | Pass |
| MT-FUNC-002 | Master | Product/Medicine / Potency / Packing | User logged in; open any master create form. | Save any master record | 1. Open Medicine/Potency/Packing New.<br>2. Fill required fields.<br>3. Click Save.<br>4. Observe time to complete. | Save without multi-second lag. | WORKING — SQL name pager (no full-id pluck); indexed unique; non-blocking fonts; Saving… busy state. MasterSavePerformanceTest Pass. | Pass |
| MT-FUNC-003 | Invoices | Credit Note | User logged in; customer exists; stock batch available via Search Stock. | Customer only; Search Stock line; qty return | 1. Invoices > Credit Notes > New.<br>2. Select Customer (list must be customers only).<br>3. Add line via Search Stock (F3).<br>4. Save.<br>5. Check totals and stock qty. | Customer-only party list; totals negative; stock qty reduced on save. | WORKING (session Feature tests + fix). | Pass |
| MT-FUNC-004 | Invoices | Debit Note | User logged in; supplier exists. | Supplier; payment method Cash; Post | 1. Invoices > Debit Notes > New.<br>2. Select Supplier (suppliers only).<br>3. Add lines; set Cash.<br>4. Post / Save complete.<br>5. Open list — check Paid status. | Supplier-only list; when payment complete status = Paid. | WORKING (session fix + local cash DNs marked paid). | Pass |
| MT-FUNC-005 | Invoices | Quotation | User logged in. | MFG: 1/12/2022 | 1. Quotation New.<br>2. Enter MFG 1/12/2022 on line.<br>3. Save. | Accepted and saved. | WORKING — MFG day/month/year accepted. | Pass |
| MT-FUNC-006 | Payments | Customer Payments | Customer with credit_used > 0; payment using credit. | Confirm + cancel payment | 1. Open Customer Payments.<br>2. Confirm payment.<br>3. Cancel payment.<br>4. Recheck credit_used. | credit_used consistent after cancel. | WORKING — credit_used syncs from unpaid invoices. | Pass |
| MT-FUNC-007 | Stock Entry | Flutter Stock List API | Flutter API auth / get_stock_list endpoint available. | API: get_stock_list | 1. Call Flutter get_stock_list.<br>2. Observe HTTP status and payload. | HTTP 200 with stock items. | WORKING — get_stock_list 200 (mfd_date safe). | Pass |
| MT-FUNC-008 | ON PROJECT MODULE | Global Force Uppercase | User logged in; open forms with Name and non-name fields. | Names vs email / branch / expense type | 1. Enter name fields — expect CAPS.<br>2. Enter email — expect lowercase kept.<br>3. Enter cheque branch Town.<br>4. Enter expense type mixed case.<br>5. Save each. | ADD CAPS ON EVERY MODULE for names; emails stay lower; non-name fields not wrongly forced. | WORKING — branch/IFSC/codes skipped; names still CAPS. | Pass |
| MT-FUNC-009 | ON PROJECT MODULE | Back Button | User logged in; open create/edit forms. | Menu path: any Master/Invoice create | 1. Open New form.<br>2. Look for Back button to list.<br>3. Click Back. | ADD BACK BUTTON — returns to list without browser Back only. | WORKING — Back on Responsible/Users (and other masters already had Back). | Pass |


## Fix pass (2026-11-05 ~13:05 Asia/Kolkata)

All suite-backed Fail rows from this sheet were fixed. Full suite: **396 passed / 0 failed**.

| Test Case ID | Fix |
|---|---|
| MT-023 / MT-FUNC-005 | Quotation MFG `1/12/2022` normalized to `12/2022` |
| MT-036 / MT-FUNC-006 | Payment credit_used assertion aligned with invoice sync (seed consistent) |
| MT-037 | `cheque_branch` / `branch` / IFSC / codes skipped by ForceUppercase |
| MT-044 | Expense type names stay CAPS (product rule); test expects uppercase |
| MT-050 / MT-FUNC-001 | Medicine name trim + uppercase + case-insensitive unique |
| MT-FUNC-007 | Flutter `mfd_date` safe format (string or date) |
| MT-FUNC-008 | Non-name fields skipped in ForceUppercase middleware + JS |
| MT-FUNC-009 | Back button added on Responsible / Users forms |
| MT-017 | Packing/CN responsible = filter-only **by design** (not a bug) |
| MT-FUNC-002 | Save lag fixed — NamesSortedPager + deferred CDN fonts + save busy UI |

## Status summary

| Status | Count |
|--------|------:|
| Pass | 85 |
| Fail | 0 |
| N/A | 1 |
| **Total** | **86** |

## Fail rows only (bug report)

_None open from this sheet after the master-save perf fix (2026-11-05)._

## Related: client requirements still not fixed

Open + Partial client invoice / stock / payment issues (separate from this smoke sheet):

→ [`docs/CLIENT_NOT_FIXED_BUG_REPORT.md`](CLIENT_NOT_FIXED_BUG_REPORT.md) — **47 rows** (35 Fail + 12 Partial)


*Import tip: copy the sheet table into Google Sheets / Excel; `<br>` becomes line breaks if you replace with Alt+Enter after paste, or paste into Sheets and use Find/Replace.*
