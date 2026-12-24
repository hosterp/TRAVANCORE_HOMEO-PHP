<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class FiscalYear extends Model implements AuditableContract
{
    use Auditable;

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
