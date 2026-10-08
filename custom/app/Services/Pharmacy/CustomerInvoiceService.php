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
            $unit = (float) ($line->unit_p ?: $line->mrp);
            $calc = $this->gst->lineTotals($unit, (float) $line->qty, (float) $line->discount_percent, (float) $line->tax_percent, $invoice->gst_type ?: 'minus');
            $line->unit_tp = $calc['base'] / max(1, (float) $line->qty);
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
            return;
        }
        $available = (float) $customer->credit_remaining_amount;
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
        if (! $user->verifyStaffPassword($password)) {
            throw ValidationException::withMessages(['password' => 'Invalid Staff Password.']);
        }

        return DB::transaction(function () use ($invoice) {
            $invoice->is_holding_invoice = true;
            $invoice->holding_is_open = true;
            $invoice->sequence_name = 'HOLD/'.str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT).'/'.now()->format('Y');
            $invoice->invoice_number = $invoice->sequence_name;
            $invoice->state = 'holding';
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

            return $invoice;
        });
    }

    public function verifyAndPost(CustomerInvoice $invoice, User $user, string $password): CustomerInvoice
    {
        if (! $user->verifyStaffPassword($password)) {
            throw ValidationException::withMessages(['password' => 'Invalid Staff Password.']);
        }

        $this->recalculate($invoice->fresh('lines'));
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
                $customer->credit_used_amount = (float) $customer->credit_used_amount + (float) $invoice->total;
                $customer->credit_remaining_amount = max(0, (float) $customer->credit_remaining_amount - (float) $invoice->total);
                $customer->save();
            }

            $invoice->is_holding_invoice = false;
            $invoice->holding_is_open = false;
            $invoice->state = 'posted';
            $invoice->status = 'posted';
            $invoice->payment_state = $invoice->payment_mode === 'credit' ? 'not_paid' : 'paid';
            $invoice->staff_verified_at = now();
            $invoice->verified_by = $user->id;
            $invoice->save();

            return $invoice;
        });
    }
}