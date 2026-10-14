<?php

namespace App\Services\Pharmacy;

use App\Models\CashCreditTimerBreak;
use App\Models\CashCreditTimerLog;
use App\Models\CashCreditTimerUserTiming;
use App\Models\CustomerInvoice;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class CashCreditTimerLogService
{
    /**
     * Record a completed billing session for a cash/credit customer invoice.
     *
     * @param  array{
     *     started_at?: string|null,
     *     ended_at?: string|null,
     *     total_break_seconds?: int|float|string|null,
     *     breaks?: list<array{started_at?: string|null, ended_at?: string|null, duration_seconds?: int|float|string|null, note?: string|null}>
     * }|null  $timing
     */
    public function recordForInvoice(
        CustomerInvoice $invoice,
        ?User $user = null,
        ?CarbonInterface $startedAt = null,
        ?CarbonInterface $endedAt = null,
        ?array $timing = null,
    ): CashCreditTimerLog {
        $user ??= auth()->user();
        $endedAt = $this->resolveTimestamp($timing['ended_at'] ?? null) ?? $endedAt ?? now();
        $startedAt = $this->resolveTimestamp($timing['started_at'] ?? null)
            ?? $startedAt
            ?? $endedAt->copy()->subSeconds(max(1, (int) ($invoice->id % 60) + 5));

        if ($startedAt->greaterThan($endedAt)) {
            $startedAt = $endedAt->copy()->subSecond();
        }

        $breaks = $this->normalizedBreaks($timing['breaks'] ?? []);
        $breakSeconds = (int) ($timing['total_break_seconds'] ?? 0);
        if ($breakSeconds <= 0 && $breaks !== []) {
            $breakSeconds = (int) collect($breaks)->sum('duration_seconds');
        }

        $elapsed = max(0, (int) $startedAt->diffInSeconds($endedAt, true));
        $duration = max(0, $elapsed - max(0, $breakSeconds));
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
            'breaks_count' => count($breaks),
            'total_break_seconds' => max(0, $breakSeconds),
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
            'break_seconds' => max(0, $breakSeconds),
            'work_duration_seconds' => $duration,
        ]);

        foreach ($breaks as $break) {
            CashCreditTimerBreak::query()->create([
                'cash_credit_timer_log_id' => $log->id,
                'user_id' => $user?->id,
                'user_name' => $userName,
                'started_at' => $break['started_at'],
                'ended_at' => $break['ended_at'],
                'duration_seconds' => $break['duration_seconds'],
                'note' => $break['note'],
            ]);
        }

        return $log->fresh(['userTimings', 'breaks']);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     started_at?: string|null,
     *     ended_at?: string|null,
     *     total_break_seconds?: int,
     *     breaks?: list<array{started_at: ?CarbonInterface, ended_at: ?CarbonInterface, duration_seconds: int, note: ?string}>
     * }|null
     */
    public function timingFromRequest(array $input): ?array
    {
        $started = $this->resolveTimestamp($input['timer_started_at'] ?? null);
        $ended = $this->resolveTimestamp($input['timer_ended_at'] ?? null);

        if (! $started && ! $ended && empty($input['timer_breaks_json'])) {
            return null;
        }

        $breaksRaw = $input['timer_breaks_json'] ?? '[]';
        $decoded = is_string($breaksRaw) ? json_decode($breaksRaw, true) : $breaksRaw;
        if (! is_array($decoded)) {
            $decoded = [];
        }

        return [
            'started_at' => $started?->toIso8601String(),
            'ended_at' => $ended?->toIso8601String(),
            'total_break_seconds' => max(0, (int) ($input['timer_break_seconds'] ?? 0)),
            'breaks' => $decoded,
        ];
    }

    private function resolveTimestamp(mixed $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<array{started_at: ?CarbonInterface, ended_at: ?CarbonInterface, duration_seconds: int, note: ?string}>
     */
    private function normalizedBreaks(mixed $breaks): array
    {
        if (! is_array($breaks)) {
            return [];
        }

        $normalized = [];
        foreach ($breaks as $break) {
            if (! is_array($break)) {
                continue;
            }

            $started = $this->resolveTimestamp($break['started_at'] ?? null);
            $ended = $this->resolveTimestamp($break['ended_at'] ?? null);
            $duration = (int) ($break['duration_seconds'] ?? 0);
            if ($duration <= 0 && $started && $ended) {
                $duration = max(0, (int) $started->diffInSeconds($ended, true));
            }
            if ($duration <= 0 && ! $started && ! $ended) {
                continue;
            }

            $normalized[] = [
                'started_at' => $started,
                'ended_at' => $ended,
                'duration_seconds' => max(0, $duration),
                'note' => isset($break['note']) ? (string) $break['note'] : 'Hold',
            ];
        }

        return $normalized;
    }
}
