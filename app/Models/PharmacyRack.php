<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyRack extends Model implements AuditableContract
{
    use Auditable;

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
