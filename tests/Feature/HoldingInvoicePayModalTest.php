<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HoldingInvoicePayModalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_holding_edit_page_hides_pay_and_shows_import_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $holding = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'total' => 300,
            'balance' => 300,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $response = $this->get(route('holding-invoices.edit', $holding));
        $response->assertOk();
        $response->assertDontSee('id="btn-pay-invoice"', false);
        $response->assertDontSee('name="open_pay"', false);
        $response->assertSee('Import to Invoice');
        $response->assertSee('js-open-holding-import-wizard', false);
        $response->assertSee('holding-import-password-wizard', false);
        $response->assertSee('holding-f12-password-wizard', false);
        $response->assertSee('is-paid-readonly', false);
    }

    public function test_holding_f12_save_opens_staff_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Hold F12 Customer '.uniqid(),
        ]);

        $holding = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'total' => 300,
            'balance' => 300,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $response = $this->put(route('holding-invoices.update', $holding), [
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'open_holding_f12' => '1',
            'lines' => [],
        ]);

        $response->assertRedirect(route('holding-invoices.edit', $holding));
        $response->assertSessionHas('open_holding_f12', true);
    }
}
