<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class CustomerFormUiTest extends TestCase
{
    public function test_customer_create_page_uses_supplier_invoice_card_theme(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('masters.customers.create'));
        $response->assertOk();
        $response->assertSee('New Customer');
        $response->assertSee('Create and manage customer master details easily.');
        $response->assertSee('cm-card', false);
        $response->assertSee('cm-card-head', false);
        $response->assertSee('cm-card-title', false);
        $response->assertSee('cm-btn-primary', false);
        $response->assertSee('#1a8a34', false);
        $response->assertSee('#e8f5e9', false);
        $response->assertSee('images/supplier-invoice/leaves.svg', false);
        $response->assertSee('Contact</h2>', false);
        $response->assertSee('Registration</h2>', false);
        $response->assertSee('Credit Limit</h2>', false);
        $response->assertSee('Type</h2>', false);
        $response->assertSee('id="customer-form"', false);
        $response->assertSee('name="name"', false);
        $response->assertSee('name="is_b2b"', false);
        $response->assertSee('name="is_b2c"', false);
        $response->assertSee('name="credit_limit_amount"', false);
        $response->assertSee('name="advance_amount"', false);
        $response->assertDontSee('list-page-subtitle">Master form', false);
    }
}
