<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\PurchaseOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PurchaseOrder extends Model implements AuditableContract
{
    /** @use HasFactory<PurchaseOrderFactory> */
    use Auditable, HasFactory;

    public function auditModule(): string
    {
        return 'purchase_order';
    }

    protected $fillable = [
        'name',
        'pharmacy_supplier_id',
        'company_id',
        'medicine_id',
        'packing_id',
        'potency_id',
        'group_id',
        'date_from',
        'date_to',
        'state',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
        ];
    }

    public static function nextName(): string
    {
        return DB::transaction(function (): string {
            $existing = static::query()
                ->lockForUpdate()
                ->pluck('name');

            $max = 0;
            foreach ($existing as $name) {
                if (preg_match('/PO\/(\d+)/i', (string) $name, $matches) === 1) {
                    $sequence = (int) $matches[1];
                    if ($sequence > $max) {
                        $max = $sequence;
                    }
                }
            }

            return 'PO/'.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
        });
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PharmacySupplier::class, 'pharmacy_supplier_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(PharmacyCompany::class, 'company_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(PharmacyMedicine::class, 'medicine_id');
    }

    public function packing(): BelongsTo
    {
        return $this->belongsTo(PharmacyPacking::class, 'packing_id');
    }

    public function potency(): BelongsTo
    {
        return $this->belongsTo(PharmacyPotency::class, 'potency_id')->withTrashed();
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PharmacyGroup::class, 'group_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }

    public function isDraft(): bool
    {
        return $this->state === 'draft';
    }

    public function isOrder(): bool
    {
        return $this->state === 'order';
    }

    public function isPurchased(): bool
    {
        return $this->state === 'purchased';
    }
}
