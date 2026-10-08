<?php

namespace Tests\Feature\Pharmacy;

use App\Models\PharmacyGroup;
use App\Models\PharmacyPotency;
use App\Models\PharmacyCustomer;
use App\Models\PharmacySupplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MasterValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_potency_name_must_be_unique(): void
    {
        $user = User::factory()->create();
        PharmacyPotency::create(['name' => '200CH']);

        $response = $this->actingAs($user)->post(route('masters.potencies.store'), ['name' => '200CH']);
        $response->assertSessionHasErrors('name');
    }

    public function test_group_tax_must_be_5_12_or_18(): void
    {
        $this->expectException(ValidationException::class);
        PharmacyGroup::create(['name' => 'Bad Tax', 'hsn' => '3004', 'type' => 'rate', 'tax' => 10]);
    }

    public function test_group_tax_12_saves(): void
    {
        $group = PharmacyGroup::create(['name' => 'Good Tax', 'hsn' => '3004', 'type' => 'rate', 'tax' => 12]);
        $this->assertDatabaseHas('pharmacy_groups', ['id' => $group->id, 'tax' => 12]);
    }

    public function test_supplier_invalid_gst_rejected(): void
    {
        $this->expectException(ValidationException::class);
        PharmacySupplier::create([
            'name' => 'Bad GST Co',
            'place' => 'Kochi',
            'is_b2b' => true,
            'gst_no' => '12345ABC',
        ]);
    }

    public function test_customer_credit_remaining_initialized(): void
    {
        $customer = PharmacyCustomer::create([
            'name' => 'Dr. Ramesh Kumar',
            'credit_limit_amount' => 10000,
            'credit_limit_days' => 30,
        ]);
        $this->assertEquals(10000, (float) $customer->credit_remaining_amount);
        $this->assertNotNull($customer->credit_end_date);
    }
}
