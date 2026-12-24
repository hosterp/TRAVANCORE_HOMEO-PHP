<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class BankDetail extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'bank_name',
        'account_no',
        'ifsc_no',
        'branch',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $bank) {
            if ($bank->is_default) {
                static::query()
                    ->when($bank->exists, fn ($q) => $q->whereKeyNot($bank->id))
                    ->update(['is_default' => false]);
            }
        });
    }
}
