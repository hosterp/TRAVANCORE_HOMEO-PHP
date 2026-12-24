<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyDoctor extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'name',
        'photo_path',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class, 'pharmacy_doctor_id');
    }
}
