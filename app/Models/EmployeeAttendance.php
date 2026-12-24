<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class EmployeeAttendance extends Model implements AuditableContract
{
    use Auditable;

    public const STATUS_PRESENT = 'present';

    public const STATUS_HALF_DAY = 'half_day';

    public const STATUS_ABSENT = 'absent';

    public const STATE_PENDING = 'pending';

    public const STATE_APPROVED = 'approved';

    protected $fillable = [
        'employee_id',
        'designation',
        'attendance_date',
        'check_in',
        'check_out',
        'status',
        'notes',
        'state',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isApproved(): bool
    {
        return $this->state === self::STATE_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->state !== self::STATE_APPROVED;
    }
}
