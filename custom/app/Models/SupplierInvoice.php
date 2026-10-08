<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierInvoice extends Model
{
    protected $fillable = [
        'pharmacy_supplier_id', 'supplier_invoice_no', 'invoice_date', 'delivery_date',
        'state', 'tax', 'subtotal', 'bill_discount', 'total', 'remarks',
    ];

    protected $casts = [
        'invoice_date' => 'date', 'delivery_date' => 'date',
        'tax' => 'float', 'subtotal' => 'float', 'bill_discount' => 'float', 'total' => 'float',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PharmacySupplier::class, 'pharmacy_supplier_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SupplierInvoiceLine::class);
    }
}
