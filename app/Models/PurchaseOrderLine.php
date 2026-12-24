<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PurchaseOrderLine extends Model implements AuditableContract
{
    use Auditable;

    public function auditModule(): string
    {
        return 'purchase_order_line';
    }

    public function auditInvoiceNumber(): ?string
    {
        return $this->purchaseOrder()->value('name');
    }

    protected $fillable = [
        'purchase_order_id',
        'entry_stock_id',
        'medicine_id',
        'potency_id',
        'packing_id',
        'company_id',
        'group_id',
        'rack_id',
        'qty',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'float',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function entryStock(): BelongsTo
    {
        return $this->belongsTo(EntryStock::class, 'entry_stock_id');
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
