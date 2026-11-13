<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerInvoiceIndexUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tree_view_shows_expiry_verify_billed_by_amounts_and_status(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'name' => 'CI Tree Biller '.uniqid(),
            ]);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CI Tree Customer '.uniqid(),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-10-30',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'expiry_medicine' => true,
            'staff_verified_at' => now(),
            'verified_by' => $user->id,
            'billed_by' => $user->id,
            'subtotal' => 952.38,
            'tax_total' => 47.62,
            'total' => 1000,
            'balance' => 1000,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
        ]);

        $response = $this->get(route('customer-invoices.index'));
        $response->assertOk();
        $response->assertSee('>Invoice Date</th>', false);
        $response->assertDontSee('>Date</th>', false);
        $response->assertDontSee('Expiry Medicine Bill');
        $response->assertSee('Verify Status');
        $response->assertSee('Billed By');
        $response->assertSee('Subtotal');
        $response->assertSee('Tax Amt');
        $response->assertSee('>Status</th>', false);
        $response->assertDontSee('>State</th>', false);
        $response->assertDontSee('>Open</a>', false);
        $response->assertDontSee('>Open</button>', false);
        $response->assertSee('ci-clickable-row', false);
        $response->assertSee('data-href="'.route('customer-invoices.edit', $invoice).'"', false);
        $response->assertSee($invoice->displayNumber(), false);
        $response->assertSee($customer->name);
        $response->assertDontSee('>Yes</td>', false);
        $response->assertSee('Verified');
        $response->assertSee($user->name);
        $response->assertSee('₹ 952.38', false);
        $response->assertSee('₹ 47.62', false);
        $response->assertSee('₹ 1,000.00', false);
        $response->assertSee('ci-row-posted', false);
    }

    public function test_tree_view_shows_move_to_holding_status_for_held_bills(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'moved_to_holding',
            'status' => 'moved_to_holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
            'billed_by' => $user->id,
            'total' => 200,
            'balance' => 200,
        ]);

        $response = $this->get(route('customer-invoices.index'));
        $response->assertOk();
        $response->assertSee('Move to Holding Invoice');
        $response->assertSee('ci-row-moved-to-holding', false);
        $response->assertSee($invoice->displayNumber(), false);
        $response->assertDontSee('>Open</a>', false);
    }
}
