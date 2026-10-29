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
        $response->assertSee('Contact');
        $response->assertSee('Registration');
        $response->assertSee('Credit Limit');
        $response->assertSee('customer-flags-bar', false);
        $response->assertSee('customer-field-pair', false);
        $response->assertSee('Advance Amount');
        $response->assertSee('name="advance_amount"', false);
        $response->assertSee('Old Balance');
        $response->assertSee('Interstate Customer');
        $response->assertSee('name="is_interstate"', false);
        $response->assertSee('State');
        $response->assertSee('name="state"', false);
        $response->assertSee('Kerala');
        $response->assertSee('Tamil Nadu');
        $response->assertSee('Ladakh');
        $response->assertSee('Reg No');
        $response->assertSee('DL No');
        $response->assertSee('name="reg_no"', false);
        $response->assertSee('name="dl_no"', false);
        $response->assertSee('js-gst-input', false);
        $response->assertSee('32AAAAA0000A1Z5');
        $response->assertSee('js/pharmacy/gst-input.js', false);
        $response->assertSee('syncEndDateFromDays', false);
        $response->assertSee('id="credit_limit_days"', false);
        $response->assertSee('id="credit_end_date"', false);
    }

    public function test_customer_store_saves_advance_amount(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'Advance Customer '.uniqid();

        $response = $this->post(route('masters.customers.store'), [
            'name' => $name,
            'state' => 'Kerala',
            'reg_no' => 'REG- Cust-1',
            'dl_no' => 'DL-Cust-1',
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
        $this->assertSame('Kerala', $customer->state);
        $this->assertSame('REG- CUST-1', $customer->reg_no);
        $this->assertSame('DL-CUST-1', $customer->dl_no);
    }

    public function test_credit_limit_days_sets_credit_end_date_when_missing(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'Days Customer '.uniqid();

        $this->post(route('masters.customers.store'), [
            'name' => $name,
            'credit_limit_amount' => 500,
            'credit_limit_days' => 15,
        ])->assertRedirect(route('masters.customers.index'));

        $customer = PharmacyCustomer::query()
            ->where('name', 'ilike', mb_strtoupper($name))
            ->latest('id')
            ->first();

        $this->assertNotNull($customer);
        $this->assertSame(15, (int) $customer->credit_limit_days);
        $this->assertSame(now()->addDays(15)->toDateString(), $customer->credit_end_date?->toDateString());
    }
}
