<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HoldingInvoiceIndexUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_holding_tree_shows_rearranged_columns_status_and_row_open(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'name' => 'Holding Tree Biller '.uniqid(),
            ]);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Holding Tree Customer '.uniqid(),
        ]);

        $fromCustomer = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-02',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'moved_to_holding',
            'status' => 'moved_to_holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'invoice_number' => 'HOLD/'.uniqid(),
            'billed_by' => $user->id,
            'total' => 250,
            'balance' => 250,
        ]);

        $cancelled = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-01',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'cancelled',
            'status' => 'cancelled',
            'payment_state' => 'cancelled',
            'is_holding_invoice' => true,
            'holding_is_open' => false,
            'invoice_number' => 'HOLD/C'.uniqid(),
            'billed_by' => $user->id,
            'total' => 100,
            'balance' => 0,
        ]);

        $response = $this->get(route('holding-invoices.index'));
        $response->assertOk();
        $response->assertSee('>Invoice Number</th>', false);
        $response->assertSee('>Customer Name</th>', false);
        $response->assertSee('>Invoice Date</th>', false);
        $response->assertSee('>Billed By</th>', false);
        $response->assertSee('>Balance</th>', false);
        $response->assertSee('>Total</th>', false);
        $response->assertSee('>Status</th>', false);
        $response->assertDontSee('>State</th>', false);
        $response->assertDontSee('>Open</a>', false);
        $response->assertDontSee('Verify Status');
        $response->assertSee('ci-clickable-row', false);
        $response->assertSee('ci-row-moved-to-holding', false);
        $response->assertSee('ci-row-cancelled', false);
        $response->assertSee('Imported from Customer Invoice');
        $response->assertDontSee('>Move to Holding Invoice<', false);
        $response->assertSee('cancelled');
        $response->assertSee($fromCustomer->displayNumber(), false);
        $response->assertSee($cancelled->displayNumber(), false);
        $response->assertSee($customer->name);
        $response->assertSee($user->name);
        $response->assertSee(route('holding-invoices.edit', $fromCustomer), false);
    }

    public function test_holding_tree_shows_import_from_packing_slip_for_packing_origin_bills(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $fromPacking = CustomerInvoice::query()->create([
            'invoice_date' => '2026-11-03',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'moved_to_holding',
            'status' => 'moved_to_holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'is_packing_invoice' => true,
            'packing_is_open' => false,
            'invoice_number' => 'HOLD/PK'.uniqid(),
            'billed_by' => $user->id,
            'total' => 175,
            'balance' => 175,
        ]);

        $response = $this->get(route('holding-invoices.index'));
        $response->assertOk();
        $response->assertSee('Import from packing slip');
        $response->assertDontSee('>Move to Holding Invoice<', false);
        $response->assertSee($fromPacking->displayNumber(), false);
        $response->assertSee('ci-row-moved-to-holding', false);

        $form = $this->get(route('holding-invoices.edit', $fromPacking));
        $form->assertOk();
        $form->assertSee('Import from packing slip');
        $form->assertDontSee('Move to Holding Invoice');
    }
}
