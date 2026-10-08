<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerDiscount extends Model
{
    protected $fillable = ['name', 'discount_type', 'value'];

    protected $casts = [
        'value' => 'float',
    ];

    public function groupDiscounts(): HasMany
    {
        return $this->hasMany(CustomerGroupDiscount::class, 'customer_discount_id');
    }
}
