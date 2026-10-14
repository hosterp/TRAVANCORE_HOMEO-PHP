<?php

namespace Tests\Feature;

use App\Models\PharmacySupplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierMasterCreateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_supplier_can_be_created_without_credit_limit_fields(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'Walk-in Supplier '.uniqid();

        $response = $this->post(route('masters.suppliers.store'), [
            'name' => $name,
            'place' => 'Kochi',
            'credit_limit_amount' => null,
            'credit_limit_days' => null,
        ]);

        $response->assertRedirect(route('masters.suppliers.index'));

        $supplier = PharmacySupplier::query()
            ->where('name', 'like', $name.'%')
            ->latest('id')
            ->first();

        $this->assertNotNull($supplier);
        $this->assertEqualsWithDelta(0.0, (float) $supplier->credit_limit_amount, 0.01);
        $this->assertSame(0, (int) $supplier->credit_limit_days);
    }
}
