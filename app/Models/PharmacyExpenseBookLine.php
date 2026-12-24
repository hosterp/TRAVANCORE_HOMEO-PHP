<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyExpenseBookLine extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'pharmacy_expense_book_id',
        'pharmacy_expense_type_id',
        'narration',
        'debit',
        'credit',
        'balance',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'float',
            'credit' => 'float',
            'balance' => 'float',
            'sort_order' => 'integer',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(PharmacyExpenseBook::class, 'pharmacy_expense_book_id');
    }

    public function expenseType(): BelongsTo
    {
        return $this->belongsTo(PharmacyExpenseType::class, 'pharmacy_expense_type_id');
    }
}
