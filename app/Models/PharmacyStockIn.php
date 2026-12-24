<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyStockIn extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'name',
        'date',
        'stock_location_id',
        'remarks',
        'state',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(PharmacyStockLocation::class, 'stock_location_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PharmacyStockInLine::class);
    }

    public function isDraft(): bool
    {
        return strtolower((string) $this->state) === 'draft';
    }

    public function isStockedIn(): bool
    {
        return in_array(strtolower((string) $this->state), ['stocked_in', 'done'], true);
    }
}
