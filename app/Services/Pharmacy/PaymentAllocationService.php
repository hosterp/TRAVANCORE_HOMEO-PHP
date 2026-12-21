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
                    ->orWhere('is_credit_customer', true)
                    ->orWhereHas('customer', function ($customer) {
                        $customer->where('is_credit_customer', true);
                    });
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
     *
     * When $selectedInvoiceIds is non-empty, only those invoices receive payment
     * (still FIFO among the selected set). All open invoices remain as lines so
     * Grand Total can show the customer's full bill total.
     *
     * @param  list<int>|null  $selectedInvoiceIds
     */
    public function allocateFifo(PartnerPayment $payment, ?array $selectedInvoiceIds = null): PartnerPayment
    {
        if ($payment->state !== 'draft') {
            throw new InvalidArgumentException('Only draft payments can be allocated.');
        }

        $customer = PharmacyCustomer::query()->findOrFail($payment->pharmacy_customer_id);
        $oldBalance = round((float) ($payment->old_balance ?: $customer->old_balance ?: 0), 2);
        // Payment Amount is the total to apply; Use Advance funds it from the customer's advance first.
        $total = round((float) $payment->received_amount, 2);
        $customerAdvance = $payment->use_advance
            ? round((float) ($customer->advance_amount ?? 0), 2)
            : 0.0;
        $remaining = $total;

        $oldPay = 0.0;
        if ($payment->paid_old_balance && $oldBalance > 0) {
            $oldPay = min($remaining, $oldBalance);
            $remaining = round(max(0, $remaining - $oldPay), 2);
        }

        $invoices = $this->openCreditInvoicesForCustomer((int) $customer->id);
        $selectedSet = null;
        if (is_array($selectedInvoiceIds) && $selectedInvoiceIds !== []) {
            $selectedSet = array_fill_keys(array_map('intval', $selectedInvoiceIds), true);
        }

        $payment->lines()->delete();

        foreach ($invoices as $invoice) {
            $due = round((float) $invoice->balance, 2);
            $eligible = $selectedSet === null || isset($selectedSet[(int) $invoice->id]);

            if (! $eligible || $remaining <= 0.004) {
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

        $applied = round($total - $remaining, 2);
        // Use Advance is checked: apply the advance first, cash covers the rest.
        $advanceUsed = $payment->use_advance
            ? min($customerAdvance, $applied)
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
     *
     * @param  list<int>|null  $selectedInvoiceIds
     */
    public function markPaid(PartnerPayment $payment, ?array $selectedInvoiceIds = null): PartnerPayment
    {
        if ($payment->state === 'paid') {
            return $payment->fresh('lines');
        }

        if ($payment->state !== 'draft') {
            throw new InvalidArgumentException('Only draft payments can be marked paid.');
        }

        return DB::transaction(function () use ($payment, $selectedInvoiceIds) {
            $this->allocateFifo($payment, $selectedInvoiceIds);
            $payment->refresh();

            // Settle the old-balance portion and deduct the advance as soon as Pay
            // Bill runs, before confirmation. Both steps are idempotent.
            $customer = PharmacyCustomer::query()->lockForUpdate()->find($payment->pharmacy_customer_id);
            if ($customer) {
                $this->applyOldBalancePayment($payment, $customer);
                $this->applyAdvanceEffect($payment, $customer);
            }

            $payment->state = 'paid';
            $payment->save();

            return $payment->fresh('lines');
        });
    }

    /**
     * Confirm payment: apply FIFO amounts to invoices and adjust customer credit.
     * Re-running confirm on an already-confirmed payment only settles any invoices
     * that were left unpaid (does not adjust customer credit again).
     *
     * @param  list<int>|null  $selectedInvoiceIds
     */
    public function confirm(PartnerPayment $payment, ?array $selectedInvoiceIds = null): PartnerPayment
    {
        return DB::transaction(function () use ($payment, $selectedInvoiceIds): PartnerPayment {
            // Lock and reload so two confirm calls (double click, two workers)
            // read the same current state and the same applied allocations.
            $payment = PartnerPayment::query()->lockForUpdate()->findOrFail($payment->id);
            $alreadyConfirmed = $payment->state === 'confirmed';

            if (! $alreadyConfirmed && ! in_array($payment->state, ['draft', 'paid'], true)) {
                throw new InvalidArgumentException('Only draft or paid payments can be confirmed.');
            }

            if ($payment->state === 'draft') {
                $this->allocateFifo($payment, $selectedInvoiceIds);
            } elseif (! $alreadyConfirmed && $payment->lines()->count() === 0
                && $this->openCreditInvoicesForCustomer((int) $payment->pharmacy_customer_id)->isNotEmpty()) {
                throw new InvalidArgumentException('Paid payments must already have allocation lines.');
            }

            $payment->unsetRelation('lines');
            $lines = $payment->lines()->lockForUpdate()->get();

            foreach ($lines as $line) {
                if (! $line->customer_invoice_id || (float) $line->amount_to_pay <= 0.004) {
                    continue;
                }

                // A line with a stored applied amount already reduced its invoice.
                // Re-confirming only settles lines that were not applied yet.
                if (round((float) ($line->applied_amount ?? 0), 2) > 0.004) {
                    continue;
                }

                $invoice = CustomerInvoice::query()->lockForUpdate()->find($line->customer_invoice_id);
                if (! $invoice) {
                    continue;
                }
                $pay = round(min((float) $line->amount_to_pay, (float) $invoice->balance), 2);
                if ($pay <= 0.004) {
                    continue;
                }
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

                $line->applied_amount = $pay;
                $line->save();
            }

            $customer = PharmacyCustomer::query()->lockForUpdate()->find($payment->pharmacy_customer_id);
            if ($customer) {
                if (! $alreadyConfirmed) {
                    $this->applyOldBalancePayment($payment, $customer);

                    // Idempotent: Pay Bill may already have deducted the advance.
                    $this->applyAdvanceEffect($payment, $customer);
                    $customer->save();
                }

                // Remaining/Used must match unpaid credit invoices after this payment.
                $customer->syncCreditCountersFromInvoices();
            }

            if (! $alreadyConfirmed) {
                $payment->state = 'confirmed';
                $payment->validated_by = $payment->validated_by ?: (auth()->user()?->name ?? 'Administrator');
                $payment->save();
            }

            return $payment->fresh(['lines', 'customer']);
        });
    }

    /**
     * Cancel a payment. Confirmed payments reverse invoice and credit effects.
     */
    public function cancel(PartnerPayment $payment): PartnerPayment
    {
        return DB::transaction(function () use ($payment): PartnerPayment {
            // Lock and reload: a stale model must not hide a confirmed payment
            // from the reversal branch below.
            $payment = PartnerPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->state === 'cancelled') {
                return $payment->fresh(['lines', 'customer']);
            }

            if ($payment->state === 'confirmed') {
                $this->restoreConfirmedPaymentEffects($payment);
            } elseif ($payment->state === 'paid') {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($payment->pharmacy_customer_id);
                if ($customer) {
                    $this->restoreOldBalancePayment($payment, $customer);
                    $this->reverseAdvanceEffect($payment, $customer);
                    $customer->syncCreditCountersFromInvoices();
                }
            }

            $payment->state = 'cancelled';
            $payment->save();

            return $payment->fresh(['lines', 'customer']);
        });
    }

    /**
     * Bounce a cheque and undo its confirmed invoice and customer-balance effects.
     */
    public function bounce(PartnerPayment $payment): PartnerPayment
    {
        return DB::transaction(function () use ($payment): PartnerPayment {
            $payment = PartnerPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->state === 'bounced') {
                return $payment->fresh(['lines', 'customer']);
            }

            if (! in_array($payment->state, ['draft', 'paid', 'confirmed'], true)) {
                throw new InvalidArgumentException('Only draft, paid, or confirmed payments can be bounced.');
            }

            if ($payment->state === 'confirmed') {
                $this->restoreConfirmedPaymentEffects($payment);
            } elseif ($payment->state === 'paid' && $payment->advance_applied) {
                $customer = PharmacyCustomer::query()->lockForUpdate()->find($payment->pharmacy_customer_id);
                if ($customer) {
                    $this->reverseAdvanceEffect($payment, $customer);
                    $customer->syncCreditCountersFromInvoices();
                }
            }

            $payment->state = 'bounced';
            $payment->save();

            return $payment->fresh(['lines', 'customer']);
        });
    }

    /**
     * Reduce the customer's old balance by the part of this payment that settles it.
     * Runs once per payment: `old_balance_paid` records the amount already applied.
     */
    private function applyOldBalancePayment(PartnerPayment $payment, PharmacyCustomer $customer): void
    {
        if (! $payment->paid_old_balance) {
            return;
        }

        if (round((float) ($payment->old_balance_paid ?? 0), 2) > 0.004) {
            return;
        }

        $oldBalance = round((float) ($payment->old_balance ?: $customer->old_balance ?: 0), 2);
        $oldPay = min(round((float) $payment->received_amount, 2), $oldBalance);

        if ($oldPay <= 0.004) {
            return;
        }

        $customer->old_balance = round(max(0, (float) $customer->old_balance - $oldPay), 2);
        $customer->save();

        $payment->old_balance_paid = $oldPay;
        $payment->save();
    }

    /**
     * Give back the old-balance portion a payment already settled.
     */
    private function restoreOldBalancePayment(PartnerPayment $payment, PharmacyCustomer $customer): void
    {
        $oldPaid = round((float) ($payment->old_balance_paid ?? 0), 2);
        if ($oldPaid > 0.004) {
            $customer->old_balance = round((float) $customer->old_balance + $oldPaid, 2);
            $payment->old_balance_paid = 0;
            $payment->save();

            return;
        }

        if (! $payment->paid_old_balance) {
            return;
        }

        $oldPay = min(
            round((float) $payment->received_amount, 2),
            round((float) ($payment->old_balance ?: 0), 2)
        );
        if ($oldPay > 0) {
            $customer->old_balance = round((float) $customer->old_balance + $oldPay, 2);
        }
    }

    private function restoreConfirmedPaymentEffects(PartnerPayment $payment): void
    {
        $payment->loadMissing('lines');

        foreach ($payment->lines as $line) {
            if (! $line->customer_invoice_id) {
                continue;
            }

            // Reverse the amount confirm() actually applied. Rows saved before
            // applied_amount existed (or created confirmed in old code) fall
            // back to the allocated amount.
            $applied = round((float) ($line->applied_amount ?? 0), 2);
            if ($applied <= 0.004) {
                $applied = round((float) $line->amount_to_pay, 2);
            }
            if ($applied <= 0.004) {
                continue;
            }

            $invoice = CustomerInvoice::query()->lockForUpdate()->find($line->customer_invoice_id);
            if (! $invoice) {
                continue;
            }

            $invoice->balance = round((float) $invoice->balance + $applied, 2);
            if ($invoice->balance >= ((float) $invoice->total - 0.009)) {
                $invoice->balance = round((float) $invoice->total, 2);
                $invoice->payment_state = 'not_paid';
                $invoice->status = $invoice->state === 'posted' ? 'posted' : $invoice->status;
            } else {
                $invoice->payment_state = 'partial';
                $invoice->status = 'partial';
            }
            $invoice->save();

            // Mark the allocation as reversed so it can never be applied again.
            $line->applied_amount = 0;
            $line->save();
        }

        $customer = PharmacyCustomer::query()->lockForUpdate()->find($payment->pharmacy_customer_id);
        if (! $customer) {
            return;
        }

        $this->restoreOldBalancePayment($payment, $customer);

        $this->reverseAdvanceEffect($payment, $customer);
        $customer->save();
        $customer->syncCreditCountersFromInvoices();
    }

    /**
     * Apply this payment's advance movement to the customer exactly once.
     */
    private function applyAdvanceEffect(PartnerPayment $payment, PharmacyCustomer $customer): void
    {
        if ($payment->advance_applied) {
            return;
        }

        $advanceUsed = round((float) ($payment->advance_used ?? 0), 2);
        $advanceCreated = round((float) ($payment->advance_amt ?? 0), 2);
        $customer->advance_amount = round(max(0, (float) ($customer->advance_amount ?? 0) - $advanceUsed + $advanceCreated), 2);
        $customer->save();

        $payment->advance_applied = true;
        $payment->save();
    }

    /**
     * Undo this payment's advance movement on cancel/bounce.
     */
    private function reverseAdvanceEffect(PartnerPayment $payment, PharmacyCustomer $customer): void
    {
        if (! $payment->advance_applied) {
            return;
        }

        $advanceUsed = round((float) ($payment->advance_used ?? 0), 2);
        $advanceCreated = round((float) ($payment->advance_amt ?? 0), 2);
        $customer->advance_amount = round(max(0, (float) ($customer->advance_amount ?? 0) + $advanceUsed - $advanceCreated), 2);
        $customer->save();

        $payment->advance_applied = false;
        $payment->save();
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
