<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerQuickCreateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_invoice_customer_dropdown_includes_create_option(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->get(route('customer-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('name="pharmacy_customer_id"', false)
            ->assertSee('id="invoice-customer"', false)
            ->assertSee('value="__create__"', false)
            ->assertSee('+ Create new customer…', false)
            ->assertSee('create-customer-wizard', false)
            ->assertSee('createCustomerUrl', false);
    }

    public function test_quick_store_creates_customer_json(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'Walk-in Customer '.uniqid();

        $response = $this->postJson(route('masters.customers.quick-store'), [
            'name' => $name,
            'phone' => '9876543210',
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', $name)
            ->assertJsonPath('phone', '9876543210');

        $this->assertDatabaseHas('pharmacy_customers', [
            'name' => $name,
            'phone' => '9876543210',
        ]);
    }

    public function test_quick_store_requires_name(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->postJson(route('masters.customers.quick-store'), [
            'name' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }
}
