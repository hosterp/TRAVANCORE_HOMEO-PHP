<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HoldingInvoiceFormUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_holding_form_hides_expiry_lookups_and_shows_credit_filter_and_doctor(): void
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
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $response = $this->get(route('holding-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertDontSee('Expiry Medicine');
        $response->assertDontSee('id="expiry-medicine"', false);
        $response->assertDontSee('Select Holding Invoice');
        $response->assertDontSee('Select Customer Invoice');
        $response->assertDontSee('Moved to Customer Invoice');
        $response->assertDontSee('>Payment Mode</td>', false);
        $response->assertSee('type="hidden" name="payment_mode"', false);
        $response->assertDontSee('Show credit customers only');
        $response->assertDontSee('>All</button>', false);
        $response->assertDontSee('>B2B</button>', false);
        $response->assertDontSee('>B2C</button>', false);
        $response->assertDontSee('>Credit</button>', false);
        $response->assertSee(route('masters.doctors.quick-store'), false);
        $response->assertSee(route('masters.doctors.quick-update', ['doctor' => '__ID__']), false);
        $response->assertSee('id="invoice-doctor-search"', false);
        $response->assertSee('From Doctor (visible search or hidden select), Enter jumps to first Product', false);
        $response->assertSee('credit-limit-banner', false);
        $response->assertSee('Open Search');

        $invoice->update(['state' => 'moved', 'status' => 'moved', 'holding_is_open' => false]);
        $imported = $this->get(route('holding-invoices.edit', $invoice));
        $imported->assertOk();
        $imported->assertSee('Moved to Customer Invoice');
    }
}
