<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class EntryStock extends Model
{
    protected $fillable = [
        'medicine_id', 'potency_id', 'packing_id', 'company_id', 'group_id', 'rack_id',
        'item_qty', 'stock', 'hold_qty', 'stock_date', 'mrp', 'unit_price', 'batch',
        'mfd_date', 'exp_date', 'hsn_code', 'gst_percent', 'line_uid', 'expiry_color_state',
    ];

    protected $casts = [
        'item_qty' => 'float', 'stock' => 'float', 'hold_qty' => 'float',
        'mrp' => 'float', 'unit_price' => 'float', 'gst_percent' => 'float',
        'stock_date' => 'date', 'exp_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $stock) {
            $stock->expiry_color_state = $stock->computeExpiryColorState();
        });
    }

    public function availableQty(): float
    {
        return max(0, (float) $this->stock - (float) $this->hold_qty);
    }

    public function computeExpiryColorState(): string
    {
        if (! $this->exp_date) {
            return 'no_expiry';
        }

        $exp = Carbon::parse($this->exp_date)->startOfDay();
        $today = Carbon::today();
        if ($exp->lt($today)) {
            return 'expired';
        }

        foreach ([30, 60, 90, 120, 150, 180, 210] as $days) {
            if ($exp->lte($today->copy()->addDays($days))) {
                return 'expiring_'.$days;
            }
        }

        return 'safe';
    }

    /**
     * @return list<int>
     */
    public static function expiringDayBuckets(): array
    {
        return [30, 60, 90, 120, 150, 180, 210];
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
