<?php

namespace App\Services\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * FIFO allocation of customer payments across unpaid credit invoices.
 */
class PaymentAllocationService
{
    /**
     * Open unpaid credit invoices for a customer (oldest first).
     *
     * @return EloquentCollection<int, CustomerInvoice>
     */
    public function openCreditInvoicesForCustomer(int $customerId): EloquentCollection
    {
        return CustomerInvoice::query()
            ->with('responsiblePerson')
            ->where('pharmacy_customer_id', $customerId)
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->whereIn('state', ['draft', 'posted', 'partial'])
            ->where(function ($q) {
                $q->where('payment_mode', 'credit')
                    ->orWhere('is_credit_customer', true);
            })
            ->where('balance', '>', 0)
            ->where(function ($q) {
                $q->whereNull('payment_state')
                    ->orWhereNotIn('payment_state', ['paid', 'reversed']);
            })
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Allocate received_amount across unpaid credit invoices (oldest first).
     */
    public function allocateFifo(PartnerPayment $payment): PartnerPayment
    {
        if ($payment->state !== 'draft') {
            throw new InvalidArgumentException('Only draft payments can be allocated.');
        }

        $customer = PharmacyCustomer::query()->findOrFail($payment->pharmacy_customer_id);
        $oldBalance = round((float) ($payment->old_balance ?: $customer->old_balance ?: 0), 2);
        // Payment Amount already includes advance when Use Advance is checked in the UI.
        $received = round((float) $payment->received_amount, 2);
        $customerAdvance = $payment->use_advance
            ? round((float) ($customer->advance_amount ?? 0), 2)
            : 0.0;
        $cashPortion = max(0, round($received - $customerAdvance, 2));
        $remaining = $received;

        $oldPay = 0.0;
        if ($payment->paid_old_balance && $oldBalance > 0) {
            $oldPay = min($remaining, $oldBalance);
            $remaining = round(max(0, $remaining - $oldPay), 2);
        }

        $invoices = $this->openCreditInvoicesForCustomer((int) $customer->id);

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

        $applied = round($received - $remaining, 2);
        $advanceUsed = $payment->use_advance
            ? min($customerAdvance, max(0, round($applied - $cashPortion, 2)))
            : 0.0;
        // Remaining pool may still hold unused customer advance; only surplus cash becomes new advance.
        $unusedAdvance = max(0, round($customerAdvance - $advanceUsed, 2));
        $leftoverCash = max(0, round($remaining - $unusedAdvance, 2));

        $payment->old_balance = $oldBalance;
        $payment->advance_amt = $leftoverCash;
        $payment->advance_used = $advanceUsed;
        $payment->save();

        return $payment->fresh('lines');
    }

    /**
     * Pay Bill: allocate FIFO lines and move payment status to paid.
     */
    public function markPaid(PartnerPayment $payment): PartnerPayment
    {
        if ($payment->state === 'paid') {
            return $payment->fresh('lines');
        }

        if ($payment->state !== 'draft') {
            throw new InvalidArgumentException('Only draft payments can be marked paid.');
        }

        $this->allocateFifo($payment);
        $payment->refresh();
        $payment->state = 'paid';
        $payment->save();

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

            if (! in_array($payment->state, ['draft', 'paid'], true)) {
                throw new InvalidArgumentException('Only draft or paid payments can be confirmed.');
            }

            if ($payment->state === 'draft') {
                $this->allocateFifo($payment);
                $payment->refresh();
            } elseif ($payment->lines()->count() === 0) {
                throw new InvalidArgumentException('Paid payments must already have allocation lines.');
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
            if ($customer) {
                if ($payment->paid_old_balance) {
                    $oldPay = min(
                        round((float) $payment->received_amount, 2),
                        round((float) ($payment->old_balance ?: $customer->old_balance ?: 0), 2)
                    );
                    if ($oldPay > 0) {
                        $customer->old_balance = round(max(0, (float) $customer->old_balance - $oldPay), 2);
                    }
                }

                if ($applied > 0) {
                    $customer->credit_used_amount = round(max(0, (float) $customer->credit_used_amount - $applied), 2);
                    $remaining = (float) $customer->credit_remaining_amount + $applied;
                    $limit = (float) ($customer->credit_limit_amount ?: $customer->credit_limit ?: 0);
                    if ($limit > 0) {
                        $remaining = min($remaining, $limit);
                    }
                    $customer->credit_remaining_amount = round($remaining, 2);
                }

                $advanceUsed = round((float) ($payment->advance_used ?? 0), 2);
                $advanceCreated = round((float) ($payment->advance_amt ?? 0), 2);
                $customer->advance_amount = round(max(0, (float) ($customer->advance_amount ?? 0) - $advanceUsed + $advanceCreated), 2);

                $customer->save();
            }

            $payment->state = 'confirmed';
            $payment->validated_by = $payment->validated_by ?: (auth()->user()?->name ?? 'Administrator');
            $payment->save();

            return $payment->fresh(['lines', 'customer']);
        });
    }

    /**
     * Cancel a payment. Confirmed payments reverse invoice and credit effects.
     */
    public function cancel(PartnerPayment $payment): PartnerPayment
    {
        return DB::transaction(function () use ($payment) {
            if ($payment->state === 'cancelled') {
                return $payment;
            }

            if ($payment->state === 'confirmed') {
                $restored = 0.0;
                foreach ($payment->lines as $line) {
                    if (! $line->customer_invoice_id || (float) $line->amount_to_pay <= 0.004) {
                        continue;
                    }
                    $invoice = CustomerInvoice::query()->lockForUpdate()->find($line->customer_invoice_id);
                    if (! $invoice) {
                        continue;
                    }
                    $restore = round((float) $line->amount_to_pay, 2);
                    $invoice->balance = round((float) $invoice->balance + $restore, 2);
                    if ($invoice->balance >= ((float) $invoice->total - 0.009)) {
                        $invoice->balance = round((float) $invoice->total, 2);
                        $invoice->payment_state = 'not_paid';
                        $invoice->status = $invoice->state === 'posted' ? 'posted' : $invoice->status;
                    } else {
                        $invoice->payment_state = 'partial';
                        $invoice->status = 'partial';
                    }
                    $invoice->save();
                    $restored += $restore;
                }

                $customer = PharmacyCustomer::query()->lockForUpdate()->find($payment->pharmacy_customer_id);
                if ($customer) {
                    if ($payment->paid_old_balance) {
                        $oldPay = min(
                            round((float) $payment->received_amount, 2),
                            round((float) ($payment->old_balance ?: 0), 2)
                        );
                        if ($oldPay > 0) {
                            $customer->old_balance = round((float) $customer->old_balance + $oldPay, 2);
                        }
                    }

                    if ($restored > 0) {
                        $customer->credit_used_amount = round((float) $customer->credit_used_amount + $restored, 2);
                        $customer->credit_remaining_amount = round(max(0, (float) $customer->credit_remaining_amount - $restored), 2);
                    }

                    $advanceUsed = round((float) ($payment->advance_used ?? 0), 2);
                    $advanceCreated = round((float) ($payment->advance_amt ?? 0), 2);
                    $customer->advance_amount = round(max(0, (float) ($customer->advance_amount ?? 0) + $advanceUsed - $advanceCreated), 2);

                    $customer->save();
                }
            }

            $payment->state = 'cancelled';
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
