<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CustomerInvoice extends Model implements AuditableContract
{
    use Auditable;

    public function auditModule(): string
    {
        if ($this->is_credit_note) {
            return 'credit_note';
        }
        if ($this->is_debit_note) {
            return 'debit_note';
        }
        if ($this->is_packing_invoice) {
            return 'packing_slip';
        }
        if ($this->is_quotation_invoice) {
            return 'quotation';
        }
        if ($this->is_holding_invoice) {
            return 'holding_invoice';
        }
        if ($this->is_b2b_invoice) {
            return 'b2b_invoice';
        }

        return 'customer_invoice';
    }

    public function auditInvoiceNumber(): ?string
    {
        $number = $this->attributes['invoice_number'] ?? null;
        if (is_string($number) && trim($number) !== '') {
            return $number;
        }

        $sequence = $this->attributes['sequence_name'] ?? null;

        return is_string($sequence) && trim($sequence) !== '' ? $sequence : null;
    }

    protected static function booted(): void
    {
        // Number is set before insert so the created audit row also carries it.
        static::creating(function (CustomerInvoice $invoice): void {
            if ($invoice->is_credit_note) {
                if ($invoice->invoice_number && preg_match('/^CR\/\d+\/\d{4}-\d{2}$/', $invoice->invoice_number)) {
                    return;
                }

                $number = static::nextCreditNoteNumber(
                    $invoice->invoice_date?->toDateString() ?? now()->toDateString()
                );

                $invoice->invoice_number = $number;
                $invoice->sequence_name = $number;

                return;
            }

            if ($invoice->is_debit_note) {
                if ($invoice->invoice_number && preg_match('/^DR\/\d+\/\d{4}-\d{2}$/', $invoice->invoice_number)) {
                    return;
                }

                $number = static::nextDebitNoteNumber(
                    $invoice->invoice_date?->toDateString() ?? now()->toDateString()
                );

                $invoice->invoice_number = $number;
                $invoice->sequence_name = $number;

                return;
            }

            if ($invoice->is_packing_invoice) {
                if ($invoice->invoice_number && preg_match('/^\d{4}\/\d{4}-\d{2}$/', $invoice->invoice_number)) {
                    return;
                }

                $number = static::nextPackingSlipNumber(
                    $invoice->invoice_date?->toDateString() ?? now()->toDateString()
                );

                $invoice->invoice_number = $number;
                $invoice->sequence_name = $number;

                return;
            }

            if ($invoice->is_quotation_invoice) {
                if ($invoice->invoice_number && preg_match('/^\d{4}\/\d{4}$/', $invoice->invoice_number)) {
                    return;
                }

                $number = static::nextQuotationNumber(
                    $invoice->invoice_date?->toDateString() ?? now()->toDateString()
                );

                $invoice->invoice_number = $number;
                $invoice->sequence_name = $number;

                return;
            }

            if ($invoice->is_holding_invoice) {
                if ($invoice->invoice_number && preg_match('/^\d{4}\/\d{4}-\d{2}$/', $invoice->invoice_number)) {
                    return;
                }

                $number = static::nextHoldingInvoiceNumber(
                    $invoice->invoice_date?->toDateString() ?? now()->toDateString()
                );

                $invoice->invoice_number = $number;
                $invoice->sequence_name = $number;

                return;
            }

            if ($invoice->isB2bBill()) {
                if ($invoice->invoice_number && preg_match('/^A\d{3,}$/', $invoice->invoice_number)) {
                    return;
                }

                $invoice->invoice_number = static::nextB2bInvoiceNumber();

                return;
            }

            if ($invoice->invoice_number && preg_match('/^R\d{4,}$/', $invoice->invoice_number)) {
                return;
            }

            $invoice->invoice_number = static::nextRegularInvoiceNumber();
        });
    }

    public static function formatRegularNumber(int $sequence): string
    {
        return 'R'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public static function formatB2bNumber(int $sequence): string
    {
        return 'A'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Next cash/credit (non-B2B) invoice number — contiguous R0001, R0002, …
     * Independent of DB id so packing/holding/B2B rows do not leave gaps.
     */
    public static function nextRegularInvoiceNumber(): string
    {
        return DB::transaction(function (): string {
            $existing = static::query()
                ->where('is_packing_invoice', false)
                ->where('is_quotation_invoice', false)
                ->where('is_credit_note', false)
                ->where('is_debit_note', false)
                ->where('is_b2b_invoice', false)
                ->whereNotNull('invoice_number')
                ->lockForUpdate()
                ->get(['invoice_number']);

            $max = 0;
            foreach ($existing as $row) {
                if (preg_match('/^R(\d+)$/', (string) $row->invoice_number, $matches)) {
                    $max = max($max, (int) $matches[1]);
                }
            }

            return static::formatRegularNumber($max + 1);
        });
    }

    /**
     * Next B2B invoice number — contiguous A001, A002, … (separate from R####).
     */
    public static function nextB2bInvoiceNumber(): string
    {
        return DB::transaction(function (): string {
            $existing = static::query()
                ->where('is_packing_invoice', false)
                ->where('is_quotation_invoice', false)
                ->where('is_credit_note', false)
                ->where('is_debit_note', false)
                ->whereNotNull('invoice_number')
                ->lockForUpdate()
                ->get(['invoice_number']);

            $max = 0;
            foreach ($existing as $row) {
                if (preg_match('/^A(\d+)$/', (string) $row->invoice_number, $matches)) {
                    $max = max($max, (int) $matches[1]);
                }
            }

            return static::formatB2bNumber($max + 1);
        });
    }

    public static function financialYearLabel(?string $date = null): string
    {
        $timestamp = strtotime($date ?: now()->toDateString());
        $year = (int) date('Y', $timestamp);
        $month = (int) date('n', $timestamp);

        if ($month >= 4) {
            return sprintf('%d-%02d', $year, ($year + 1) % 100);
        }

        return sprintf('%d-%02d', $year - 1, $year % 100);
    }

    /**
     * Next quotation number for the calendar year (e.g. 0006/2026).
     */
    public static function nextQuotationNumber(?string $date = null): string
    {
        $year = date('Y', strtotime($date ?: now()->toDateString()));
        $suffix = '/'.$year;

        return DB::transaction(function () use ($suffix): string {
            $existing = static::query()
                ->where('is_quotation_invoice', true)
                ->where(function ($query) use ($suffix) {
                    $query->where('invoice_number', 'like', '%'.$suffix)
                        ->orWhere('sequence_name', 'like', '%'.$suffix);
                })
                ->lockForUpdate()
                ->get(['invoice_number', 'sequence_name']);

            $max = 0;
            foreach ($existing as $row) {
                foreach ([$row->invoice_number, $row->sequence_name] as $value) {
                    if (! $value || ! preg_match('/^(\d{4})'.preg_quote($suffix, '/').'$/', (string) $value, $matches)) {
                        continue;
                    }
                    $sequence = (int) $matches[1];
                    if ($sequence > $max) {
                        $max = $sequence;
                    }
                }
            }

            return str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT).$suffix;
        });
    }

    /**
     * Next packing slip number for the financial year (e.g. 0095/2026-27).
     */
    public static function nextPackingSlipNumber(?string $date = null): string
    {
        return static::nextFySeriesNumber(true, false, $date);
    }

    /**
     * Next holding invoice number for the financial year (e.g. 0072/2026-27).
     * Matches Odoo holding series (separate from packing slips).
     */
    public static function nextHoldingInvoiceNumber(?string $date = null): string
    {
        return static::nextFySeriesNumber(false, true, $date);
    }

    /**
     * Contiguous NNNN/YYYY-YY sequence within packing or holding bills for the FY.
     */
    protected static function nextFySeriesNumber(bool $packing, bool $holding, ?string $date = null): string
    {
        $fy = static::financialYearLabel($date);
        $suffix = '/'.$fy;

        return DB::transaction(function () use ($suffix, $packing, $holding): string {
            $existing = static::query()
                ->when($packing, fn ($q) => $q->where('is_packing_invoice', true))
                ->when($holding, fn ($q) => $q->where('is_holding_invoice', true)->where('is_packing_invoice', false))
                ->where(function ($query) use ($suffix) {
                    $query->where('invoice_number', 'like', '%'.$suffix)
                        ->orWhere('sequence_name', 'like', '%'.$suffix);
                })
                ->lockForUpdate()
                ->get(['invoice_number', 'sequence_name']);

            $max = 0;
            foreach ($existing as $row) {
                foreach ([$row->invoice_number, $row->sequence_name] as $value) {
                    if (! $value || ! preg_match('/^(\d{4})'.preg_quote($suffix, '/').'$/', (string) $value, $matches)) {
                        continue;
                    }
                    $sequence = (int) $matches[1];
                    if ($sequence > $max) {
                        $max = $sequence;
                    }
                }
            }

            return str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT).$suffix;
        });
    }

    /**
     * Next credit note number for the financial year (e.g. CR/40/2026-27).
     */
    public static function nextCreditNoteNumber(?string $date = null): string
    {
        $fy = static::financialYearLabel($date);
        $suffix = '/'.$fy;

        return DB::transaction(function () use ($suffix): string {
            $existing = static::query()
                ->where('is_credit_note', true)
                ->where(function ($query) use ($suffix) {
                    $query->where('invoice_number', 'like', 'CR/%'.$suffix)
                        ->orWhere('sequence_name', 'like', 'CR/%'.$suffix);
                })
                ->lockForUpdate()
                ->get(['invoice_number', 'sequence_name']);

            $max = 0;
            foreach ($existing as $row) {
                foreach ([$row->invoice_number, $row->sequence_name] as $value) {
                    if (! $value || ! preg_match('/^CR\/(\d+)'.preg_quote($suffix, '/').'$/', (string) $value, $matches)) {
                        continue;
                    }
                    $sequence = (int) $matches[1];
                    if ($sequence > $max) {
                        $max = $sequence;
                    }
                }
            }

            return 'CR/'.($max + 1).$suffix;
        });
    }

    /**
     * Next debit note number for the financial year (e.g. DR/12/2026-27).
     */
    public static function nextDebitNoteNumber(?string $date = null): string
    {
        $fy = static::financialYearLabel($date);
        $suffix = '/'.$fy;

        return DB::transaction(function () use ($suffix): string {
            $existing = static::query()
                ->where('is_debit_note', true)
                ->where(function ($query) use ($suffix) {
                    $query->where('invoice_number', 'like', 'DR/%'.$suffix)
                        ->orWhere('sequence_name', 'like', 'DR/%'.$suffix);
                })
                ->lockForUpdate()
                ->get(['invoice_number', 'sequence_name']);

            $max = 0;
            foreach ($existing as $row) {
                foreach ([$row->invoice_number, $row->sequence_name] as $value) {
                    if (! $value || ! preg_match('/^DR\/(\d+)'.preg_quote($suffix, '/').'$/', (string) $value, $matches)) {
                        continue;
                    }
                    $sequence = (int) $matches[1];
                    if ($sequence > $max) {
                        $max = $sequence;
                    }
                }
            }

            return 'DR/'.($max + 1).$suffix;
        });
    }

    public function isFreshDraft(): bool
    {
        return $this->saved_at === null
            && strtolower((string) $this->state) === 'draft'
            && strtolower((string) ($this->status ?? 'draft')) === 'draft'
            && strtolower((string) ($this->payment_state ?? '')) !== 'paid';
    }

    public function displayNumber(): string
    {
        if ($this->invoice_number) {
            return $this->invoice_number;
        }

        if ($this->is_credit_note || $this->is_debit_note || $this->is_holding_invoice || $this->is_packing_invoice || $this->is_quotation_invoice) {
            return $this->sequence_name ?: '#'.$this->id;
        }

        return 'NEW';
    }

    /**
     * Amount still due for list/tree views: 0 after Pay, otherwise outstanding total.
     */
    public function outstandingBalance(): float
    {
        $paymentState = (string) ($this->payment_state ?? '');
        if ($paymentState === 'paid') {
            return 0.0;
        }

        $balance = round((float) $this->balance, 2);
        $total = round((float) $this->total, 2);

        // Credit notes store signed (negative) totals that reduce sales.
        if ($this->is_credit_note) {
            return abs($balance) > 0.009 ? $balance : $total;
        }

        if (in_array($paymentState, ['partially_paid', 'partial'], true)) {
            return max(0.0, $balance);
        }

        return $balance > 0.009 ? $balance : $total;
    }

    protected $fillable = [
        'pharmacy_customer_id',
        'pharmacy_supplier_id',
        'source_supplier_invoice_id',
        'source_customer_invoice_id',
        'invoice_number',
        'invoice_date',
        'balance',
        'total',
        'payment_mode',
        'status',
        'saved_at',
        'state',
        'payment_state',
        'is_credit_customer',
        'is_holding_invoice',
        'is_packing_invoice',
        'is_quotation_invoice',
        'is_credit_note',
        'is_debit_note',
        'is_b2b_invoice',
        'phone_no',
        'address',
        'gst_type',
        'responsible_person_id',
        'pharmacy_doctor_id',
        'expiry_medicine',
        'product_search_enabled',
        'discount_category_id',
        'discount_type',
        'discount_rate',
        'discount_total',
        'subtotal',
        'expense',
        'expense_note',
        'expense_amt',
        'cgst',
        'sgst',
        'tax_total',
        'staff_verified_at',
        'verified_by',
        'billed_by',
        'delivery_date',
        'po_number',
        'invoice_amount',
        'previous_invoice',
        'holding_is_open',
        'packing_is_open',
        'quotation_is_open',
        'sequence_name',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'delivery_date' => 'date',
        'saved_at' => 'datetime',
        'staff_verified_at' => 'datetime',
        'balance' => 'float',
        'total' => 'float',
        'subtotal' => 'float',
        'expense' => 'float',
        'expense_amt' => 'float',
        'invoice_amount' => 'float',
        'product_search_enabled' => 'boolean',
        'discount_rate' => 'float',
        'discount_total' => 'float',
        'cgst' => 'float',
        'sgst' => 'float',
        'tax_total' => 'float',
        'is_credit_customer' => 'boolean',
        'is_holding_invoice' => 'boolean',
        'is_packing_invoice' => 'boolean',
        'is_quotation_invoice' => 'boolean',
        'is_credit_note' => 'boolean',
        'is_debit_note' => 'boolean',
        'is_b2b_invoice' => 'boolean',
        'holding_is_open' => 'boolean',
        'packing_is_open' => 'boolean',
        'quotation_is_open' => 'boolean',
        'expiry_medicine' => 'boolean',
        'rebill_snapshot' => 'array',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PharmacyCustomer::class, 'pharmacy_customer_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PharmacySupplier::class, 'pharmacy_supplier_id');
    }

    public function sourceSupplierInvoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class, 'source_supplier_invoice_id');
    }

    public function sourceCustomerInvoice(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_customer_invoice_id');
    }

    /**
     * Customer invoice created when this holding bill was imported to an invoice.
     */
    public function movedToCustomerInvoice(): HasOne
    {
        return $this->hasOne(self::class, 'source_customer_invoice_id');
    }

    /**
     * Regular / B2B sales bills (excludes holding, packing, quotation, credit/debit notes).
     */
    public function scopeSalesBills(Builder $query): Builder
    {
        return $query
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false);
    }

    /**
     * Bills that belong on the holding tree.
     *
     * A customer/B2B bill moved to holding leaves a frozen source row behind
     * (read-only, holding_is_open = false) so the original bill stays on record;
     * that source row is listed with customer bills, not with holding bills.
     */
    public function scopeHoldingBills(Builder $query): Builder
    {
        return $query->where('is_holding_invoice', true)
            ->where(function (Builder $inner): void {
                $inner->where('state', '!=', 'moved_to_holding')
                    ->orWhere('holding_is_open', true);
            });
    }

    /**
     * Posted sales invoices with an outstanding balance (or unpaid payment state).
     *
     * Uses balance > 0 as the primary signal. Also includes not_paid / partial states
     * and null payment_state (PostgreSQL excludes NULLs from WHERE NOT IN).
     */
    public function scopeUnpaidDues(Builder $query): Builder
    {
        return $query
            ->salesBills()
            ->where('state', 'posted')
            ->where(function (Builder $inner): void {
                $inner->where('balance', '>', 0)
                    ->orWhereNull('payment_state')
                    ->orWhereIn('payment_state', ['not_paid', 'partial', 'partially_paid']);
            })
            ->where(function (Builder $inner): void {
                $inner->whereNull('payment_state')
                    ->orWhereNotIn('payment_state', ['paid', 'in_payment', 'reversed']);
            });
    }

    /**
     * Credit bills that still occupy the customer's credit facility.
     * Cancelled / reversed bills must never consume the limit.
     */
    public function scopeCountingTowardCreditLimit(Builder $query): Builder
    {
        return $query
            ->where('payment_mode', 'credit')
            ->whereNotIn('state', ['cancelled', 'reversed'])
            ->where(function (Builder $inner): void {
                $inner->whereNull('status')
                    ->orWhereNotIn('status', ['cancelled', 'reversed']);
            })
            ->where(function (Builder $inner): void {
                $inner->whereNull('payment_state')
                    ->orWhereNotIn('payment_state', ['cancelled', 'reversed']);
            });
    }

    /**
     * Draft / holding credit totals that reserve facility before post.
     */
    public function scopeOpenCreditCommitments(Builder $query): Builder
    {
        return $query
            ->countingTowardCreditLimit()
            ->where(function (Builder $inner): void {
                $inner->whereIn('state', ['draft', 'holding', 'moved_to_holding'])
                    ->orWhere(function (Builder $status): void {
                        $status->whereIn('status', ['draft', 'holding', 'moved_to_holding'])
                            ->whereNotIn('state', ['posted', 'partial', 'paid', 'cancelled', 'reversed']);
                    });
            })
            // The frozen source bill behind an open holding bill must not reserve
            // the credit line a second time — the holding bill already does.
            ->where(function (Builder $inner): void {
                $inner->where('state', '!=', 'moved_to_holding')
                    ->orWhere('holding_is_open', true);
            });
    }

    /**
     * Posted unpaid credit balances (Used on the customer master).
     */
    public function scopePostedUnpaidCredit(Builder $query): Builder
    {
        return $query
            ->countingTowardCreditLimit()
            ->where('is_holding_invoice', false)
            ->whereIn('state', ['posted', 'partial'])
            ->where('balance', '!=', 0)
            ->where(function (Builder $inner): void {
                $inner->whereNull('payment_state')
                    ->orWhereNotIn('payment_state', ['paid', 'reversed', 'cancelled']);
            });
    }

    /**
     * Bills that belong under the B2B Invoices menu.
     */
    public function scopeB2bBills(Builder $query): Builder
    {
        return $query->salesBills()->where(function (Builder $inner) {
            $inner->where('is_b2b_invoice', true)
                ->orWhereHas('customer', fn (Builder $customer) => $customer->where('is_b2b', true));
        });
    }

    /**
     * Non-B2B customer invoices list.
     */
    public function scopeRegularCustomerBills(Builder $query): Builder
    {
        return $query->salesBills()
            ->where('is_b2b_invoice', false)
            ->where(function (Builder $inner) {
                $inner->whereNull('pharmacy_customer_id')
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->where('is_b2b', false));
            });
    }

    public function isB2bBill(): bool
    {
        if ($this->is_b2b_invoice) {
            return true;
        }

        // A### numbers are reserved for B2B (guards against a cleared is_b2b_invoice flag).
        if ($this->invoice_number && preg_match('/^A\d{3,}$/', (string) $this->invoice_number) === 1) {
            return true;
        }

        return (bool) ($this->customer?->is_b2b);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CustomerInvoiceLine::class);
    }

    public function responsiblePerson(): BelongsTo
    {
        return $this->belongsTo(PharmacyResponsible::class, 'responsible_person_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(PharmacyDoctor::class, 'pharmacy_doctor_id');
    }

    public function discountCategory(): BelongsTo
    {
        return $this->belongsTo(CustomerDiscount::class, 'discount_category_id');
    }

    public function billedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'billed_by');
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
