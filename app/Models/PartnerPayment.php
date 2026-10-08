<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerPayment extends Model
{
    protected $fillable = [
        'name',
        'date',
        'pharmacy_customer_id',
        'responsible_person_id',
        'payment_mode',
        'received_amount',
        'state',
        'remarks',
        'cheque_no',
        'cheque_date',
        'deposit_date',
        'bank_detail_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'cheque_date' => 'date',
            'deposit_date' => 'date',
            'received_amount' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PharmacyCustomer::class, 'pharmacy_customer_id');
    }

    public function responsiblePerson(): BelongsTo
    {
        return $this->belongsTo(PharmacyResponsible::class, 'responsible_person_id');
    }

    public function bankDetail(): BelongsTo
    {
        return $this->belongsTo(BankDetail::class, 'bank_detail_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PartnerPaymentLine::class, 'partner_payment_id');
    }

    public function chequeEntries(): HasMany
    {
        return $this->hasMany(ChequeEntry::class, 'partner_payment_id');
    }

    public function isDraft(): bool
    {
        return $this->state === 'draft';
    }

    public function isConfirmed(): bool
    {
        return $this->state === 'confirmed';
    }
}
