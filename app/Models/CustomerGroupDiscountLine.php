<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CustomerGroupDiscountLine extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'customer_group_discount_id',
        'company_id',
        'group_id',
        'potency_id',
        'packing_id',
        'discount_percent',
    ];

    protected $casts = [
        'discount_percent' => 'float',
    ];

    public function header(): BelongsTo
    {
        return $this->belongsTo(CustomerGroupDiscount::class, 'customer_group_discount_id');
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
        return $this->belongsTo(PharmacyPotency::class, 'potency_id')->withTrashed();
    }

    public function packing(): BelongsTo
    {
        return $this->belongsTo(PharmacyPacking::class, 'packing_id');
    }
}
