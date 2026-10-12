<?php

namespace Database\Factories;

use App\Models\PharmacySupplier;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    protected $model = PurchaseOrder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => PharmacySupplier::query()->value('id')
                ?? PharmacySupplier::query()->create(['name' => 'PO Supplier '.uniqid()])->id,
            'state' => 'order',
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ];
    }

    public function purchased(): static
    {
        return $this->state(fn (): array => ['state' => 'purchased']);
    }
}
