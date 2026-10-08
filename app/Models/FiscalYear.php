<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FiscalYear extends Model
{
    protected $fillable = ['name', 'code', 'date_start', 'date_end', 'state'];

    protected $casts = [
        'date_start' => 'date',
        'date_end' => 'date',
    ];

    public function periods(): HasMany
    {
        return $this->hasMany(AccountPeriod::class, 'fiscal_year_id');
    }
}
