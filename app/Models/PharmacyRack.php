<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PharmacyRack extends Model
{
    protected $fillable = ['name', 'position'];

    public function stockLocations(): BelongsToMany
    {
        return $this->belongsToMany(
            PharmacyStockLocation::class,
            'pharmacy_stock_location_rack',
            'rack_id',
            'location_id'
        );
    }
}
