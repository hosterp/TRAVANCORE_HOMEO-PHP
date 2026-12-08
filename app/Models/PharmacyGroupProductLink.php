<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyGroupProductLink extends Model
{
    protected $fillable = [
        'pharmacy_group_id',
        'medicine_id',
        'potency_id',
        'packing_id',
        'company_id',
        'tax',
        'hsn',
    ];

    protected function casts(): array
    {
        return [
            'tax' => 'float',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'pharmacy_group_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(PharmacyMedicine::class, 'medicine_id');
    }

    public function potency(): BelongsTo
    {
        return $this->belongsTo(PharmacyPotency::class, 'potency_id')->withTrashed();
    }

    public function packing(): BelongsTo
    {
        return $this->belongsTo(PharmacyPacking::class, 'packing_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(PharmacyCompany::class, 'company_id');
    }
}
