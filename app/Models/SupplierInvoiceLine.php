<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Auditing\AuditContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class SupplierInvoiceLine extends Model implements AuditableContract
{
    use Auditable;

    public function auditModule(): string
    {
        return 'supplier_invoice_line';
    }

    public function auditInvoiceNumber(): ?string
    {
        return AuditContext::supplierInvoice((int) $this->supplier_invoice_id)['number'] ?? null;
    }

    protected $fillable = [
        'supplier_invoice_id',
        'medicine_id',
        'medicine_name',
        'potency_id',
        'potency_name',
        'packing_id',
        'packing_name',
        'company_id',
        'company_name',
        'group_id',
        'group_name',
        'rack_id',
        'rack_name',
        'batch',
        'mfd',
        'exp',
        'mrp',
        'ordered_qty',
        'received_qty',
        'free_qty',
        'qty',
        'u_price',
        'discount_percent',
        'tax_percent',
        'tax_amt',
        'grand_total',
        'hsn',
        'line_uid',
        'qr_payload',
    ];

    protected $casts = [
        'exp' => 'date',
        'mrp' => 'float',
        'ordered_qty' => 'float',
        'received_qty' => 'float',
        'free_qty' => 'float',
        'qty' => 'float',
        'u_price' => 'float',
        'discount_percent' => 'float',
        'tax_percent' => 'float',
        'tax_amt' => 'float',
        'grand_total' => 'float',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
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

    /** Live master name, or the snapshot kept after the master was deleted. */
    public function displayMedicineName(): string
    {
        return (string) ($this->medicine?->name ?: $this->medicine_name ?: '');
    }

    public function displayPotencyName(): string
    {
        return (string) ($this->potency?->name ?: $this->potency_name ?: '');
    }

    public function displayPackingName(): string
    {
        return (string) ($this->packing?->name ?: $this->packing_name ?: '');
    }

    public function displayCompanyName(): string
    {
        return (string) ($this->company?->name ?: $this->company_name ?: '');
    }

    public function displayGroupName(): string
    {
        return (string) ($this->group?->name ?: $this->group_name ?: '');
    }

    public function displayRackName(): string
    {
        return (string) ($this->rack?->name ?: $this->rack_name ?: '');
    }
}
