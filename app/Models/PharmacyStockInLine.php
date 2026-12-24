<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyStockInLine extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'pharmacy_stock_in_id',
        'medicine_id',
        'potency_id',
        'packing_id',
        'company_id',
        'group_id',
        'rack_id',
        'batch',
        'qty',
        'mrp',
        'mfd_date',
        'exp_date',
        'hsn_code',
        'gst_percent',
        'line_uid',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'float',
            'mrp' => 'float',
            'gst_percent' => 'float',
            'exp_date' => 'date',
        ];
    }

    public function stockIn(): BelongsTo
    {
        return $this->belongsTo(PharmacyStockIn::class, 'pharmacy_stock_in_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(PharmacyMedicine::class, 'medicine_id');
    }

    public function potency(): BelongsTo
    {
        return $this->belongsTo(PharmacyPotency::class, 'potency_id')->withTrashed();
    }

    public function packing(): BelongsTo
    {
        return $this->belongsTo(PharmacyPacking::class, 'packing_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(PharmacyCompany::class, 'company_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'group_id');
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(PharmacyRack::class, 'rack_id');
    }
}
