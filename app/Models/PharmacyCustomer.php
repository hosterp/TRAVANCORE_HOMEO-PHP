<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'is_b2b',
        'is_b2c',
        'gst_no',
        'credit_limit_amount',
        'credit_limit_days',
        'credit_remaining_amount',
        'credit_end_date',
        'credit_used_amount',
        'discount_category_id',
        'old_balance',
        'advance_amount',
    ];

    protected $casts = [
        'is_credit_customer' => 'boolean',
        'is_b2b' => 'boolean',
        'is_b2c' => 'boolean',
        'credit_limit' => 'float',
        'credit_limit_amount' => 'float',
        'credit_remaining_amount' => 'float',
        'credit_used_amount' => 'float',
        'old_balance' => 'float',
        'advance_amount' => 'float',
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

    /**
     * Eager-load open draft/holding credit invoice totals (avoids N+1 on lists).
     */
    public function scopeWithOpenCreditTotal(Builder $query): Builder
    {
        return $query->withSum([
            'invoices as open_credit_total' => function ($q): void {
                $q->where('payment_mode', 'credit')
                    ->where(function ($inner): void {
                        $inner->whereIn('state', ['draft', 'holding'])
                            ->orWhereIn('status', ['draft', 'holding']);
                    });
            },
        ], 'total');
    }

    /**
     * Customers with open unpaid credit bills (allocatable for partner payments).
     */
    public function scopeWithOutstandingCreditBills(Builder $query): Builder
    {
        return $query->whereHas('invoices', function ($q): void {
            $q->where('is_holding_invoice', false)
                ->where('is_packing_invoice', false)
                ->where('is_quotation_invoice', false)
                ->whereIn('state', ['draft', 'posted', 'partial'])
                ->where(function ($inner): void {
                    $inner->where('payment_mode', 'credit')
                        ->orWhere('is_credit_customer', true);
                })
                ->where('balance', '>', 0)
                ->where(function ($inner): void {
                    $inner->whereNull('payment_state')
                        ->orWhereNotIn('payment_state', ['paid', 'reversed']);
                });
        });
    }

    /**
     * Customers who can receive a partner payment (credit bills and/or old balance).
     */
    public function scopePayableForPartnerPayment(Builder $query): Builder
    {
        return $query->where(function (Builder $outer): void {
            $outer->withOutstandingCreditBills()
                ->orWhere('old_balance', '>', 0)
                ->orWhere('advance_amount', '>', 0);
        });
    }

    public function creditLimitValue(): float
    {
        return round((float) ($this->credit_limit_amount ?: $this->credit_limit ?: 0), 2);
    }

    /**
     * Open (not yet posted) credit invoice totals that reserve facility.
     */
    public function openCreditCommitment(?int $exceptInvoiceId = null): float
    {
        if (array_key_exists('open_credit_total', $this->attributes)) {
            $total = round((float) $this->attributes['open_credit_total'], 2);
            if ($exceptInvoiceId === null) {
                return $total;
            }

            $exceptAmount = (float) $this->invoices()
                ->whereKey($exceptInvoiceId)
                ->where('payment_mode', 'credit')
                ->where(function ($q): void {
                    $q->whereIn('state', ['draft', 'holding'])
                        ->orWhereIn('status', ['draft', 'holding']);
                })
                ->value('total');

            return max(0.0, round($total - $exceptAmount, 2));
        }

        $query = $this->invoices()
            ->where('payment_mode', 'credit')
            ->where(function ($q): void {
                $q->whereIn('state', ['draft', 'holding'])
                    ->orWhereIn('status', ['draft', 'holding']);
            });

        if ($exceptInvoiceId !== null) {
            $query->whereKeyNot($exceptInvoiceId);
        }

        return round((float) $query->sum('total'), 2);
    }

    /**
     * Posted used + open credit drafts/holding (optionally excluding one invoice).
     */
    public function effectiveCreditUsed(?int $exceptInvoiceId = null): float
    {
        return round((float) ($this->credit_used_amount ?? 0) + $this->openCreditCommitment($exceptInvoiceId), 2);
    }

    public function effectiveCreditRemaining(?int $exceptInvoiceId = null): float
    {
        return max(0.0, round($this->creditLimitValue() - $this->effectiveCreditUsed($exceptInvoiceId), 2));
    }
}
