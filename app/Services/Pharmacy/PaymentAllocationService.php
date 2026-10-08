<?php

namespace App\Services\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * FIFO allocation of customer payments across unpaid credit invoices.
 */
class PaymentAllocationService
{
    /**
     * Allocate received_amount across unpaid credit invoices (oldest first).
     */
    public function allocateFifo(PartnerPayment $payment): PartnerPayment
    {
        if ($payment->state !== 'draft') {
            throw new InvalidArgumentException('Only draft payments can be allocated.');
        }

        $customer = PharmacyCustomer::query()->findOrFail($payment->pharmacy_customer_id);
        $remaining = round((float) $payment->received_amount, 2);

        $invoices = CustomerInvoice::query()
            ->where('pharmacy_customer_id', $customer->id)
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('state', 'posted')
            ->where(function ($q) {
                $q->where('payment_mode', 'credit')
                    ->orWhere('is_credit_customer', true);
            })
            ->where('balance', '>', 0)
            ->whereNotIn('payment_state', ['paid', 'reversed'])
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        $payment->lines()->delete();

        foreach ($invoices as $invoice) {
            $due = round((float) $invoice->balance, 2);
            if ($remaining <= 0.004) {
                $payment->lines()->create([
                    'customer_invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'total' => (float) $invoice->total,
                    'balance_due' => $due,
                    'amount_to_pay' => 0,
                    'balance_after' => $due,
                    'selected' => false,
                ]);

                continue;
            }

            $pay = min($due, $remaining);
            $payment->lines()->create([
                'customer_invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'total' => (float) $invoice->total,
                'balance_due' => $due,
                'amount_to_pay' => round($pay, 2),
                'balance_after' => round($due - $pay, 2),
                'selected' => $pay > 0.004,
            ]);
            $remaining = round($remaining - $pay, 2);
        }

        return $payment->fresh('lines');
    }

    /**
     * Confirm payment: apply FIFO amounts to invoices and adjust customer credit.
     */
    public function confirm(PartnerPayment $payment): PartnerPayment
    {
        return DB::transaction(function () use ($payment) {
            if ($payment->state === 'confirmed') {
                return $payment;
            }

            if ($payment->state !== 'draft') {
                throw new InvalidArgumentException('Only draft payments can be confirmed.');
            }

            if ($payment->lines()->count() === 0) {
                $this->allocateFifo($payment);
                $payment->refresh();
            }

            $applied = 0.0;
            foreach ($payment->lines as $line) {
                if (! $line->customer_invoice_id || (float) $line->amount_to_pay <= 0.004) {
                    continue;
                }
                $invoice = CustomerInvoice::query()->lockForUpdate()->find($line->customer_invoice_id);
                if (! $invoice) {
                    continue;
                }
                $pay = min((float) $line->amount_to_pay, (float) $invoice->balance);
                $invoice->balance = round(max(0, (float) $invoice->balance - $pay), 2);
                if ($invoice->balance <= 0.009) {
                    $invoice->balance = 0;
                    $invoice->payment_state = 'paid';
                    $invoice->status = 'paid';
                } else {
                    $invoice->payment_state = 'partial';
                    $invoice->status = 'partial';
                }
                $invoice->save();
                $applied += $pay;
            }

            $customer = PharmacyCustomer::query()->lockForUpdate()->find($payment->pharmacy_customer_id);
            if ($customer && $applied > 0) {
                $customer->credit_used_amount = round(max(0, (float) $customer->credit_used_amount - $applied), 2);
                $remaining = (float) $customer->credit_remaining_amount + $applied;
                $limit = (float) ($customer->credit_limit_amount ?: $customer->credit_limit ?: 0);
                if ($limit > 0) {
                    $remaining = min($remaining, $limit);
                }
                $customer->credit_remaining_amount = round($remaining, 2);
                $customer->save();
            }

            $payment->state = 'confirmed';
            $payment->save();

            return $payment->fresh(['lines', 'customer']);
        });
    }

    /** @deprecated Use allocateFifo() */
    public function syncLinesAndAllocate(PartnerPayment $payment): PartnerPayment
    {
        return $this->allocateFifo($payment);
    }

    /** @deprecated Use allocateFifo() */
    public function allocate(PartnerPayment $payment): PartnerPayment
    {
        return $this->allocateFifo($payment);
    }
}
