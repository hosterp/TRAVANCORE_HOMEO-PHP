<?php

namespace Tests\Feature;

use App\Models\PharmacyCustomer;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_potency_name_must_be_unique(): void
    {
        $this->actingAsUser();

        PharmacyPotency::create(['name' => '200CH']);

        $response = $this->post(route('masters.potencies.store'), [
            'name' => '200CH',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertSame(1, PharmacyPotency::query()->where('name', '200CH')->count());
    }

    public function test_group_tax_must_be_five_twelve_or_eighteen(): void
    {
        $this->actingAsUser();

        $response = $this->from(route('masters.groups.create'))
            ->post(route('masters.groups.store'), [
                'name' => 'Invalid Tax Group',
                'hsn' => '30049011',
                'type' => 'rate',
                'tax' => 28,
            ]);

        $response->assertSessionHasErrors([
            'tax' => 'Group tax must be 5%, 12%, or 18% only.',
        ]);
        $this->assertDatabaseMissing('pharmacy_groups', ['name' => 'Invalid Tax Group']);
    }

    public function test_supplier_b2b_requires_valid_indian_gst(): void
    {
        $this->actingAsUser();

        $response = $this->from(route('masters.suppliers.create'))
            ->post(route('masters.suppliers.store'), [
                'name' => 'Bad GST Supplier',
                'place' => 'Kochi',
                'is_b2b' => '1',
                'gst_no' => 'INVALID',
            ]);

        $response->assertSessionHasErrors('gst_no');
        $this->assertDatabaseMissing('pharmacy_suppliers', ['gst_no' => 'INVALID']);

        $ok = $this->post(route('masters.suppliers.store'), [
            'name' => 'Alpha Pharma Distributors',
            'place' => 'Kochi',
            'is_b2b' => '1',
            'gst_no' => '32AAEPM1234C1Z5',
        ]);

        $ok->assertRedirect(route('masters.suppliers.index'));
        $this->assertDatabaseHas('pharmacy_suppliers', [
            'gst_no' => '32AAEPM1234C1Z5',
            'name' => 'ALPHA PHARMA DISTRIBUTORS, KOCHI',
        ]);
    }

    public function test_customer_credit_remaining_initialized_on_create(): void
    {
        $this->actingAsUser();

        $response = $this->post(route('masters.customers.store'), [
            'name' => 'Dr. Ramesh Kumar',
            'credit_limit_amount' => 10000,
            'credit_limit_days' => 30,
            'is_credit_customer' => '1',
        ]);

        $response->assertRedirect(route('masters.customers.index'));

        $customer = PharmacyCustomer::query()
            ->where('name', 'ilike', 'DR. RAMESH KUMAR')
            ->latest('id')
            ->first();
        $this->assertNotNull($customer);
        $this->assertEquals(10000, (float) $customer->credit_remaining_amount);
        $this->assertEquals(10000, (float) $customer->credit_limit_amount);
        $this->assertSame(now()->addDays(30)->toDateString(), $customer->credit_end_date?->toDateString());
    }
}
