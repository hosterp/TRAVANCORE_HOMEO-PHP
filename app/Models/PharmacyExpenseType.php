<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacyExpenseType extends Model
{
    protected $fillable = [
        'name',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PharmacyExpenseBookLine::class, 'pharmacy_expense_type_id');
    }
}
