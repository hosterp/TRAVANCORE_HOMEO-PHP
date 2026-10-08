<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierInvoiceLine extends Model
{
    protected $fillable = [
        'supplier_invoice_id',
        'medicine_id',
        'potency_id',
        'packing_id',
        'company_id',
        'group_id',
        'rack_id',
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
        return $this->belongsTo(PharmacyPotency::class, 'potency_id');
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
