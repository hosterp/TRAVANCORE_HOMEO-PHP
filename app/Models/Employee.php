<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Employee extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'work_mobile',
        'work_phone',
        'work_email',
        'department',
        'job_title',
        'job_position',
        'tags',
        'manager_id',
        'coach_id',
        'work_address',
        'work_location',
        'company_name',
        'timezone',
        'private_street',
        'private_city',
        'private_state',
        'private_zip',
        'private_country',
        'private_email',
        'private_phone',
        'emergency_contact',
        'emergency_phone',
        'gender',
        'birthday',
        'marital_status',
        'children',
        'nationality',
        'identification_id',
        'passport_id',
        'employee_type',
        'badge_id',
        'pin_code',
        'hr_notes',
        'active',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'birthday' => 'date',
            'children' => 'integer',
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(EmployeeExperience::class)->orderBy('sort_order')->orderByDesc('date_start');
    }

    public function skills(): HasMany
    {
        return $this->hasMany(EmployeeSkill::class)->orderBy('sort_order')->orderBy('name');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(self::class, 'coach_id');
    }

    public function workEmailDisplay(): string
    {
        return (string) ($this->work_email ?: $this->email ?: '');
    }

    public function workMobileDisplay(): string
    {
        return (string) ($this->work_mobile ?: $this->phone ?: '');
    }

    public function jobPositionDisplay(): string
    {
        return (string) ($this->job_position ?: $this->job_title ?: '');
    }

    public function initial(): string
    {
        $name = trim((string) $this->name);

        return $name !== '' ? mb_strtoupper(mb_substr($name, 0, 1)) : '?';
    }

    public function cardColor(): string
    {
        if ($this->color) {
            return $this->color;
        }

        $palette = ['#28a745', '#2185d0', '#17a2b8', '#6f42c1', '#fd7e14', '#20c997', '#dc3545', '#6610f2'];

        return $palette[$this->id % count($palette)];
    }
}
