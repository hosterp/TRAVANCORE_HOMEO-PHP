<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\PharmacyEnquiryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyEnquiry extends Model implements AuditableContract
{
    use Auditable;

    /** @use HasFactory<PharmacyEnquiryFactory> */
    use HasFactory;

    protected $fillable = [
        'enquiry_date',
        'pharmacy_customer_id',
        'phone_number',
        'address',
        'state',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enquiry_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PharmacyCustomer::class, 'pharmacy_customer_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PharmacyEnquiryLine::class, 'pharmacy_enquiry_id')->orderBy('sort_order')->orderBy('id');
    }

    public function displayNumber(): string
    {
        return 'ENQ/'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
