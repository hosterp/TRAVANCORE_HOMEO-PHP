<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyExpenseBook extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'name',
        'expense_date',
        'period',
        'status',
        'total',
        'credited',
        'balance',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'total' => 'float',
            'credited' => 'float',
            'balance' => 'float',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PharmacyExpenseBookLine::class, 'pharmacy_expense_book_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function displayNumber(): string
    {
        if (filled($this->name)) {
            return (string) $this->name;
        }

        return 'EXP/'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function isBalanced(): bool
    {
        return strtolower((string) $this->status) === 'balanced';
    }
}
