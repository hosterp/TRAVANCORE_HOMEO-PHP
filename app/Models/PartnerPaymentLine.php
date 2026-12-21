<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerPaymentLine extends Model
{
    protected $fillable = [
        'partner_payment_id', 'customer_invoice_id', 'invoice_number',
        'total', 'balance_due', 'amount_to_pay', 'applied_amount', 'balance_after', 'selected',
    ];

    protected $casts = [
        'total' => 'float', 'balance_due' => 'float', 'amount_to_pay' => 'float',
        'applied_amount' => 'float', 'balance_after' => 'float', 'selected' => 'boolean',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(PartnerPayment::class, 'partner_payment_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
    }
}
