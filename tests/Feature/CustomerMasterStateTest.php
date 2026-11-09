<?php

namespace Tests\Feature;

use App\Models\PharmacyCustomer;
use App\Models\User;
use App\Support\IndianStates;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerMasterStateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_form_shows_state_with_statewise_number(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($user);

        $response = $this->get(route('masters.customers.create'));
        $response->assertOk();
        $response->assertSee('name="state"', false);
        $response->assertSee('Statewise Number');
        $response->assertSee('Kerala-32');
        $response->assertSee('Tamil Nadu-33');
        $response->assertSee('data-state-code', false);
        $response->assertSee('Includes GST statewise number', false);
    }

    public function test_customer_store_saves_state_with_gst_code(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($user);

        $name = 'State Customer '.uniqid();
        $this->post(route('masters.customers.store'), [
            'name' => $name,
            'state' => 'Kerala-32',
            'place' => 'Kochi',
            'is_b2c' => '1',
        ])->assertRedirect(route('masters.customers.index'));

        $customer = PharmacyCustomer::query()->where('name', $name)->first()
            ?? PharmacyCustomer::query()->where('name', strtoupper($name))->first();

        $this->assertNotNull($customer);
        $this->assertSame('Kerala-32', $customer->state);
        $this->assertSame('32', IndianStates::codeFrom($customer->state));
    }

    public function test_customer_store_normalizes_plain_state_name_to_coded_value(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($user);

        $name = 'Legacy State Customer '.uniqid();
        $this->post(route('masters.customers.store'), [
            'name' => $name,
            'state' => 'Kerala',
            'is_b2c' => '1',
        ])->assertRedirect(route('masters.customers.index'));

        $customer = PharmacyCustomer::query()->where('name', $name)->first()
            ?? PharmacyCustomer::query()->where('name', strtoupper($name))->first();

        $this->assertNotNull($customer);
        $this->assertSame('Kerala-32', $customer->state);
    }
}
