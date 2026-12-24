<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyEnquiryLine extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'pharmacy_enquiry_id',
        'medicine_id',
        'group_id',
        'potency_id',
        'packing_id',
        'quantity',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'sort_order' => 'integer',
        ];
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(PharmacyEnquiry::class, 'pharmacy_enquiry_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(PharmacyMedicine::class, 'medicine_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'group_id');
    }

    public function potency(): BelongsTo
    {
        return $this->belongsTo(PharmacyPotency::class, 'potency_id')->withTrashed();
    }

    public function packing(): BelongsTo
    {
        return $this->belongsTo(PharmacyPacking::class, 'packing_id');
    }
}
