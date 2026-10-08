<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerInvoice extends Model
{
    protected $fillable = [
        'pharmacy_customer_id',
        'invoice_number',
        'invoice_date',
        'balance',
        'total',
        'payment_mode',
        'status',
        'state',
        'payment_state',
        'is_credit_customer',
        'is_holding_invoice',
        'is_packing_invoice',
        'is_quotation_invoice',
        'is_b2b_invoice',
        'phone_no',
        'address',
        'gst_type',
        'responsible_person_id',
        'discount_category_id',
        'subtotal',
        'expense',
        'cgst',
        'sgst',
        'tax_total',
        'staff_verified_at',
        'verified_by',
        'delivery_date',
        'holding_is_open',
        'packing_is_open',
        'quotation_is_open',
        'sequence_name',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'delivery_date' => 'date',
        'staff_verified_at' => 'datetime',
        'balance' => 'float',
        'total' => 'float',
        'subtotal' => 'float',
        'expense' => 'float',
        'cgst' => 'float',
        'sgst' => 'float',
        'tax_total' => 'float',
        'is_credit_customer' => 'boolean',
        'is_holding_invoice' => 'boolean',
        'is_packing_invoice' => 'boolean',
        'is_quotation_invoice' => 'boolean',
        'is_b2b_invoice' => 'boolean',
        'holding_is_open' => 'boolean',
        'packing_is_open' => 'boolean',
        'quotation_is_open' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PharmacyCustomer::class, 'pharmacy_customer_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CustomerInvoiceLine::class);
    }

    public function responsiblePerson(): BelongsTo
    {
        return $this->belongsTo(PharmacyResponsible::class, 'responsible_person_id');
    }

    public function discountCategory(): BelongsTo
    {
        return $this->belongsTo(CustomerDiscount::class, 'discount_category_id');
    }
}
