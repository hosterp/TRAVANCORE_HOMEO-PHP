<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Auditing\AuditContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CustomerInvoiceLine extends Model implements AuditableContract
{
    use Auditable;

    public function auditModule(): string
    {
        $module = AuditContext::customerInvoice((int) $this->customer_invoice_id)['module'] ?? 'customer_invoice';

        return $module.'_line';
    }

    public function auditInvoiceNumber(): ?string
    {
        return AuditContext::customerInvoice((int) $this->customer_invoice_id)['number'] ?? null;
    }

    protected $fillable = [
        'customer_invoice_id', 'medicine_id', 'potency_id', 'company_id', 'packing_id', 'group_id', 'rack_id',
        'entry_stock_id', 'stock_in_hand', 'stock_allocated', 'batch', 'mfg', 'exp', 'mrp', 'qty',
        'ordered_qty', 'received_qty', 'free_qty', 'discount_percent',
        'unit_tp', 'unit_p', 'tax_percent', 'tax_amt', 'total', 'hsn',
    ];

    protected $casts = [
        'exp' => 'date', 'mrp' => 'float', 'qty' => 'float',
        'ordered_qty' => 'float', 'received_qty' => 'float', 'free_qty' => 'float',
        'discount_percent' => 'float',
        'stock_in_hand' => 'float', 'stock_allocated' => 'boolean', 'unit_tp' => 'float', 'unit_p' => 'float', 'tax_percent' => 'float',
        'tax_amt' => 'float', 'total' => 'float',
    ];

    // Alias accessors so imported lines can be recognised under several names.
    public function getAlreadyAllocatedAttribute(): bool
    {
        return (bool) $this->stock_allocated;
    }

    public function setAlreadyAllocatedAttribute($value): void
    {
        $this->attributes['stock_allocated'] = (bool) $value;
    }

    public function getIsStockAllocatedAttribute(): bool
    {
        return (bool) $this->stock_allocated;
    }

    public function setIsStockAllocatedAttribute($value): void
    {
        $this->attributes['stock_allocated'] = (bool) $value;
    }

    public function getStockAlreadyAllocatedAttribute(): bool
    {
        return (bool) $this->stock_allocated;
    }

    public function setStockAlreadyAllocatedAttribute($value): void
    {
        $this->attributes['stock_allocated'] = (bool) $value;
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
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

    public function entryStock(): BelongsTo
    {
        return $this->belongsTo(EntryStock::class, 'entry_stock_id');
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(PharmacyRack::class, 'rack_id');
    }
}
