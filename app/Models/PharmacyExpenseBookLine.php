<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyExpenseBookLine extends Model
{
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
