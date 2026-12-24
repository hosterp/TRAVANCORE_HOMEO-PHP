<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PartnerPayment extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'name',
        'date',
        'pharmacy_customer_id',
        'responsible_person_id',
        'payment_mode',
        'received_amount',
        'old_balance',
        'advance_amt',
        'use_advance',
        'advance_used',
        'advance_applied',
        'paid_old_balance',
        'old_balance_paid',
        'validated_by',
        'state',
        'remarks',
        'cheque_no',
        'cheque_bank',
        'cheque_branch',
        'cheque_ifsc',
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
            'old_balance' => 'float',
            'advance_amt' => 'float',
            'use_advance' => 'boolean',
            'advance_used' => 'float',
            'advance_applied' => 'boolean',
            'paid_old_balance' => 'boolean',
            'old_balance_paid' => 'float',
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

    public function isPaid(): bool
    {
        return $this->state === 'paid';
    }

    public function isConfirmed(): bool
    {
        return $this->state === 'confirmed';
    }

    public function canConfirm(): bool
    {
        return in_array($this->state, ['draft', 'paid'], true);
    }

    public function isCheque(): bool
    {
        return strtolower((string) $this->payment_mode) === 'cheque';
    }

    public function isBounced(): bool
    {
        return $this->state === 'bounced';
    }
}
