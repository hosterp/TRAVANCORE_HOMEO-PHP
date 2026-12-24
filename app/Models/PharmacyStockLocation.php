<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyStockLocation extends Model implements AuditableContract
{
    use Auditable;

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
