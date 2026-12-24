<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacySupplier extends Model implements AuditableContract
{
    use Auditable;

    public const GST_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';

    protected $fillable = [
        'name',
        'place',
        'state',
        'reg_no',
        'is_b2b',
        'is_b2c',
        'is_interstate',
        'gst_no',
        'dl_no',
        'address',
        'photo_path',
        'mobile',
        'email',
        'credit_limit_amount',
        'credit_limit_days',
        'discount_category_id',
    ];

    protected $casts = [
        'is_b2b' => 'boolean',
        'is_b2c' => 'boolean',
        'is_interstate' => 'boolean',
        'credit_limit_amount' => 'float',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $supplier) {
            if ($supplier->is_b2b) {
                $supplier->is_b2c = false;
                $gst = strtoupper(trim((string) $supplier->gst_no));
                if (! preg_match(self::GST_REGEX, $gst)) {
                    throw ValidationException::withMessages([
                        'gst_no' => 'Invalid GST Number format.',
                    ]);
                }
                $supplier->gst_no = $gst;
            }

            if ($supplier->place) {
                $base = preg_replace('/,\s*'.preg_quote($supplier->place, '/').'$/i', '', $supplier->name) ?: $supplier->name;
                $supplier->name = trim($base).', '.$supplier->place;
            }
        });
    }

    public function discountCategory(): BelongsTo
    {
        return $this->belongsTo(CustomerDiscount::class, 'discount_category_id');
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(SupplierDiscount::class, 'pharmacy_supplier_id');
    }

    public function additionalDiscounts(): HasMany
    {
        return $this->hasMany(SupplierAdditionalDiscount::class, 'pharmacy_supplier_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class, 'pharmacy_supplier_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'pharmacy_supplier_id');
    }

    public function customerInvoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class, 'pharmacy_supplier_id');
    }
}
