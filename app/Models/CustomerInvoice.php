<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class CustomerInvoice extends Model
{
    protected static function booted(): void
    {
        static::created(function (CustomerInvoice $invoice): void {
            if ($invoice->is_packing_invoice) {
                if ($invoice->invoice_number && preg_match('/^\d{4}\/\d{4}-\d{2}$/', $invoice->invoice_number)) {
                    return;
                }

                $number = static::nextPackingSlipNumber(
                    $invoice->invoice_date?->toDateString() ?? now()->toDateString()
                );

                $invoice->forceFill([
                    'invoice_number' => $number,
                    'sequence_name' => $number,
                ])->saveQuietly();

                return;
            }

            if ($invoice->is_holding_invoice || $invoice->is_quotation_invoice) {
                return;
            }

            if ($invoice->invoice_number && preg_match('/^R\d{4,}$/', $invoice->invoice_number)) {
                return;
            }

            $invoice->forceFill([
                'invoice_number' => static::formatRegularNumber((int) $invoice->id),
            ])->saveQuietly();
        });
    }

    public static function formatRegularNumber(int $id): string
    {
        return 'R'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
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
     * Next packing slip number for the financial year (e.g. 0095/2026-27).
     */
    public static function nextPackingSlipNumber(?string $date = null): string
    {
        $fy = static::financialYearLabel($date);
        $suffix = '/'.$fy;

        return DB::transaction(function () use ($suffix): string {
            $existing = static::query()
                ->where('is_packing_invoice', true)
                ->where(function ($query) use ($suffix) {
                    $query->where('invoice_number', 'like', '%'.$suffix)
                        ->orWhere('sequence_name', 'like', '%'.$suffix);
                })
                ->lockForUpdate()
                ->get(['invoice_number', 'sequence_name']);

            $max = 0;
            foreach ($existing as $row) {
                foreach ([$row->invoice_number, $row->sequence_name] as $value) {
                    if (! $value || ! str_ends_with((string) $value, $suffix)) {
                        continue;
                    }
                    $sequence = (int) strtok((string) $value, '/');
                    if ($sequence > $max) {
                        $max = $sequence;
                    }
                }
            }

            return str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT).$suffix;
        });
    }

    public function displayNumber(): string
    {
        if ($this->invoice_number) {
            return $this->invoice_number;
        }

        if ($this->is_holding_invoice || $this->is_packing_invoice || $this->is_quotation_invoice) {
            return $this->sequence_name ?: '#'.$this->id;
        }

        return $this->id ? static::formatRegularNumber((int) $this->id) : 'NEW';
    }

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
        'pharmacy_doctor_id',
        'expiry_medicine',
        'discount_category_id',
        'discount_type',
        'discount_rate',
        'discount_total',
        'subtotal',
        'expense',
        'expense_amt',
        'cgst',
        'sgst',
        'tax_total',
        'staff_verified_at',
        'verified_by',
        'billed_by',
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
        'expense_amt' => 'float',
        'discount_rate' => 'float',
        'discount_total' => 'float',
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
        'expiry_medicine' => 'boolean',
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
