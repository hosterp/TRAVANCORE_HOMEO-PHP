<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacyDoctor extends Model
{
    protected $fillable = [
        'name',
        'photo_path',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class, 'pharmacy_doctor_id');
    }
}
