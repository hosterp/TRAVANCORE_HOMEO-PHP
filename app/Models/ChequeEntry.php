<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class ChequeEntry extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'name',
        'cheque_no',
        'pharmacy_customer_id',
        'partner_payment_id',
        'cheque_amount',
        'cheque_date',
        'deposit_date',
        'bank_detail_id',
        'branch',
        'ifsc',
        'state',
    ];

    protected function casts(): array
    {
        return [
            'cheque_amount' => 'float',
            'cheque_date' => 'date',
            'deposit_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PharmacyCustomer::class, 'pharmacy_customer_id');
    }

    public function partnerPayment(): BelongsTo
    {
        return $this->belongsTo(PartnerPayment::class, 'partner_payment_id');
    }

    public function bankDetail(): BelongsTo
    {
        return $this->belongsTo(BankDetail::class, 'bank_detail_id');
    }

    public function canClear(): bool
    {
        if (! in_array($this->state, ['posted', 'paid'], true)) {
            return false;
        }

        if ($this->deposit_date === null) {
            return false;
        }

        return $this->deposit_date->lte(now()->startOfDay());
    }
}
