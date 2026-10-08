<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacyStockTransfer extends Model
{
    protected $fillable = ['name', 'date', 'from_rack_id', 'to_rack_id', 'state', 'note'];

    protected $casts = ['date' => 'date'];

    public function fromRack(): BelongsTo
    {
        return $this->belongsTo(PharmacyRack::class, 'from_rack_id');
    }

    public function toRack(): BelongsTo
    {
        return $this->belongsTo(PharmacyRack::class, 'to_rack_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PharmacyStockTransferLine::class);
    }
}
