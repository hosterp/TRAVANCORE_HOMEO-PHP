<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerGroupDiscount extends Model
{
    protected $fillable = ['customer_discount_id'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(CustomerDiscount::class, 'customer_discount_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CustomerGroupDiscountLine::class, 'customer_group_discount_id');
    }
}
