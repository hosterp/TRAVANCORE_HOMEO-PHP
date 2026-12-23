<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CreditNoteIndexUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_credit_note_tree_shows_status_columns_colors_and_no_open_button(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'name' => 'Credit Tree Biller '.uniqid(),
            ]);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Credit Tree Customer '.uniqid(),
        ]);

        $open = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-02',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
            'invoice_number' => 'CR/'.uniqid(),
            'billed_by' => $user->id,
            'total' => -250,
            'balance' => -250,
        ]);

        $posted = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-01',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'is_credit_note' => true,
            'invoice_number' => 'CR/P'.uniqid(),
            'billed_by' => $user->id,
            'total' => -180,
            'balance' => 0,
        ]);

        $cancelled = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-10-30',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'cancelled',
            'status' => 'cancelled',
            'payment_state' => 'cancelled',
            'is_credit_note' => true,
            'invoice_number' => 'CR/C'.uniqid(),
            'billed_by' => $user->id,
            'total' => -100,
            'balance' => 0,
        ]);

        $moved = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-10-28',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'moved_to_holding',
            'status' => 'moved_to_holding',
            'is_credit_note' => true,
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'invoice_number' => 'HOLD/'.uniqid(),
            'billed_by' => $user->id,
            'total' => -75,
            'balance' => -75,
        ]);

        $response = $this->get(route('credit-notes.index'));
        $response->assertOk();
        $response->assertSee('>Invoice Number</th>', false);
        $response->assertSee('>Customer Name</th>', false);
        $response->assertDontSee('>Supplier</th>', false);
        $response->assertSee('>Invoice Date</th>', false);
        $response->assertSee('>Billed By</th>', false);
        $response->assertSee('>Balance</th>', false);
        $response->assertSee('>Total</th>', false);
        $response->assertSee('>Status</th>', false);
        $response->assertDontSee('>State</th>', false);
        $response->assertDontSee('>Open</a>', false);
        $response->assertDontSee('Verify Status');
        $response->assertDontSee('Expiry Medicine Bill');
        $response->assertSee('ci-clickable-row', false);
        $response->assertSee('ci-row-draft', false);
        $response->assertSee('ci-row-posted', false);
        $response->assertSee('ci-row-cancelled', false);
        $response->assertSee('ci-row-moved-to-holding', false);
        $response->assertSee('>draft</span>', false);
        $response->assertDontSee('>Open</span>', false);
        $response->assertSee('posted');
        $response->assertSee('cancelled');
        $response->assertSee('Add it onto customer invoice');
        $response->assertDontSee('Move to Holding Invoice');
        $response->assertSee('Color &amp; Status Reference', false);
        $response->assertSee($open->displayNumber(), false);
        $response->assertSee($posted->displayNumber(), false);
        $response->assertSee($cancelled->displayNumber(), false);
        $response->assertSee($moved->displayNumber(), false);
        $response->assertSee($customer->name);
        $response->assertSee($user->name);
        $response->assertSee(route('credit-notes.edit', $open), false);
        $response->assertSee(route('credit-notes.show', $cancelled), false);
    }
}
