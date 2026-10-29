<?php

namespace Tests\Feature;

use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerAdvanceAmountTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_create_form_shows_advance_amount_field(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('masters.customers.create'));

        $response->assertOk();
        $response->assertSee('Advance Amount');
        $response->assertSee('name="advance_amount"', false);
        $response->assertSee('Old Balance');
        $response->assertSee('Interstate Customer');
        $response->assertSee('name="is_interstate"', false);
    }

    public function test_customer_store_saves_advance_amount(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'Advance Customer '.uniqid();

        $response = $this->post(route('masters.customers.store'), [
            'name' => $name,
            'old_balance' => 100,
            'advance_amount' => 250.50,
            'is_interstate' => '1',
            'credit_limit_amount' => 0,
            'credit_limit_days' => 0,
        ]);

        $response->assertRedirect(route('masters.customers.index'));

        $customer = PharmacyCustomer::query()
            ->where('name', 'ilike', mb_strtoupper($name))
            ->latest('id')
            ->first();
        $this->assertNotNull($customer);
        $this->assertSame(250.5, (float) $customer->advance_amount);
        $this->assertSame(100.0, (float) $customer->old_balance);
        $this->assertTrue((bool) $customer->is_interstate);
    }
}
