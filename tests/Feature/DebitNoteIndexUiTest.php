<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacySupplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DebitNoteIndexUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_debit_note_tree_shows_status_columns_colors_and_no_open_button(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'name' => 'Debit Tree Biller '.uniqid(),
            ]);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'Debit Tree Supplier '.uniqid(),
        ]);

        $open = CustomerInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => '2026-11-02',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'invoice_number' => 'DR/'.uniqid(),
            'billed_by' => $user->id,
            'total' => 250,
            'balance' => 250,
        ]);

        $paid = CustomerInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => '2026-11-01',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'is_debit_note' => true,
            'invoice_number' => 'DR/P'.uniqid(),
            'billed_by' => $user->id,
            'total' => 180,
            'balance' => 0,
        ]);

        $cancelled = CustomerInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => '2026-10-30',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'cancelled',
            'status' => 'cancelled',
            'payment_state' => 'cancelled',
            'is_debit_note' => true,
            'invoice_number' => 'DR/C'.uniqid(),
            'billed_by' => $user->id,
            'total' => 100,
            'balance' => 0,
        ]);

        $response = $this->get(route('debit-notes.index'));
        $response->assertOk();
        $response->assertSee('>Invoice Number</th>', false);
        $response->assertSee('>Supplier Name</th>', false);
        $response->assertDontSee('>Customer Name</th>', false);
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
        $response->assertSee('ci-row-paid', false);
        $response->assertSee('ci-row-cancelled', false);
        $response->assertSee('>Open</span>', false);
        $response->assertSee('>paid</span>', false);
        $response->assertSee('>cancelled</span>', false);
        $response->assertSee($open->displayNumber(), false);
        $response->assertSee($paid->displayNumber(), false);
        $response->assertSee($cancelled->displayNumber(), false);
        $response->assertSee($supplier->name);
        $response->assertSee($user->name);
        $response->assertSee(route('debit-notes.edit', $open), false);
        $response->assertSee(route('debit-notes.show', $cancelled), false);
    }
}
