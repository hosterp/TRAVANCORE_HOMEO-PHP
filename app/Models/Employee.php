<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'department',
        'job_title',
        'active',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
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
