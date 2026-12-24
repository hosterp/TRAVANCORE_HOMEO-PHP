<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class SupplierAdditionalDiscount extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'pharmacy_supplier_id',
        'group_id',
        'potency_id',
        'packing_id',
        'discount_percent',
        'expiry_months',
    ];

    protected $casts = [
        'discount_percent' => 'float',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PharmacySupplier::class, 'pharmacy_supplier_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'group_id');
    }

    public function potency(): BelongsTo
    {
        return $this->belongsTo(PharmacyPotency::class, 'potency_id')->withTrashed();
    }

    public function packing(): BelongsTo
    {
        return $this->belongsTo(PharmacyPacking::class, 'packing_id');
    }
}
