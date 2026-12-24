<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class SupplierDiscountLine extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'supplier_discount_id',
        'group_id',
        'discount_percent',
        'company_id',
        'medicine_id',
        'potency_id',
        'packing_id',
    ];

    protected $casts = ['discount_percent' => 'float'];

    public function discount(): BelongsTo
    {
        return $this->belongsTo(SupplierDiscount::class, 'supplier_discount_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'group_id');
    }
}
