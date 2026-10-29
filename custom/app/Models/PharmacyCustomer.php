<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PharmacyCustomer extends Model
{
    protected $fillable = [
        'name',
        'is_credit_customer',
        'credit_limit',
        'phone',
        'mobile',
        'email',
        'address',
        'place',
        'state',
        'reg_no',
        'is_b2b',
        'is_b2c',
        'is_interstate',
        'gst_no',
        'dl_no',
        'credit_limit_amount',
        'credit_limit_days',
        'credit_remaining_amount',
        'credit_end_date',
        'credit_used_amount',
        'discount_category_id',
        'old_balance',
    ];

    protected $casts = [
        'is_credit_customer' => 'boolean',
        'is_b2b' => 'boolean',
        'is_b2c' => 'boolean',
        'is_interstate' => 'boolean',
        'credit_limit' => 'float',
        'credit_limit_amount' => 'float',
        'credit_remaining_amount' => 'float',
        'credit_used_amount' => 'float',
        'old_balance' => 'float',
        'credit_end_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $customer) {
            $limit = (float) ($customer->credit_limit_amount ?: $customer->credit_limit ?: 0);
            $customer->credit_limit_amount = $limit;
            $customer->credit_limit = $limit;
            if ($customer->credit_remaining_amount === null || $customer->credit_remaining_amount == 0) {
                $customer->credit_remaining_amount = $limit;
            }
            $days = (int) ($customer->credit_limit_days ?: 0);
            if ($days > 0 && ! $customer->credit_end_date) {
                $customer->credit_end_date = Carbon::today()->addDays($days);
            }
            if ($limit > 0) {
                $customer->is_credit_customer = true;
            }
        });
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class, 'pharmacy_customer_id');
    }

    public function partnerPayments(): HasMany
    {
        return $this->hasMany(PartnerPayment::class, 'pharmacy_customer_id');
    }

    public function chequeEntries(): HasMany
    {
        return $this->hasMany(ChequeEntry::class, 'pharmacy_customer_id');
    }

    public function discountCategory(): BelongsTo
    {
        return $this->belongsTo(CustomerDiscount::class, 'discount_category_id');
    }
}
