<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerDiscount extends Model
{
    protected $fillable = ['name', 'discount_type', 'value', 'company_id', 'group_id', 'potency_id', 'packing_id'];

    protected $casts = [
        'value' => 'float',
    ];

    public function groupDiscounts(): HasMany
    {
        return $this->hasMany(CustomerGroupDiscount::class, 'customer_discount_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(PharmacyCompany::class, 'company_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'group_id');
    }

    public function potency(): BelongsTo
    {
        return $this->belongsTo(PharmacyPotency::class, 'potency_id');
    }

    public function packing(): BelongsTo
    {
        return $this->belongsTo(PharmacyPacking::class, 'packing_id');
    }
}
