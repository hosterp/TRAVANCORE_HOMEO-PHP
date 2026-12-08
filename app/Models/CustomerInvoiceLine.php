<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerInvoiceLine extends Model
{
    protected $fillable = [
        'customer_invoice_id', 'medicine_id', 'potency_id', 'company_id', 'packing_id', 'group_id', 'rack_id',
        'entry_stock_id', 'stock_in_hand', 'batch', 'mfg', 'exp', 'mrp', 'qty',
        'ordered_qty', 'received_qty', 'free_qty', 'discount_percent',
        'unit_tp', 'unit_p', 'tax_percent', 'tax_amt', 'total', 'hsn',
    ];

    protected $casts = [
        'exp' => 'date', 'mrp' => 'float', 'qty' => 'float',
        'ordered_qty' => 'float', 'received_qty' => 'float', 'free_qty' => 'float',
        'discount_percent' => 'float',
        'stock_in_hand' => 'float', 'unit_tp' => 'float', 'unit_p' => 'float', 'tax_percent' => 'float',
        'tax_amt' => 'float', 'total' => 'float',
    ];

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
