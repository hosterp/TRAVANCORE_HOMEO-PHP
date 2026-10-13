<?php

namespace App\Services\Pharmacy;

use App\Models\PartnerPayment;
use App\Models\PartnerPaymentLine;
use App\Models\PharmacyCustomer;
use Illuminate\Support\Collection;

class CustomerPaymentHistoryService
{
    /**
     * @return array{
     *     customer: PharmacyCustomer|null,
     *     receipts: Collection<int, PartnerPayment>,
     *     lineHistory: Collection<int, PartnerPaymentLine>,
     *     totalAmount: float,
     *     balanceAmount: float
     * }
     */
    public function forCustomer(?PharmacyCustomer $customer): array
    {
        if (! $customer) {
            return [
                'customer' => null,
                'receipts' => collect(),
                'lineHistory' => collect(),
                'totalAmount' => 0.0,
                'balanceAmount' => 0.0,
            ];
        }

        $receipts = PartnerPayment::query()
            ->with(['customer', 'responsiblePerson', 'lines'])
            ->where('pharmacy_customer_id', $customer->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $lineHistory = PartnerPaymentLine::query()
            ->with(['payment', 'invoice'])
            ->whereHas('payment', fn ($q) => $q->where('pharmacy_customer_id', $customer->id))
            ->where('selected', true)
            ->where('amount_to_pay', '>', 0)
            ->orderByDesc('id')
            ->get();

        $totalAmount = round((float) $receipts->sum(function (PartnerPayment $payment): float {
            $lineTotal = (float) $payment->lines->sum('total');

            return $lineTotal > 0 ? $lineTotal : (float) $payment->received_amount;
        }), 2);

        $balanceAmount = round((float) $receipts->sum(function (PartnerPayment $payment): float {
            $after = (float) $payment->lines->where('selected', true)->sum('balance_after');
            if ($payment->lines->where('selected', true)->isNotEmpty()) {
                return $after;
            }

            return max(0, (float) $payment->lines->sum('total') - (float) $payment->received_amount);
        }), 2);

        if ($receipts->isEmpty()) {
            $balanceAmount = round((float) ($customer->old_balance ?? 0), 2);
        }

        return [
            'customer' => $customer,
            'receipts' => $receipts,
            'lineHistory' => $lineHistory,
            'totalAmount' => $totalAmount,
            'balanceAmount' => $balanceAmount,
        ];
    }
}
