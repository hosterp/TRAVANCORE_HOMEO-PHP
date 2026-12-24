<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CustomerDiscount extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = ['name', 'discount_type', 'value'];

    protected $casts = [
        'value' => 'float',
    ];

    public function groupDiscounts(): HasMany
    {
        return $this->hasMany(CustomerGroupDiscount::class, 'customer_discount_id');
    }
}
