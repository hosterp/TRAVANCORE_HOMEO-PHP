<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyGroupPotencyLink extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'pharmacy_group_id',
        'potency_id',
        'tax',
        'hsn',
    ];

    protected function casts(): array
    {
        return [
            'tax' => 'float',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'pharmacy_group_id');
    }

    public function potency(): BelongsTo
    {
        return $this->belongsTo(PharmacyPotency::class, 'potency_id')->withTrashed();
    }
}
