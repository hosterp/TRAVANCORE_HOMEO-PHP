<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PackingSlipIndexUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_packing_tree_shows_status_columns_colors_and_move_to_holding(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'name' => 'Packing Tree Biller '.uniqid(),
            ]);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Packing Tree Customer '.uniqid(),
        ]);

        $open = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-02',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
            'invoice_number' => 'PK/'.uniqid(),
            'billed_by' => $user->id,
            'total' => 250,
            'balance' => 250,
        ]);

        $moved = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-01',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'moved_to_holding',
            'status' => 'moved_to_holding',
            'is_packing_invoice' => true,
            'packing_is_open' => false,
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'invoice_number' => 'HOLD/'.uniqid(),
            'billed_by' => $user->id,
            'total' => 180,
            'balance' => 180,
        ]);

        $cancelled = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-10-30',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'cancelled',
            'status' => 'cancelled',
            'payment_state' => 'cancelled',
            'is_packing_invoice' => true,
            'packing_is_open' => false,
            'invoice_number' => 'PK/C'.uniqid(),
            'billed_by' => $user->id,
            'total' => 100,
            'balance' => 0,
        ]);

        $response = $this->get(route('packing-slips.index'));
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
        $response->assertDontSee('Expiry Medicine Bill');
        $response->assertSee('ci-clickable-row', false);
        $response->assertSee('ci-row-open', false);
        $response->assertSee('ci-row-moved-to-holding', false);
        $response->assertSee('ci-row-cancelled', false);
        $response->assertSee('Open');
        $response->assertSee('Import from packing slip');
        $response->assertDontSee('Move to Holding Invoice');
        $response->assertSee('Color &amp; Status Reference', false);
        $response->assertSee('> Paid</span>', false);
        $response->assertDontSee('Paid / Posted');
        $response->assertSee('Moved to Hold');
        $response->assertDontSee('> Moved</span>', false);
        $response->assertSee('cancelled');
        $response->assertSee($open->displayNumber(), false);
        $response->assertSee($moved->displayNumber(), false);
        $response->assertSee($cancelled->displayNumber(), false);
        $response->assertSee($customer->name);
        $response->assertSee($user->name);
        $response->assertSee(route('packing-slips.edit', $open), false);
    }
}
