<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CashCreditTimerUserTiming extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'cash_credit_timer_log_id',
        'invoice_no',
        'user_id',
        'user_name',
        'role',
        'started_at',
        'ended_at',
        'break_seconds',
        'work_duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'break_seconds' => 'integer',
            'work_duration_seconds' => 'integer',
        ];
    }

    public function timerLog(): BelongsTo
    {
        return $this->belongsTo(CashCreditTimerLog::class, 'cash_credit_timer_log_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formattedBreakTime(): string
    {
        return CashCreditTimerLog::formatDuration((int) $this->break_seconds);
    }

    public function formattedWorkDuration(): string
    {
        return CashCreditTimerLog::formatDuration((int) $this->work_duration_seconds);
    }
}
