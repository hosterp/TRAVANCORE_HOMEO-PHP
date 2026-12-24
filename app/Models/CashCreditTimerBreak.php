<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CashCreditTimerBreak extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'cash_credit_timer_log_id',
        'user_id',
        'user_name',
        'started_at',
        'ended_at',
        'duration_seconds',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration_seconds' => 'integer',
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

    public function formattedDuration(): string
    {
        return CashCreditTimerLog::formatDuration((int) $this->duration_seconds);
    }
}
