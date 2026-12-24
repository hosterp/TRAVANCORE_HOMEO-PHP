<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class SupplierInvoice extends Model implements AuditableContract
{
    use Auditable;

    public function auditModule(): string
    {
        return 'supplier_invoice';
    }

    protected static function booted(): void
    {
        static::creating(function (SupplierInvoice $invoice): void {
            if ($invoice->pharmacy_inv_no) {
                return;
            }

            $invoice->pharmacy_inv_no = static::nextPharmacyInvNo(
                $invoice->invoice_date?->toDateString() ?? now()->toDateString()
            );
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
     * Next continuous series number for the financial year (reuses discarded latest numbers).
     */
    public static function nextPharmacyInvNo(?string $date = null): string
    {
        $fy = static::financialYearLabel($date);
        $suffix = '/'.$fy;

        return DB::transaction(function () use ($suffix): string {
            $existing = static::query()
                ->where('pharmacy_inv_no', 'like', '%'.$suffix)
                ->lockForUpdate()
                ->pluck('pharmacy_inv_no');

            $max = 0;
            foreach ($existing as $pharmacyInvNo) {
                $sequence = (int) strtok((string) $pharmacyInvNo, '/');
                if ($sequence > $max) {
                    $max = $sequence;
                }
            }

            return str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT).$suffix;
        });
    }

    public function displayNumber(): string
    {
        return $this->pharmacy_inv_no ?: ($this->supplier_invoice_no ?: '#'.$this->id);
    }

    protected $fillable = [
        'pharmacy_inv_no',
        'pharmacy_supplier_id',
        'company_id',
        'total_box',
        'supplier_invoice_no',
        'po_number',
        'invoice_date',
        'delivery_date',
        'invoice_amount',
        'previous_invoice',
        'address',
        'supplier_state',
        'state',
        'saved_at',
        'tax',
        'subtotal',
        'bill_discount',
        'discount_total',
        'total',
        'balance',
        'payment_mode',
        'payment_amount',
        'cash_given',
        'payment_date',
        'payment_ref',
        'remarks',
        'validated_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'delivery_date' => 'date',
        'saved_at' => 'datetime',
        'payment_date' => 'date',
        'invoice_amount' => 'float',
        'tax' => 'float',
        'subtotal' => 'float',
        'bill_discount' => 'float',
        'discount_total' => 'float',
        'total' => 'float',
        'balance' => 'float',
        'payment_amount' => 'float',
        'cash_given' => 'float',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PharmacySupplier::class, 'pharmacy_supplier_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(PharmacyCompany::class, 'company_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_number', 'name');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SupplierInvoiceLine::class);
    }
}
