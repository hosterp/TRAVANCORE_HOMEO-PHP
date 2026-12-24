<?php

namespace App\Services\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCustomer;
use App\Models\User;
use App\Support\Auditing\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerInvoiceService
{
    public function __construct(private readonly GstCalculator $gst) {}

    /**
     * Snapshot of entry_stock_id => qty currently reserved on invoice lines.
     *
     * @return array<int, float>
     */
    public function stockAllocationSnapshot(CustomerInvoice $invoice): array
    {
        $allocations = [];
        foreach ($invoice->lines as $line) {
            if (! $line->entry_stock_id || (float) $line->qty <= 0 || $line->stock_allocated) {
                continue;
            }
            $id = (int) $line->entry_stock_id;
            $allocations[$id] = ($allocations[$id] ?? 0) + (float) $line->qty;
        }

        return $allocations;
    }

    /**
     * Return previously reserved qty back to entry stock.
     *
     * @param  array<int, float>  $allocations
     */
    public function releaseStockAllocations(array $allocations, ?string $invoiceNumber = null): void
    {
        foreach ($allocations as $stockId => $qty) {
            $qty = (float) $qty;
            if ($qty <= 0) {
                continue;
            }
            $stock = EntryStock::query()->lockForUpdate()->find((int) $stockId);
            if (! $stock) {
                continue;
            }
            $before = (float) $stock->stock;
            $stock->stock = round($before + $qty, 2);
            $stock->save();
            AuditLogger::stock($stock, 'stock_in', $before, (float) $stock->stock, 'Customer invoice: stock released', $invoiceNumber);
        }
    }

    /**
     * Deduct qty from entry stock batches (inverse of releaseStockAllocations).
     * Used to reverse stock previously added by a credit note.
     *
     * @param  array<int, float>  $allocations
     */
    public function allocateStockAllocations(array $allocations, ?string $invoiceNumber = null): void
    {
        foreach ($allocations as $stockId => $qty) {
            $qty = (float) $qty;
            if ($qty <= 0) {
                continue;
            }
            $stock = EntryStock::query()->lockForUpdate()->find((int) $stockId);
            if (! $stock) {
                continue;
            }
            $before = (float) $stock->stock;
            $stock->stock = round($before - $qty, 2);
            $stock->save();
            AuditLogger::stock($stock, 'stock_out', $before, (float) $stock->stock, 'Credit note: stock reversed', $invoiceNumber);
        }
    }

    /**
     * Reduce stock for each invoice line qty (draft save / line add).
     */
    public function allocateStockForInvoice(CustomerInvoice $invoice): void
    {
        $invoice->loadMissing('lines');

        foreach ($invoice->lines as $line) {
            if (! $line->entry_stock_id || (float) $line->qty <= 0 || $line->stock_allocated) {
                continue;
            }

            $stock = EntryStock::query()->lockForUpdate()->find($line->entry_stock_id);
            if (! $stock) {
                throw ValidationException::withMessages([
                    'stock' => 'Stock batch not found for '.$line->batch,
                ]);
            }

            $qty = (float) $line->qty;
            if ($stock->availableQty() < $qty) {
                throw ValidationException::withMessages([
                    'stock' => sprintf(
                        'Insufficient stock for %s. Available: %.2f, requested: %.2f.',
                        $line->batch ?: ($stock->medicine?->name ?? 'item'),
                        $stock->availableQty(),
                        $qty
                    ),
                ]);
            }

            $before = (float) $stock->stock;
            $stock->stock = round($before - $qty, 2);
            $stock->save();
            AuditLogger::stock($stock, 'stock_out', $before, (float) $stock->stock, 'Invoice saved: stock allocated', $invoice->displayNumber());
        }
    }

    /**
     * Credit bill Credit Pay: staff password confirmation opens the bill
     * (draft → Open, still unpaid) and the caller opens the print preview.
     */
    public function registerCreditPayment(CustomerInvoice $invoice, User $user): CustomerInvoice
    {
        if ($invoice->is_packing_invoice || $invoice->is_quotation_invoice) {
            throw ValidationException::withMessages([
                'state' => 'This document type cannot be paid.',
            ]);
        }

        $invoice = $invoice->fresh(['lines', 'customer']) ?? $invoice;
        $invoiceState = strtolower((string) $invoice->state);

        if ($invoiceState === 'cancelled') {
            throw ValidationException::withMessages([
                'state' => 'Cancelled bills cannot be paid.',
            ]);
        }

        if ($invoiceState === 'paid' || strtolower((string) ($invoice->payment_state ?? '')) === 'paid') {
            return $invoice;
        }

        return DB::transaction(function () use ($invoice, $user) {
            if (in_array(strtolower((string) $invoice->state), ['draft', 'holding', 'moved_to_holding'], true)) {
                // post() runs the bill as Open/posted and keeps it unpaid.
                return $this->post($invoice, $user);
            }

            $invoice->verified_by = $user->id;
            $invoice->staff_verified_at = $invoice->staff_verified_at ?? now();
            $invoice->save();

            if ($invoice->pharmacy_customer_id) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($invoice->pharmacy_customer_id);
                $customer?->syncCreditCountersFromInvoices();
            }

            return $invoice->fresh(['lines', 'customer']) ?? $invoice;
        });
    }

    /**
     * Replace stock reservations when invoice lines are rewritten on save.
     *
     * @param  array<int, float>  $previousAllocations
     */
    public function resyncStockAllocations(CustomerInvoice $invoice, array $previousAllocations): void
    {
        DB::transaction(function () use ($invoice, $previousAllocations): void {
            $this->releaseStockAllocations($previousAllocations, $invoice->displayNumber());
            $this->allocateStockForInvoice($invoice->fresh('lines') ?? $invoice);
        });
    }

    public function recalculate(CustomerInvoice $invoice): CustomerInvoice
    {
        if ($invoice->is_debit_note) {
            return $this->recalculateDebitNote($invoice);
        }

        $subtotal = 0.0;
        $taxTotal = 0.0;
        // Always query DB — callers often delete()+syncLines while a stale
        // `lines` relation is still loaded, which would keep header totals
        // after lines were wiped or skip newly synced rows.
        $lines = $invoice->lines()->get();
        foreach ($lines as $line) {
            $qty = (float) $line->qty;
            $mrp = (float) $line->mrp;
            $unit = $mrp > 0 ? $mrp : (float) ($line->unit_p ?: 0);
            $calc = $this->gst->lineTotals($unit, $qty, (float) $line->discount_percent, (float) $line->tax_percent, $invoice->gst_type ?: 'minus');
            $line->unit_p = $unit;
            $line->unit_tp = $qty > 0 ? round($calc['base'] / $qty, 2) : 0;
            $line->tax_amt = $calc['tax'];
            $line->total = $calc['total'];
            $line->save();
            $subtotal += $calc['base'];
            $taxTotal += $calc['tax'];
        }
        $expense = (float) ($invoice->expense_amt ?: $invoice->expense);
        $invoice->expense = $expense;
        $invoice->expense_amt = $expense;
        // Credit notes reduce sales: store header amounts as negative.
        $sign = $invoice->is_credit_note ? -1.0 : 1.0;
        $invoice->subtotal = round($subtotal * $sign, 2);
        $invoice->tax_total = round($taxTotal * $sign, 2);
        // Split once so CGST + SGST always equals tax_total (no 0.01 drift).
        $cgstAbs = round($taxTotal / 2, 2);
        $sgstAbs = round($taxTotal - $cgstAbs, 2);
        $invoice->cgst = round($cgstAbs * $sign, 2);
        $invoice->sgst = round($sgstAbs * $sign, 2);
        $invoice->total = round(($subtotal + $taxTotal + $expense) * $sign, 2);
        $paymentState = (string) ($invoice->payment_state ?? '');
        if ($paymentState === 'paid') {
            $invoice->balance = 0;
        } elseif (in_array($paymentState, ['partially_paid', 'partial'], true) && ! $invoice->is_credit_note) {
            // Keep remaining balance from prior payments; clamp if total shrank.
            $invoice->balance = max(0.0, min((float) $invoice->balance, (float) $invoice->total));
        } else {
            // Unpaid cash/credit/return notes show full bill amount until Pay.
            // Credit notes keep the signed (negative) total as balance.
            $invoice->balance = $invoice->total;
        }
        $invoice->save();

        return $invoice->fresh('lines');
    }

    /**
     * Debit notes mirror supplier invoice maths: U Price = MRP × (1 − Dis%),
     * tax exclusive (GST plus), bill discount via expense_amt.
     */
    private function recalculateDebitNote(CustomerInvoice $invoice): CustomerInvoice
    {
        $subtotal = 0.0;
        $taxTotal = 0.0;
        $discountTotal = 0.0;
        $inclusiveTotal = 0.0;

        $lines = $invoice->lines()->get();
        foreach ($lines as $line) {
            // Free is folded into received_qty on the form when Free is entered.
            $qty = (float) ($line->received_qty ?: $line->ordered_qty ?: $line->qty);
            $line->qty = $qty;
            if ((float) $line->received_qty <= 0 && $qty > 0) {
                $line->received_qty = $qty;
            }

            $mrp = (float) $line->mrp;
            $discountPercent = (float) $line->discount_percent;

            if ($mrp > 0) {
                $line->unit_p = round($mrp * (1 - ($discountPercent / 100)), 2);
            }

            $unit = (float) ($line->unit_p ?: 0);
            $gross = $mrp > 0 ? $mrp * $qty : ($unit * $qty);
            // Discount already baked into unit_p — pass 0% into GstCalculator.
            $calc = $this->gst->lineTotals($unit, $qty, 0.0, (float) $line->tax_percent, 'plus');
            $discountAmount = $gross - $calc['base'];

            $line->unit_tp = $qty > 0 ? round($calc['base'] / $qty, 2) : 0;
            $line->tax_amt = $calc['tax'];
            $line->total = $calc['total'];
            $line->save();

            $subtotal += $calc['base'];
            $taxTotal += $calc['tax'];
            $discountTotal += $discountAmount;
            $inclusiveTotal += $calc['total'];
        }

        $billDiscount = (float) ($invoice->expense_amt ?: $invoice->expense ?: 0);
        $invoice->gst_type = 'plus';
        $invoice->expense = $billDiscount;
        $invoice->expense_amt = $billDiscount;
        $invoice->subtotal = round($subtotal, 2);
        $invoice->tax_total = round($taxTotal, 2);
        $invoice->discount_total = round($discountTotal, 2);
        $cgstAbs = round($taxTotal / 2, 2);
        $sgstAbs = round($taxTotal - $cgstAbs, 2);
        $invoice->cgst = $cgstAbs;
        $invoice->sgst = $sgstAbs;
        $invoice->total = (float) round($inclusiveTotal - $billDiscount, 2);

        $paymentState = (string) ($invoice->payment_state ?? '');
        if ($paymentState === 'paid') {
            $invoice->balance = 0;
        } elseif (in_array($paymentState, ['partially_paid', 'partial'], true)) {
            $invoice->balance = max(0.0, min((float) $invoice->balance, (float) $invoice->total));
        } else {
            $invoice->balance = $invoice->total;
        }
        $invoice->invoice_amount = $invoice->total;
        $invoice->save();

        return $invoice->fresh('lines');
    }

    public function assertCreditLimit(CustomerInvoice $invoice): void
    {
        if ($invoice->payment_mode !== 'credit') {
            return;
        }

        if (! $invoice->responsible_person_id) {
            throw ValidationException::withMessages([
                'responsible_person_id' => 'Responsible person is required for Credit payment mode.',
            ]);
        }

        $customer = PharmacyCustomer::query()->find($invoice->pharmacy_customer_id);
        if (! $customer) {
            throw ValidationException::withMessages([
                'credit' => 'Select a customer before using Credit payment mode.',
            ]);
        }

        $available = $customer->effectiveCreditRemaining($invoice->id);
        $amount = (float) $invoice->total;
        if ($amount > $available) {
            throw ValidationException::withMessages([
                'credit' => sprintf(
                    'Credit Limit Exceeded. Available credit: ₹%.2f, Invoice amount: ₹%.2f.',
                    $available,
                    $amount
                ),
            ]);
        }
    }

    /**
     * Rebuild customer Credit Used / Remaining after invoice create, edit, hold, post, pay, or cancel.
     */
    public function syncCustomerCreditFromInvoice(CustomerInvoice $invoice, ?int $previousCustomerId = null): void
    {
        $customerIds = array_values(array_unique(array_filter([
            $invoice->pharmacy_customer_id ? (int) $invoice->pharmacy_customer_id : null,
            $previousCustomerId,
        ])));

        foreach ($customerIds as $customerId) {
            PharmacyCustomer::query()->find($customerId)?->syncCreditCountersFromInvoices();
        }
    }

    public function saveAsHolding(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        // Staff password only; any staff password may authorize Hold (shared counter
        // workflow), same as Pay / Verify — the login password never does.
        if (! $user->verifyStaffPassword($password)) {
            $this->resolveStaffByPassword($password);
        }

        $invoice = $invoice->fresh('lines') ?? $invoice;
        if (in_array($invoice->state, ['posted', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'hold' => 'Posted or cancelled invoices cannot be held.',
            ]);
        }
        if ($invoice->is_holding_invoice) {
            throw ValidationException::withMessages([
                'hold' => 'This bill is already on hold.',
            ]);
        }

        // Customer (R####) and B2B (A###) bills keep the original bill on record
        // (read-only, same number) and park a separate holding bill with the
        // holding-series number (NNNN/YYYY-YY), so the customer bill is never
        // deleted or renumbered. Packing slips, quotations, credit and debit
        // notes keep their existing in-place hold and their own series.
        $parksInPlace = $invoice->is_packing_invoice
            || $invoice->is_quotation_invoice
            || $invoice->is_credit_note
            || $invoice->is_debit_note;

        return DB::transaction(function () use ($invoice, $parksInPlace) {
            if (! $parksInPlace) {
                $held = CustomerInvoice::query()->create([
                    'pharmacy_customer_id' => $invoice->pharmacy_customer_id,
                    'phone_no' => $invoice->phone_no,
                    'address' => $invoice->address,
                    'gst_type' => $invoice->gst_type ?: 'minus',
                    'payment_mode' => $invoice->payment_mode ?: 'cash',
                    'responsible_person_id' => $invoice->responsible_person_id,
                    'pharmacy_doctor_id' => $invoice->pharmacy_doctor_id,
                    'discount_category_id' => $invoice->discount_category_id,
                    'discount_type' => $invoice->discount_type ?: 'percentage',
                    'discount_rate' => $invoice->discount_rate ?: 0,
                    'discount_total' => $invoice->discount_total ?: 0,
                    'expense' => $invoice->expense_amt ?: ($invoice->expense ?: 0),
                    'expense_amt' => $invoice->expense_amt ?: ($invoice->expense ?: 0),
                    'expense_note' => $invoice->expense_note,
                    'product_search_enabled' => (bool) $invoice->product_search_enabled,
                    'expiry_medicine' => (bool) $invoice->expiry_medicine,
                    'invoice_date' => $invoice->invoice_date?->toDateString() ?? now()->toDateString(),
                    'state' => 'draft',
                    'status' => 'draft',
                    'is_quotation_invoice' => false,
                    'quotation_is_open' => false,
                    'is_holding_invoice' => true,
                    'holding_is_open' => true,
                    'is_packing_invoice' => false,
                    'is_credit_note' => false,
                    'is_debit_note' => false,
                    'is_b2b_invoice' => (bool) $invoice->is_b2b_invoice,
                    'billed_by' => auth()->id(),
                    'saved_at' => now(),
                ]);

                foreach ($invoice->lines as $line) {
                    $held->lines()->create([
                        'medicine_id' => $line->medicine_id,
                        'potency_id' => $line->potency_id,
                        'company_id' => $line->company_id,
                        'packing_id' => $line->packing_id,
                        'group_id' => $line->group_id,
                        'rack_id' => $line->rack_id,
                        'entry_stock_id' => $line->entry_stock_id,
                        'stock_in_hand' => $line->stock_in_hand,
                        'batch' => $line->batch,
                        'mfg' => $line->mfg,
                        'exp' => $line->exp,
                        'qty' => $line->qty,
                        'mrp' => $line->mrp,
                        'discount_percent' => $line->discount_percent,
                        'tax_percent' => $line->tax_percent,
                        'unit_tp' => $line->unit_tp,
                        'unit_p' => $line->unit_p,
                        'tax_amt' => $line->tax_amt,
                        'total' => $line->total,
                        'hsn' => $line->hsn,
                    ]);
                }

                $this->recalculate($held->fresh('lines'));

                // Freeze the customer bill in place: same number, read-only.
                $invoice->is_holding_invoice = true;
                $invoice->holding_is_open = false;
                $invoice->state = 'moved_to_holding';
                $invoice->status = 'moved_to_holding';
                $invoice->save();

                $this->syncCustomerCreditFromInvoice($invoice->fresh() ?? $invoice);

                return $held->fresh('lines');
            }

            // Keep the full bill — only reflag as holding with a distinct status.
            // Packing slips keep is_packing_invoice so lists/forms show
            // "Import from packing slip" after Save As Hold Bill.
            $invoice->is_holding_invoice = true;
            $invoice->holding_is_open = true;
            if ($invoice->is_packing_invoice) {
                $invoice->packing_is_open = false;
            }
            $invoice->state = 'moved_to_holding';
            $invoice->status = 'moved_to_holding';
            $invoice->save();

            $held = $invoice->fresh('lines') ?? $invoice;
            if ($held->payment_mode === 'credit' && $held->pharmacy_customer_id) {
                PharmacyCustomer::query()->lockForUpdate()->find($held->pharmacy_customer_id)
                    ?->syncCreditCountersFromInvoices();
            }

            return $held;
        });
    }

    /**
     * Import an open holding bill into a new cash/credit customer invoice.
     * Stock was already deducted on the holding — do not allocate again.
     *
     * @return array{holding: CustomerInvoice, invoice: CustomerInvoice}
     */
    public function importHoldingToCustomerInvoice(CustomerInvoice $holding): array
    {
        $holding = $holding->fresh('lines') ?? $holding;

        if (! $holding->is_holding_invoice) {
            throw ValidationException::withMessages([
                'import' => 'Not a holding invoice.',
            ]);
        }

        if (in_array($holding->state, ['cancelled', 'moved'], true) || ! $holding->holding_is_open) {
            throw ValidationException::withMessages([
                'import' => 'This holding bill was already imported or is not open.',
            ]);
        }

        if ($holding->lines->isEmpty()) {
            throw ValidationException::withMessages([
                'import' => 'Add at least one product line before importing.',
            ]);
        }

        return DB::transaction(function () use ($holding) {
            $invoice = CustomerInvoice::query()->create([
                'pharmacy_customer_id' => $holding->pharmacy_customer_id,
                'phone_no' => $holding->phone_no,
                'address' => $holding->address,
                'gst_type' => $holding->gst_type ?: 'minus',
                'payment_mode' => $holding->payment_mode ?: 'cash',
                'responsible_person_id' => $holding->responsible_person_id,
                'pharmacy_doctor_id' => $holding->pharmacy_doctor_id,
                'discount_category_id' => $holding->discount_category_id,
                'discount_type' => $holding->discount_type ?: 'percentage',
                'discount_rate' => $holding->discount_rate ?: 0,
                'discount_total' => $holding->discount_total ?: 0,
                'expense' => $holding->expense_amt ?: ($holding->expense ?: 0),
                'expense_amt' => $holding->expense_amt ?: ($holding->expense ?: 0),
                'expense_note' => $holding->expense_note,
                'product_search_enabled' => (bool) $holding->product_search_enabled,
                'expiry_medicine' => (bool) $holding->expiry_medicine,
                'invoice_date' => now()->toDateString(),
                'state' => 'draft',
                'status' => 'draft',
                'is_quotation_invoice' => false,
                'quotation_is_open' => false,
                'is_holding_invoice' => false,
                'holding_is_open' => false,
                'is_packing_invoice' => false,
                'is_credit_note' => false,
                'is_debit_note' => false,
                'is_b2b_invoice' => (bool) $holding->is_b2b_invoice,
                // Keeps the moved holding bill linked to the invoice it became.
                'source_customer_invoice_id' => $holding->id,
                'billed_by' => auth()->id(),
            ]);

            foreach ($holding->lines as $line) {
                $invoice->lines()->create([
                    'medicine_id' => $line->medicine_id,
                    'potency_id' => $line->potency_id,
                    'company_id' => $line->company_id,
                    'packing_id' => $line->packing_id,
                    'group_id' => $line->group_id,
                    'rack_id' => $line->rack_id,
                    'entry_stock_id' => $line->entry_stock_id,
                    'stock_in_hand' => $line->stock_in_hand,
                    'stock_allocated' => true,
                    'batch' => $line->batch,
                    'mfg' => $line->mfg,
                    'exp' => $line->exp,
                    'qty' => $line->qty,
                    'mrp' => $line->mrp,
                    'discount_percent' => $line->discount_percent,
                    'tax_percent' => $line->tax_percent,
                    'unit_tp' => $line->unit_tp,
                    'unit_p' => $line->unit_p,
                    'tax_amt' => $line->tax_amt,
                    'total' => $line->total,
                    'hsn' => $line->hsn,
                ]);
            }

            $this->recalculate($invoice->fresh('lines'));

            $holding->holding_is_open = false;
            $holding->state = 'moved';
            $holding->status = 'moved';
            $holding->save();

            return [
                'holding' => $holding->fresh('lines'),
                'invoice' => $invoice->fresh('lines'),
            ];
        });
    }

    /**
     * Import an open packing slip into a new cash/credit customer invoice.
     */
    public function importPackingToCustomerInvoice(CustomerInvoice $packing): array
    {
        $packing = $packing->fresh('lines') ?? $packing;

        if (! $packing->is_packing_invoice) {
            throw ValidationException::withMessages([
                'import' => 'Not a packing slip.',
            ]);
        }

        if (in_array($packing->state, ['cancelled', 'moved'], true) || ! $packing->packing_is_open) {
            throw ValidationException::withMessages([
                'import' => 'This packing slip was already imported or is not open.',
            ]);
        }

        if ($packing->lines->isEmpty()) {
            throw ValidationException::withMessages([
                'import' => 'Add at least one product line before importing.',
            ]);
        }

        return DB::transaction(function () use ($packing) {
            $invoice = CustomerInvoice::query()->create([
                'pharmacy_customer_id' => $packing->pharmacy_customer_id,
                'phone_no' => $packing->phone_no,
                'address' => $packing->address,
                'gst_type' => $packing->gst_type ?: 'minus',
                'payment_mode' => $packing->payment_mode ?: 'cash',
                'responsible_person_id' => $packing->responsible_person_id,
                'pharmacy_doctor_id' => $packing->pharmacy_doctor_id,
                'discount_category_id' => $packing->discount_category_id,
                'discount_type' => $packing->discount_type ?: 'percentage',
                'discount_rate' => $packing->discount_rate ?: 0,
                'discount_total' => $packing->discount_total ?: 0,
                'expense' => $packing->expense_amt ?: ($packing->expense ?: 0),
                'expense_amt' => $packing->expense_amt ?: ($packing->expense ?: 0),
                'expense_note' => $packing->expense_note,
                'product_search_enabled' => (bool) $packing->product_search_enabled,
                'expiry_medicine' => (bool) $packing->expiry_medicine,
                'invoice_date' => now()->toDateString(),
                'state' => 'draft',
                'status' => 'draft',
                'is_quotation_invoice' => false,
                'quotation_is_open' => false,
                'is_holding_invoice' => false,
                'holding_is_open' => false,
                'is_packing_invoice' => false,
                'packing_is_open' => false,
                'is_credit_note' => false,
                'is_debit_note' => false,
                'is_b2b_invoice' => (bool) $packing->is_b2b_invoice,
                'source_customer_invoice_id' => $packing->id,
                'billed_by' => auth()->id(),
            ]);

            foreach ($packing->lines as $line) {
                $invoice->lines()->create([
                    'medicine_id' => $line->medicine_id,
                    'potency_id' => $line->potency_id,
                    'company_id' => $line->company_id,
                    'packing_id' => $line->packing_id,
                    'group_id' => $line->group_id,
                    'rack_id' => $line->rack_id,
                    'entry_stock_id' => $line->entry_stock_id,
                    'stock_in_hand' => $line->stock_in_hand,
                    'stock_allocated' => true,
                    'batch' => $line->batch,
                    'mfg' => $line->mfg,
                    'exp' => $line->exp,
                    'qty' => $line->qty,
                    'mrp' => $line->mrp,
                    'discount_percent' => $line->discount_percent,
                    'tax_percent' => $line->tax_percent,
                    'unit_tp' => $line->unit_tp,
                    'unit_p' => $line->unit_p,
                    'tax_amt' => $line->tax_amt,
                    'total' => $line->total,
                    'hsn' => $line->hsn,
                ]);
            }

            $this->recalculate($invoice->fresh('lines'));

            $packing->packing_is_open = false;
            $packing->state = 'moved';
            $packing->status = 'moved';
            $packing->save();

            return [
                'packing' => $packing->fresh('lines'),
                'invoice' => $invoice->fresh('lines'),
            ];
        });
    }

    /**
     * Cancel invoice: restore stock qty and reverse credit usage when applicable.
     */
    public function cancel(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        $this->assertStaffPassword($user, $password);

        $invoice = $invoice->fresh('lines') ?? $invoice;

        if ($invoice->state === 'cancelled') {
            throw ValidationException::withMessages([
                'cancel' => 'Invoice is already cancelled.',
            ]);
        }

        if ($invoice->state === 'moved' && $invoice->is_holding_invoice) {
            throw ValidationException::withMessages([
                'cancel' => 'Holding bills already imported to a customer invoice cannot be cancelled here. Cancel the customer invoice instead.',
            ]);
        }

        // A customer/B2B bill parked on holding is a frozen source row; the
        // holding bill owns the cancel/restock path.
        if ($invoice->is_holding_invoice
            && $invoice->state === 'moved_to_holding'
            && ! $invoice->holding_is_open) {
            throw ValidationException::withMessages([
                'cancel' => 'This bill is read-only because it was moved to a holding invoice; cancel the holding bill instead.',
            ]);
        }

        $cancellable = in_array($invoice->state, ['draft', 'holding', 'moved_to_holding', 'posted', 'paid'], true)
            || ($invoice->payment_state ?? '') === 'paid';

        if (! $cancellable) {
            throw ValidationException::withMessages([
                'cancel' => 'This invoice cannot be cancelled.',
            ]);
        }

        return DB::transaction(function () use ($invoice) {
            $customerId = $invoice->pharmacy_customer_id;
            $wasHolding = (bool) $invoice->is_holding_invoice;

            // Draft/holding/posted lines already changed stock on save — reverse it.
            // Credit notes ADD stock on save as dedicated return batches, so
            // cancel removes those batches from the stock entry.
            $snapshot = $this->stockAllocationSnapshot($invoice);
            if ($invoice->is_credit_note) {
                foreach (array_keys($snapshot) as $stockId) {
                    $stock = EntryStock::query()->lockForUpdate()->find((int) $stockId);
                    if (! $stock) {
                        continue;
                    }
                    $before = (float) $stock->stock;
                    $stock->delete();
                    AuditLogger::stock($stock, 'stock_delete', $before, 0.0, 'Credit note cancelled: return batch removed', $invoice->displayNumber());
                }
            } else {
                $this->releaseStockAllocations($snapshot, $invoice->displayNumber());
            }

            // Keep holding flag so cancelled holdings remain visible on the holding tree.
            $invoice->is_holding_invoice = $wasHolding;
            $invoice->holding_is_open = false;
            $invoice->state = 'cancelled';
            $invoice->status = 'cancelled';
            $invoice->payment_state = 'cancelled';
            $invoice->balance = 0;
            $invoice->save();

            // Cancelling a bill must always give its credit back: a bill paid with
            // cash had its payment_mode rewritten, so the credit flag alone misses it.
            if ($customerId) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($customerId);
                $customer?->syncCreditCountersFromInvoices();
            }

            return $invoice->fresh('lines');
        });
    }

    /**
     * Rebill: reopen a paid customer/B2B invoice as a draft, keeping its lines.
     */
    public function rebill(CustomerInvoice $invoice): CustomerInvoice
    {
        $invoice = $invoice->fresh('lines') ?? $invoice;
        $state = strtolower((string) $invoice->state);
        $paymentState = strtolower((string) ($invoice->payment_state ?? ''));
        $isPaid = $paymentState === 'paid' || $state === 'paid';

        if (! $isPaid) {
            throw ValidationException::withMessages([
                'rebill' => 'Only paid invoices can be rebilled.',
            ]);
        }

        if (
            $state === 'cancelled'
            || (bool) $invoice->is_holding_invoice
            || (bool) $invoice->is_packing_invoice
            || (bool) $invoice->is_quotation_invoice
            || (bool) $invoice->is_credit_note
            || (bool) $invoice->is_debit_note
        ) {
            throw ValidationException::withMessages([
                'rebill' => 'This invoice cannot be rebilled.',
            ]);
        }

        return DB::transaction(function () use ($invoice) {
            $customerId = $invoice->pharmacy_customer_id;

            // Remember the paid bill so Discard can restore it instead of deleting the row.
            $invoice->rebill_snapshot = [
                'state' => $invoice->state,
                'status' => $invoice->status,
                'payment_state' => $invoice->payment_state,
                'balance' => (float) $invoice->balance,
                'verified_by' => $invoice->verified_by,
                'staff_verified_at' => optional($invoice->staff_verified_at)->toDateTimeString(),
            ];

            $invoice->state = 'draft';
            $invoice->status = 'draft';
            $invoice->payment_state = 'not_paid';
            // Full amount is due again; existing invoice lines and stock stay untouched.
            $invoice->balance = (float) $invoice->total;
            $invoice->verified_by = null;
            $invoice->staff_verified_at = null;
            $invoice->save();

            if ($customerId) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($customerId);
                $customer?->syncCreditCountersFromInvoices();
            }

            return $invoice->fresh('lines') ?? $invoice;
        });
    }

    /**
     * Discard for a rebilled bill: put the paid state back instead of deleting the row.
     * Returns false when the invoice was not reopened by a Rebill.
     */
    public function restoreRebilledDraft(CustomerInvoice $invoice): bool
    {
        $snapshot = $invoice->rebill_snapshot;
        if (! is_array($snapshot) || empty($snapshot['state'])) {
            return false;
        }

        return DB::transaction(function () use ($invoice, $snapshot): bool {
            $invoice->state = (string) $snapshot['state'];
            $invoice->status = (string) ($snapshot['status'] ?? $snapshot['state']);
            $invoice->payment_state = $snapshot['payment_state'] ?? null;
            $invoice->balance = (float) ($snapshot['balance'] ?? 0);
            $invoice->verified_by = $snapshot['verified_by'] ?? null;
            $invoice->staff_verified_at = $snapshot['staff_verified_at'] ?? null;
            $invoice->rebill_snapshot = null;
            $invoice->save();

            if ($invoice->pharmacy_customer_id) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($invoice->pharmacy_customer_id);
                $customer?->syncCreditCountersFromInvoices();
            }

            return true;
        });
    }

    /** @deprecated Use saveAsHolding() */
    public function holdBill(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        return $this->saveAsHolding($invoice->fresh('lines'), $user, $password);
    }

    /**
     * @param  array{
     *     started_at?: string|null,
     *     ended_at?: string|null,
     *     total_break_seconds?: int|float|string|null,
     *     breaks?: list<array{started_at?: string|null, ended_at?: string|null, duration_seconds?: int|float|string|null, note?: string|null}>
     * }|null  $timing
     */
    public function verifyAndPost(CustomerInvoice $invoice, User $user, string $password, ?array $timing = null): CustomerInvoice
    {
        $this->assertStaffPassword($user, $password);

        // Verify only stamps verification; it never posts, pays, or changes state.
        $verified = $this->verifyPaidInvoice($invoice, $user);
        if (! $verified) {
            throw ValidationException::withMessages([
                'verify' => 'This bill cannot be verified.',
            ]);
        }

        return $verified;
    }

    /**
     * Verify by staff password: the password owner becomes Verified By.
     *
     * @param  array{
     *     started_at?: string|null,
     *     ended_at?: string|null,
     *     total_break_seconds?: int|float|string|null,
     *     breaks?: list<array{started_at?: string|null, ended_at?: string|null, duration_seconds?: int|float|string|null, note?: string|null}>
     * }|null  $timing
     */
    public function verifyAndPostAsStaff(
        CustomerInvoice $invoice,
        string $staffName,
        string $password,
        ?array $timing = null
    ): CustomerInvoice {
        // Password alone identifies the verifier; staff_name is ignored for identity.
        $staff = $this->resolveStaffByPassword($password);

        // Verify only stamps verification; it never posts, pays, or changes state.
        $verified = $this->verifyPaidInvoice($invoice, $staff);
        if (! $verified) {
            throw ValidationException::withMessages([
                'verify' => 'This bill cannot be verified.',
            ]);
        }

        return $verified;
    }

    /**
     * Verify a paid bill without changing its paid state, balance, or totals.
     */
    protected function verifyPaidInvoice(CustomerInvoice $invoice, User $staff): ?CustomerInvoice
    {
        $fresh = $invoice->fresh(['lines', 'customer']) ?? $invoice;
        $state = strtolower((string) $fresh->state);

        // Frozen source rows and cancelled/moved bills must not be verified here.
        if ($state === 'cancelled' || $state === 'moved' || $state === 'moved_to_holding') {
            return null;
        }
        if ($fresh->is_holding_invoice && $state === 'moved_to_holding' && ! $fresh->holding_is_open) {
            return null;
        }

        // Verify only stamps verification; it never posts, pays, or changes state/balance/total.
        $fresh->verified_by = $staff->id;
        $fresh->staff_verified_at = $fresh->staff_verified_at ?? now();
        $fresh->save();

        return $fresh->fresh(['lines', 'customer']) ?? $fresh;
    }

    /**
     * Alias used by Pharmacy CustomerInvoiceController.
     *
     * @param  array{
     *     started_at?: string|null,
     *     ended_at?: string|null,
     *     total_break_seconds?: int|float|string|null,
     *     breaks?: list<array{started_at?: string|null, ended_at?: string|null, duration_seconds?: int|float|string|null, note?: string|null}>
     * }|null  $timing
     */
    public function verify(CustomerInvoice $invoice, User $user, string $password, ?array $timing = null): CustomerInvoice
    {
        return $this->verifyAndPost($invoice, $user, $password, $timing);
    }

    /**
     * Register payment on a cash/credit invoice (mirrors supplier invoice Pay).
     * Draft/holding bills are posted first, then balance / payment_state are updated.
     *
     * @param  array{payment_amount?: float|int|string, payment_mode?: string, payment_date?: string}  $payment
     * @param  array{
     *     started_at?: string|null,
     *     ended_at?: string|null,
     *     total_break_seconds?: int|float|string|null,
     *     breaks?: list<array{started_at?: string|null, ended_at?: string|null, duration_seconds?: int|float|string|null, note?: string|null}>
     * }|null  $timing
     */
    public function pay(CustomerInvoice $invoice, array $payment, ?User $user = null, ?array $timing = null): CustomerInvoice
    {
        $invoice = $invoice->fresh(['lines', 'customer']) ?? $invoice;

        if ($invoice->is_packing_invoice || $invoice->is_quotation_invoice) {
            throw ValidationException::withMessages([
                'pay' => 'This document type cannot be paid from the invoice form.',
            ]);
        }

        if (! in_array($invoice->state, ['draft', 'holding', 'moved_to_holding', 'posted'], true)) {
            throw ValidationException::withMessages([
                'pay' => 'Only draft, holding, or posted invoices can be paid.',
            ]);
        }

        $mode = (string) ($payment['payment_mode'] ?? $invoice->payment_mode ?: 'cash');
        if ($mode === 'credit' && ! $invoice->responsible_person_id) {
            throw ValidationException::withMessages([
                'responsible_person_id' => 'Responsible person is required for Credit payment mode.',
            ]);
        }

        // Settling a credit bill with cash/UPI/card rewrites payment_mode, which
        // takes the bill off the credit facility — remember that it was credit so
        // the customer's Used/Remaining counters are rebuilt afterwards.
        $wasCreditInvoice = $invoice->payment_mode === 'credit';

        if (in_array($invoice->state, ['draft', 'holding', 'moved_to_holding'], true)) {
            $invoice->payment_mode = $mode;
            $invoice->save();
            $invoice = $this->post($invoice, $user, $timing);
        }

        $invoice = $invoice->fresh(['lines', 'customer']) ?? $invoice;

        if ((string) $invoice->payment_state === 'paid' && abs((float) $invoice->balance) <= 0.009) {
            return $invoice;
        }

        // Credit notes store signed (negative) totals/balances; settle on absolute amount.
        $rawDue = (float) (
            abs((float) $invoice->balance) > 0.009
                ? $invoice->balance
                : $invoice->total
        );
        $due = round(abs($rawDue), 2);
        $amount = round((float) ($payment['payment_amount'] ?? $due), 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'payment_amount' => 'Payment amount must be greater than zero.',
            ]);
        }

        if ($amount > $due + 0.009) {
            throw ValidationException::withMessages([
                'payment_amount' => sprintf('Payment amount cannot exceed balance ₹%.2f.', $due),
            ]);
        }

        return DB::transaction(function () use ($invoice, $payment, $amount, $due, $wasCreditInvoice) {
            $mode = (string) ($payment['payment_mode'] ?? $invoice->payment_mode ?: 'cash');
            $wasCreditOutstanding = $wasCreditInvoice
                && in_array((string) $invoice->payment_state, ['not_paid', 'partial', 'partially_paid'], true);

            $newBalance = max(0.0, round($due - $amount, 2));
            $invoice->payment_mode = $mode;
            if ($newBalance <= 0.009) {
                // Full settlement — tree/list Balance must read 0 after Pay.
                $invoice->balance = 0;
                $invoice->payment_state = 'paid';
                if ($invoice->is_debit_note || $invoice->is_credit_note) {
                    $invoice->status = 'paid';
                }
            } else {
                // Credit notes keep signed remaining balance.
                $invoice->balance = $invoice->is_credit_note
                    ? round(-1 * $newBalance, 2)
                    : $newBalance;
                $invoice->payment_state = 'partially_paid';
            }
            // Verification is done only when the user clicks Verify; do not auto-verify on pay.
            // The payment replaces the rebill snapshot: the paid state is current again.
            $invoice->rebill_snapshot = null;
            $invoice->save();

            if ($wasCreditOutstanding && $invoice->pharmacy_customer_id) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($invoice->pharmacy_customer_id);
                $customer?->syncCreditCountersFromInvoices();
            }

            return $invoice->fresh(['lines', 'customer']) ?? $invoice;
        });
    }

    /**
     * @param  array{
     *     started_at?: string|null,
     *     ended_at?: string|null,
     *     total_break_seconds?: int|float|string|null,
     *     breaks?: list<array{started_at?: string|null, ended_at?: string|null, duration_seconds?: int|float|string|null, note?: string|null}>
     * }|null  $timing
     */
    public function post(CustomerInvoice $invoice, ?User $user = null, ?array $timing = null): CustomerInvoice
    {
        $invoice = $invoice->fresh('lines') ?? $invoice;

        // A customer/B2B bill parked on holding is a frozen source row: the
        // holding bill is the one that gets posted/paid.
        if ($invoice->is_holding_invoice
            && $invoice->state === 'moved_to_holding'
            && ! $invoice->holding_is_open) {
            throw ValidationException::withMessages([
                'state' => 'This bill is read-only because it was moved to a holding invoice.',
            ]);
        }

        $this->recalculate($invoice);
        $this->assertCreditLimit($invoice);

        return DB::transaction(function () use ($invoice, $user, $timing) {
            // Qty was already taken from stock when the draft/hold bill was saved.
            // Only clear any legacy hold_qty if present.
            foreach ($invoice->lines as $line) {
                if (! $line->entry_stock_id) {
                    continue;
                }
                $stock = EntryStock::query()->lockForUpdate()->find($line->entry_stock_id);
                if (! $stock) {
                    continue;
                }
                if ((float) $stock->hold_qty > 0 && $invoice->is_holding_invoice) {
                    $holdBefore = (float) $stock->hold_qty;
                    $holdAfter = max(0, $holdBefore - (float) $line->qty);
                    $stock->hold_qty = $holdAfter;
                    $stock->save();
                    AuditLogger::stock(
                        $stock,
                        'stock_hold_clear',
                        (float) $stock->stock,
                        (float) $stock->stock,
                        'Holding invoice posted: hold quantity cleared',
                        $invoice->displayNumber(),
                        [
                            'hold_qty_before' => $holdBefore,
                            'hold_qty_after' => $holdAfter,
                        ]
                    );
                }
            }

            $wasHolding = (bool) $invoice->is_holding_invoice;
            $invoice->is_holding_invoice = false;
            $invoice->holding_is_open = false;
            // Holding uses NNNN/YYYY-YY; cash/credit tax invoices use R#### (or A### for B2B).
            if ($wasHolding && preg_match('/^\d{4}\/\d{4}-\d{2}$/', (string) $invoice->invoice_number)) {
                $number = $invoice->isB2bBill()
                    ? CustomerInvoice::nextB2bInvoiceNumber()
                    : CustomerInvoice::nextRegularInvoiceNumber();
                $invoice->invoice_number = $number;
                $invoice->sequence_name = $number;
            }
            $invoice->state = 'posted';
            $invoice->status = $invoice->payment_mode === 'credit' ? 'open' : 'posted';
            // Cash and credit both stay unpaid until Pay is registered.
            $invoice->payment_state = 'not_paid';
            $invoice->balance = (float) $invoice->total;
            // Verification is done only when the user clicks Verify; do not auto-verify on post.
            $invoice->rebill_snapshot = null;
            $invoice->save();

            if ($invoice->payment_mode === 'credit' && $invoice->pharmacy_customer_id) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($invoice->pharmacy_customer_id);
                $customer?->syncCreditCountersFromInvoices();
            }

            $posted = $invoice->fresh(['lines', 'customer']);
            if (
                $posted
                && ! $posted->is_holding_invoice
                && ! $posted->is_packing_invoice
                && ! $posted->is_quotation_invoice
                && ! $posted->is_credit_note
                && ! $posted->is_debit_note
            ) {
                app(CashCreditTimerLogService::class)->recordForInvoice($posted, $user, timing: $timing);
            }

            return $posted;
        });
    }

    protected function assertStaffPassword(User $user, string $password): void
    {
        if (! $user->verifyStaffPassword($password)) {
            throw ValidationException::withMessages(['password' => 'Invalid Staff Password.']);
        }
    }

    /**
     * Identify verifying staff from the staff password only.
     */
    protected function resolveStaffByPassword(string $password): User
    {
        $staff = User::findByStaffPassword($password);
        if (! $staff) {
            throw ValidationException::withMessages([
                'password' => 'Invalid Staff Password.',
            ]);
        }

        return $staff;
    }
}
