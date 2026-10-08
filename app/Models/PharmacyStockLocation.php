<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PharmacyStockLocation extends Model
{
    protected $fillable = ['name'];

    public function racks(): BelongsToMany
    {
        return $this->belongsToMany(
            PharmacyRack::class,
            'pharmacy_stock_location_rack',
            'location_id',
            'rack_id'
        );
    }
}
