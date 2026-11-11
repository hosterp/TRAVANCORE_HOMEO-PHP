<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerQuickCreateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_invoice_customer_field_is_typeahead_match_or_create(): void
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
            ->assertSee('id="invoice-customer-search"', false)
            ->assertSee('id="invoice-customer-suggestions"', false)
            ->assertSee('invoice-customer-combobox', false)
            ->assertSee('createCustomerUrl', false)
            ->assertSee('customerOptionsUrl', false)
            ->assertSee('refreshCustomerCatalog', false)
            ->assertSee('customerCatalog', false)
            ->assertSee('browse customer names', false)
            ->assertSee('listCustomerOptions().slice(0, 50)', false)
            ->assertSee('customerNameMatchesQuery', false)
            ->assertSee('resolveCustomerInput', false)
            ->assertDontSee('invoice-customer-type-filter', false)
            ->assertDontSee('customerMatchesTypeFilter', false)
            ->assertDontSee('data-customer-type="b2b"', false)
            ->assertDontSee('data-customer-type="b2c"', false)
            ->assertDontSee('data-customer-type="credit"', false)
            ->assertSee('is_credit_customer', false)
            ->assertSee('syncPaymentModeForCustomer', false)
            ->assertSee("isCreditCustomer ? 'credit' : 'cash'", false)
            ->assertSee("credentials: 'same-origin'", false)
            ->assertDontSee('value="__create__"', false)
            ->assertDontSee('value="__edit__"', false)
            ->assertDontSee('create-customer-wizard', false)
            ->assertDontSee('invoice-customer-select-sr', false);
    }

    public function test_b2b_invoice_has_no_customer_type_filter(): void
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
            'is_b2b_invoice' => true,
        ]);

        $this->get(route('b2b-invoices.edit', $invoice))
            ->assertOk()
            ->assertDontSee('invoice-customer-type-filter', false)
            ->assertDontSee('data-customer-type="b2b"', false)
            ->assertDontSee('data-customer-type="all"', false)
            ->assertDontSee('data-customer-type="credit"', false);
    }

    public function test_customer_names_list_out_on_ci_b2b_credit_note_and_quotation(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $b2bCustomerName = 'LISTOUT B2B '.strtoupper(uniqid());
        $b2cCustomerName = 'LISTOUT B2C '.strtoupper(uniqid());
        PharmacyCustomer::query()->create([
            'name' => $b2bCustomerName,
            'phone' => '9000000099',
            'is_b2b' => true,
            'is_b2c' => false,
        ]);
        PharmacyCustomer::query()->create([
            'name' => $b2cCustomerName,
            'phone' => '9000000098',
            'is_b2b' => false,
            'is_b2c' => true,
        ]);

        $ci = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $b2b = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => true,
        ]);
        $cn = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
        ]);
        $quotation = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_quotation_invoice' => true,
            'quotation_is_open' => true,
        ]);

        $this->get(route('customer-invoices.edit', $ci))
            ->assertOk()
            ->assertSee($b2cCustomerName, false)
            ->assertDontSee($b2bCustomerName, false)
            ->assertSee('excludeB2bFromCustomerList', false)
            ->assertSee('customerAllowedInList', false)
            ->assertDontSee('invoice-customer-type-filter', false);

        $this->get(route('b2b-invoices.edit', $b2b))
            ->assertOk()
            ->assertSee('B2B TAX INVOICE', false)
            ->assertSee($b2bCustomerName, false)
            ->assertDontSee($b2cCustomerName, false)
            ->assertSee('restrictCustomerListToB2b', false)
            ->assertDontSee('invoice-customer-type-filter', false);

        foreach ([
            route('credit-notes.edit', $cn),
            route('quotations.edit', $quotation),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee($b2bCustomerName, false)
                ->assertSee($b2cCustomerName, false)
                ->assertSee('customerCatalog', false)
                ->assertSee('listCustomerOptions().slice(0, 50)', false)
                ->assertDontSee('invoice-customer-type-filter', false);
        }
    }

    public function test_quick_store_creates_customer_json(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'WALK-IN CUSTOMER '.strtoupper(uniqid());

        $response = $this->postJson(route('masters.customers.quick-store'), [
            'name' => $name,
            'phone' => '9876543210',
            'is_b2b' => true,
            'is_b2c' => false,
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', $name)
            ->assertJsonPath('phone', '9876543210')
            ->assertJsonPath('is_b2b', true)
            ->assertJsonPath('is_b2c', false);

        $this->assertDatabaseHas('pharmacy_customers', [
            'name' => $name,
            'phone' => '9876543210',
            'is_b2b' => true,
            'is_b2c' => false,
        ]);
    }

    public function test_quick_update_renames_customer_json(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Old Customer '.uniqid(),
            'phone' => '9000000000',
        ]);

        $newName = 'EDITED CUSTOMER '.strtoupper(uniqid());

        $this->putJson(route('masters.customers.quick-update', $customer), [
            'name' => $newName,
            'phone' => '9111111111',
        ])
            ->assertOk()
            ->assertJsonPath('id', $customer->id)
            ->assertJsonPath('name', $newName)
            ->assertJsonPath('phone', '9111111111');

        $this->assertDatabaseHas('pharmacy_customers', [
            'id' => $customer->id,
            'name' => $newName,
            'phone' => '9111111111',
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
