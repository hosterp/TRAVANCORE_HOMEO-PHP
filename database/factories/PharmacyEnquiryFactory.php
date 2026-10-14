<?php

namespace Database\Factories;

use App\Models\PharmacyEnquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PharmacyEnquiry>
 */
class PharmacyEnquiryFactory extends Factory
{
    protected $model = PharmacyEnquiry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enquiry_date' => now()->toDateString(),
            'pharmacy_customer_id' => null,
            'phone_number' => null,
            'address' => null,
            'state' => 'draft',
        ];
    }
}
