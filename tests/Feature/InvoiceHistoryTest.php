<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InvoiceHistoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_main_menu_includes_invoice_history_link(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('>Invoice History</a>', false);
        $home->assertSee(route('invoice-history.index'), false);
    }

    public function test_menu_opens_wizard_first(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('invoice-history.index'))
            ->assertOk()
            ->assertSee('Customer Invoice History')
            ->assertSee('Financial Year')
            ->assertSee('OR')
            ->assertSee('TYPE INVOICE NUMBER', false)
            ->assertSee('Open')
            ->assertSee('Cancel')
            ->assertSee(route('invoice-history.open'), false);
    }

    public function test_wizard_open_with_filters_goes_to_list_page(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'IH Wizard Cust '.uniqid(),
        ]);
        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'total' => 100,
            'balance' => 100,
        ]);

        $this->get(route('invoice-history.open', [
            'pharmacy_customer_id' => $customer->id,
        ]))->assertRedirect(route('invoice-history.list', [
            'pharmacy_customer_id' => $customer->id,
        ]));

        $this->get(route('invoice-history.list', [
            'pharmacy_customer_id' => $customer->id,
        ]))
            ->assertOk()
            ->assertSee('Invoice History')
            ->assertSee('Refresh')
            ->assertSee('Invoice Paid?')
            ->assertSee($customer->name);
    }

    public function test_wizard_open_by_invoice_number_opens_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'IH Num Cust '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'invoice_number' => 'R8'.substr((string) time(), -3),
        ]);

        $this->get(route('invoice-history.open', [
            'invoice_no' => $invoice->invoice_number,
        ]))->assertRedirect(route('customer-invoices.edit', $invoice));
    }
}
