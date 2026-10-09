<?php

namespace App\Services\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerInvoiceService
{
    public function __construct(private readonly GstCalculator $gst) {}

    public function recalculate(CustomerInvoice $invoice): CustomerInvoice
    {
        $subtotal = 0.0;
        $taxTotal = 0.0;
        foreach ($invoice->lines as $line) {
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
        $expense = (float) $invoice->expense;
        $invoice->subtotal = round($subtotal, 2);
        $invoice->tax_total = round($taxTotal, 2);
        $invoice->cgst = round($taxTotal / 2, 2);
        $invoice->sgst = round($taxTotal / 2, 2);
        $invoice->total = round($subtotal + $taxTotal + $expense, 2);
        if ($invoice->payment_mode === 'credit') {
            $invoice->balance = $invoice->total;
        } else {
            $invoice->balance = 0;
        }
        $invoice->save();

        return $invoice->fresh('lines');
    }

    public function assertCreditLimit(CustomerInvoice $invoice): void
    {
        if ($invoice->payment_mode !== 'credit') {
            return;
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

    public function saveAsHolding(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        $this->assertStaffPassword($user, $password);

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

        return DB::transaction(function () use ($invoice) {
            $invoice->is_holding_invoice = true;
            $invoice->holding_is_open = true;
            $invoice->sequence_name = 'HOLD/'.str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT).'/'.now()->format('Y');
            $invoice->invoice_number = $invoice->sequence_name;
            $invoice->state = 'holding';
            $invoice->status = 'holding';
            $invoice->save();

            foreach ($invoice->lines as $line) {
                if ($line->entry_stock_id) {
                    $stock = EntryStock::query()->lockForUpdate()->find($line->entry_stock_id);
                    if ($stock) {
                        $stock->hold_qty = (float) $stock->hold_qty + (float) $line->qty;
                        $stock->save();
                    }
                }
            }

            return $invoice->fresh('lines');
        });
    }

    /**
     * Cancel a posted/paid customer invoice: restore stock and reverse credit usage.
     */
    public function cancel(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        $this->assertStaffPassword($user, $password);

        $invoice = $invoice->fresh('lines') ?? $invoice;
        $isPosted = $invoice->state === 'posted';
        $isPaid = ($invoice->payment_state ?? '') === 'paid' || $invoice->state === 'paid';

        if (! $isPosted && ! $isPaid) {
            throw ValidationException::withMessages([
                'cancel' => 'Only posted or paid invoices can be cancelled.',
            ]);
        }
        if ($invoice->state === 'cancelled') {
            throw ValidationException::withMessages([
                'cancel' => 'Invoice is already cancelled.',
            ]);
        }

        return DB::transaction(function () use ($invoice) {
            foreach ($invoice->lines as $line) {
                if (! $line->entry_stock_id) {
                    continue;
                }
                $stock = EntryStock::query()->lockForUpdate()->find($line->entry_stock_id);
                if ($stock) {
                    $stock->stock = (float) $stock->stock + (float) $line->qty;
                    $stock->save();
                }
            }

            if ($invoice->payment_mode === 'credit' && $invoice->pharmacy_customer_id) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($invoice->pharmacy_customer_id);
                if ($customer) {
                    $customer->credit_used_amount = max(
                        0.0,
                        round((float) $customer->credit_used_amount - (float) $invoice->total, 2)
                    );
                    $customer->credit_remaining_amount = max(
                        0.0,
                        round($customer->creditLimitValue() - (float) $customer->credit_used_amount, 2)
                    );
                    $customer->save();
                }
            }

            $invoice->state = 'cancelled';
            $invoice->status = 'cancelled';
            $invoice->payment_state = 'cancelled';
            $invoice->balance = 0;
            $invoice->save();

            return $invoice->fresh('lines');
        });
    }

    /** @deprecated Use saveAsHolding() */
    public function holdBill(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        return $this->saveAsHolding($invoice->fresh('lines'), $user, $password);
    }

    public function verifyAndPost(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        $this->assertStaffPassword($user, $password);

        return $this->post($invoice->fresh('lines'), $user);
    }

    /** Alias used by Pharmacy CustomerInvoiceController. */
    public function verify(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        return $this->verifyAndPost($invoice, $user, $password);
    }

    public function post(CustomerInvoice $invoice, ?User $user = null): CustomerInvoice
    {
        $invoice = $invoice->fresh('lines') ?? $invoice;
        $this->recalculate($invoice);
        $this->assertCreditLimit($invoice);

        return DB::transaction(function () use ($invoice, $user) {
            foreach ($invoice->lines as $line) {
                if (! $line->entry_stock_id) {
                    continue;
                }
                $stock = EntryStock::query()->lockForUpdate()->find($line->entry_stock_id);
                if (! $stock || $stock->availableQty() < (float) $line->qty) {
                    throw ValidationException::withMessages([
                        'stock' => 'Insufficient available stock for '.$line->batch,
                    ]);
                }
                if ($invoice->is_holding_invoice) {
                    $stock->hold_qty = max(0, (float) $stock->hold_qty - (float) $line->qty);
                }
                $stock->stock = (float) $stock->stock - (float) $line->qty;
                $stock->save();
            }

            if ($invoice->payment_mode === 'credit' && $invoice->pharmacy_customer_id) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($invoice->pharmacy_customer_id);
                $customer->credit_used_amount = round((float) $customer->credit_used_amount + (float) $invoice->total, 2);
                $customer->credit_remaining_amount = max(0.0, round($customer->creditLimitValue() - (float) $customer->credit_used_amount, 2));
                $customer->save();
            }

            $invoice->is_holding_invoice = false;
            $invoice->holding_is_open = false;
            $invoice->state = 'posted';
            $invoice->status = 'posted';
            $invoice->payment_state = $invoice->payment_mode === 'credit' ? 'not_paid' : 'paid';
            $invoice->staff_verified_at = now();
            if ($user) {
                $invoice->verified_by = $user->id;
            }
            $invoice->save();

            return $invoice->fresh('lines');
        });
    }

    protected function assertStaffPassword(User $user, string $password): void
    {
        if (! $user->verifyStaffPassword($password)) {
            throw ValidationException::withMessages(['password' => 'Invalid Staff Password.']);
        }
    }
}
