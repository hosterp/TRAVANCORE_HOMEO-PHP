<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankDetail extends Model
{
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
