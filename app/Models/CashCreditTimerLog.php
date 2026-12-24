<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\CashCreditTimerLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CashCreditTimerLog extends Model implements AuditableContract
{
    use Auditable;

    /** @use HasFactory<CashCreditTimerLogFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'invoice_ref',
        'customer_invoice_id',
        'customer_name',
        'all_users_on_bill',
        'worked_by_user_id',
        'worked_by_name',
        'started_by_user_id',
        'started_by_name',
        'completed_by_user_id',
        'completed_by_name',
        'billing_stage',
        'started_at',
        'ended_at',
        'breaks_count',
        'total_break_seconds',
        'work_duration_seconds',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'breaks_count' => 'integer',
            'total_break_seconds' => 'integer',
            'work_duration_seconds' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CashCreditTimerLog $log): void {
            if ($log->name) {
                return;
            }

            $log->name = static::nextName(
                $log->started_at?->toDateString()
                    ?? $log->ended_at?->toDateString()
                    ?? now()->toDateString()
            );
        });
    }

    public static function financialYearLabel(?string $date = null): string
    {
        $timestamp = strtotime($date ?: now()->toDateString());
        $year = (int) date('Y', $timestamp);
        $month = (int) date('n', $timestamp);

        if ($month >= 4) {
            return sprintf('%d-%02d', $year, ($year + 1) % 100);
        }

        return sprintf('%d-%02d', $year - 1, $year % 100);
    }

    /**
     * Next timer-log number for the financial year (e.g. 0448/2026-27).
     */
    public static function nextName(?string $date = null): string
    {
        $fy = static::financialYearLabel($date);
        $suffix = '/'.$fy;

        return DB::transaction(function () use ($suffix): string {
            $existing = static::query()
                ->where('name', 'like', '%'.$suffix)
                ->lockForUpdate()
                ->pluck('name');

            $max = 0;
            foreach ($existing as $name) {
                if (! preg_match('/^(\d+)'.preg_quote($suffix, '/').'$/', (string) $name, $matches)) {
                    continue;
                }
                $sequence = (int) $matches[1];
                if ($sequence > $max) {
                    $max = $sequence;
                }
            }

            return str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT).$suffix;
        });
    }

    public function displayNumber(): string
    {
        return $this->name ?: '#'.$this->id;
    }

    public function invoiceLabel(): string
    {
        $parts = array_filter([
            $this->displayNumber(),
            $this->customer_name,
            optional($this->started_at ?? $this->customerInvoice?->invoice_date)->format('Y-m-d'),
        ]);

        return implode(' - ', $parts);
    }

    public static function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $minutes = intdiv($seconds, 60);
        $remain = $seconds % 60;

        return sprintf('%02d:%02d', $minutes, $remain);
    }

    public function formattedBreakTime(): string
    {
        return static::formatDuration((int) $this->total_break_seconds);
    }

    public function formattedWorkDuration(): string
    {
        return static::formatDuration((int) $this->work_duration_seconds);
    }

    public function customerInvoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
    }

    public function workedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'worked_by_user_id');
    }

    public function startedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by_user_id');
    }

    public function completedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }

    public function userTimings(): HasMany
    {
        return $this->hasMany(CashCreditTimerUserTiming::class)->orderBy('id');
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(CashCreditTimerBreak::class)->orderBy('id');
    }

    public function billSessions(): HasMany
    {
        return $this->hasMany(self::class, 'customer_invoice_id', 'customer_invoice_id')
            ->orderByDesc('id');
    }
}
