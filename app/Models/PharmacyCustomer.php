<?php

namespace App\Models;

use App\Support\PharmacyMasterOptions;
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
        'advance_amount',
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
                        $inner->whereIn('state', ['draft', 'holding', 'moved_to_holding'])
                            ->orWhereIn('status', ['draft', 'holding', 'moved_to_holding']);
                    });
            },
        ], 'total');
    }

    /**
     * Customers with open unpaid credit bills (allocatable for partner payments).
     * Bills already fully covered by draft/paid payment lines are excluded.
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
                })
                ->whereRaw(
                    'customer_invoices.balance > COALESCE((
                        SELECT SUM(ppl.amount_to_pay)
                        FROM partner_payment_lines AS ppl
                        INNER JOIN partner_payments AS pp ON pp.id = ppl.partner_payment_id
                        WHERE ppl.customer_invoice_id = customer_invoices.id
                          AND pp.state IN (?, ?, ?)
                    ), 0) + 0.009',
                    ['draft', 'paid', 'confirmed']
                );
        });
    }

    /**
     * Customers who can receive a partner payment (unpaid credit bills and/or old balance).
     * Fully paid customers are not listed once nothing remains to collect.
     */
    public function scopePayableForPartnerPayment(Builder $query): Builder
    {
        return $query->where(function (Builder $outer): void {
            $outer->withOutstandingCreditBills()
                ->orWhere('old_balance', '>', 0);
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
                    $q->whereIn('state', ['draft', 'holding', 'moved_to_holding'])
                        ->orWhereIn('status', ['draft', 'holding', 'moved_to_holding']);
                })
                ->value('total');

            return max(0.0, round($total - $exceptAmount, 2));
        }

        $query = $this->invoices()
            ->where('payment_mode', 'credit')
            ->where(function ($q): void {
                $q->whereIn('state', ['draft', 'holding', 'moved_to_holding'])
                    ->orWhereIn('status', ['draft', 'holding', 'moved_to_holding']);
            });

        if ($exceptInvoiceId !== null) {
            $query->whereKeyNot($exceptInvoiceId);
        }

        return round((float) $query->sum('total'), 2);
    }

    /**
     * Outstanding balance on posted/partial credit invoices (source of truth for Used).
     */
    public function postedCreditOutstanding(?int $exceptInvoiceId = null): float
    {
        $query = $this->invoices()
            ->where('payment_mode', 'credit')
            ->where('is_holding_invoice', false)
            ->whereIn('state', ['posted', 'partial'])
            ->where('balance', '>', 0)
            ->where(function ($inner): void {
                $inner->whereNull('payment_state')
                    ->orWhereNotIn('payment_state', ['paid', 'reversed']);
            });

        if ($exceptInvoiceId !== null) {
            $query->whereKeyNot($exceptInvoiceId);
        }

        return round((float) $query->sum('balance'), 2);
    }

    /**
     * Posted unpaid credit balances + open draft/holding commitments.
     */
    public function effectiveCreditUsed(?int $exceptInvoiceId = null): float
    {
        return round(
            $this->postedCreditOutstanding($exceptInvoiceId) + $this->openCreditCommitment($exceptInvoiceId),
            2
        );
    }

    public function effectiveCreditRemaining(?int $exceptInvoiceId = null): float
    {
        return max(0.0, round($this->creditLimitValue() - $this->effectiveCreditUsed($exceptInvoiceId), 2));
    }

    /**
     * Keep denormalized credit_used / credit_remaining columns aligned with invoices.
     * Used = posted unpaid balances + open draft/holding credit commitments.
     */
    public function syncCreditCountersFromInvoices(): self
    {
        $used = $this->effectiveCreditUsed();
        $this->credit_used_amount = $used;
        $this->credit_remaining_amount = max(0.0, round($this->creditLimitValue() - $used, 2));
        $this->save();

        // Invoice forms cache customer credit columns — drop so the next bill sees fresh Used/Remaining.
        PharmacyMasterOptions::forgetCustomers();

        return $this->fresh() ?? $this;
    }
}
