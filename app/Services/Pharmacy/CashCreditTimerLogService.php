<?php

namespace App\Services\Pharmacy;

use App\Models\CashCreditTimerLog;
use App\Models\CashCreditTimerUserTiming;
use App\Models\CustomerInvoice;
use App\Models\User;
use Carbon\CarbonInterface;

class CashCreditTimerLogService
{
    /**
     * Record a completed billing session for a cash/credit customer invoice.
     */
    public function recordForInvoice(
        CustomerInvoice $invoice,
        ?User $user = null,
        ?CarbonInterface $startedAt = null,
        ?CarbonInterface $endedAt = null,
    ): CashCreditTimerLog {
        $user ??= auth()->user();
        $endedAt ??= now();
        $startedAt ??= $endedAt->copy()->subSeconds(max(1, (int) ($invoice->id % 60) + 5));
        $duration = max(0, $endedAt->diffInSeconds($startedAt));
        $userName = $user?->name ?: 'System';

        $year = (int) ($endedAt->format('Y'));
        $invoiceRef = sprintf('INV/%d/%05d', $year, (int) $invoice->id);

        $log = CashCreditTimerLog::query()->create([
            'invoice_ref' => $invoiceRef,
            'customer_invoice_id' => $invoice->id,
            'customer_name' => $invoice->customer?->name
                ?: ($invoice->phone_no ? 'Walk-in ('.$invoice->phone_no.')' : 'Walk-in'),
            'all_users_on_bill' => $userName,
            'worked_by_user_id' => $user?->id,
            'worked_by_name' => $userName,
            'started_by_user_id' => $user?->id,
            'started_by_name' => $userName,
            'completed_by_user_id' => $user?->id,
            'completed_by_name' => $userName,
            'billing_stage' => 'Full Billing',
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'breaks_count' => 0,
            'total_break_seconds' => 0,
            'work_duration_seconds' => $duration,
            'status' => 'done',
        ]);

        CashCreditTimerUserTiming::query()->create([
            'cash_credit_timer_log_id' => $log->id,
            'invoice_no' => $log->displayNumber(),
            'user_id' => $user?->id,
            'user_name' => $userName,
            'role' => 'Started',
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'break_seconds' => 0,
            'work_duration_seconds' => $duration,
        ]);

        return $log->fresh(['userTimings', 'breaks']);
    }
}
