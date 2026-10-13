<?php

namespace App\Services\Pharmacy;

use App\Models\ChequeEntry;
use App\Models\PartnerPayment;

/**
 * Keep cheque_entries in sync with cheque-mode customer payments.
 */
class ChequePaymentSyncService
{
    public function syncFromPartnerPayment(PartnerPayment $payment): ?ChequeEntry
    {
        if (! $payment->isCheque()) {
            $this->detachForPayment($payment);

            return null;
        }

        $cheque = ChequeEntry::query()->firstOrNew([
            'partner_payment_id' => $payment->id,
        ]);

        if (! $cheque->exists || blank($cheque->name)) {
            $cheque->name = $this->nextChequeName();
        }

        $cheque->fill([
            'cheque_no' => $payment->cheque_no ?: ($cheque->cheque_no ?: $payment->name),
            'pharmacy_customer_id' => $payment->pharmacy_customer_id,
            'cheque_amount' => round((float) $payment->received_amount, 2),
            'cheque_date' => $payment->cheque_date,
            'deposit_date' => $payment->deposit_date,
            'bank_detail_id' => $payment->bank_detail_id,
            'branch' => $payment->cheque_branch,
            'ifsc' => $payment->cheque_ifsc,
            'state' => $this->mapPaymentStateToChequeState($payment),
        ]);
        $cheque->save();

        return $cheque->fresh();
    }

    public function detachForPayment(PartnerPayment $payment): void
    {
        ChequeEntry::query()
            ->where('partner_payment_id', $payment->id)
            ->delete();
    }

    private function mapPaymentStateToChequeState(PartnerPayment $payment): string
    {
        return match (strtolower((string) $payment->state)) {
            'draft' => 'draft',
            'paid' => 'posted',
            'confirmed' => $payment->deposit_date ? 'cleared' : 'paid',
            'bounced' => 'bounced',
            'cancelled' => 'cancelled',
            default => 'draft',
        };
    }

    private function nextChequeName(): string
    {
        $next = (int) ChequeEntry::query()->count() + 1;

        return 'CHQ/'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
