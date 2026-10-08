<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacyMedicine extends Model
{
    protected $fillable = [
        'name',
        'image_path',
        'is_available',
        'can_be_sold',
        'can_be_purchased',
        'pharmacy_group_id',
        'classification',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'can_be_sold' => 'boolean',
        'can_be_purchased' => 'boolean',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'pharmacy_group_id');
    }

    public function stockEntries(): HasMany
    {
        return $this->hasMany(EntryStock::class, 'medicine_id');
    }
}
