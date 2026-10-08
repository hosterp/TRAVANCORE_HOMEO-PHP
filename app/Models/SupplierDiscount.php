<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierDiscount extends Model
{
    protected $fillable = ['pharmacy_supplier_id'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PharmacySupplier::class, 'pharmacy_supplier_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SupplierDiscountLine::class, 'supplier_discount_id');
    }
}
