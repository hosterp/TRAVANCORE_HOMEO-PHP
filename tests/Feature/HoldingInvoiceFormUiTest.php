<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyMedicine;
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
        $response->assertSee('HOLDING INVOICE');
        $response->assertSee('cci-invoice-number-chip', false);
        $response->assertSee($invoice->displayNumber(), false);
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

    public function test_open_holding_keeps_expense_fields_editable_for_print(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Hold Expense Med '.uniqid(),
            'can_be_sold' => true,
        ]);

        $holding = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'subtotal' => 100,
            'tax_total' => 0,
            'total' => 100,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $holding->id,
            'medicine_id' => $medicine->id,
            'batch' => 'HE1',
            'qty' => 1,
            'mrp' => 100,
            'unit_p' => 100,
            'unit_tp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 100,
        ]);

        $form = $this->get(route('holding-invoices.edit', $holding));
        $form->assertOk();
        $form->assertSee('is-paid-readonly', false);
        // Green required-field / yellow focus pattern shared with supplier invoices.
        $form->assertSee('background-color: #dcfce7', false);
        $form->assertSee('td:has(input:focus)', false);
        $form->assertSee('id="invoice-expense-amt"', false);
        $form->assertSee('id="invoice-expense-note"', false);
        $form->assertSee('[data-is-holding="1"] #invoice-expense-amt', false);
        $form->assertSee('pharmacyPersistInvoiceFormForPrint', false);
        $form->assertSee("getAttribute('data-is-holding') === '1'", false);

        $this->put(route('holding-invoices.update', $holding), [
            'expense_amt' => 18.75,
            'expense_note' => 'Packing',
        ])->assertRedirect(route('holding-invoices.edit', $holding));

        $holding->refresh();
        $this->assertSame('holding', $holding->state);
        $this->assertEqualsWithDelta(18.75, (float) $holding->expense_amt, 0.001);
        $this->assertSame('PACKING', $holding->expense_note);
        $this->assertEqualsWithDelta(118.75, (float) $holding->total, 0.001);

        $print = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $holding,
            'html' => 1,
        ]));
        $print->assertOk();
        $print->assertSee('HOLDING INVOICE');
        $print->assertSee('Expense Note :', false);
        $print->assertSee('PACKING');
        $print->assertSee('Expense Amt :', false);
        $print->assertSee('>18.75</td>', false);
        $print->assertSee('118.75');
        $print->assertDontSee('Expense (PACKING) :', false);
    }

    public function test_draft_holding_expense_note_and_amt_appear_on_print(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $holding = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'expense' => 12.5,
            'expense_amt' => 12.5,
            'expense_note' => 'FREIGHT',
            'subtotal' => 200,
            'tax_total' => 0,
            'total' => 212.5,
        ]);

        $print = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $holding,
            'html' => 1,
        ]));
        $print->assertOk();
        $print->assertSee('HOLDING INVOICE');
        $print->assertSee('Expense Note :', false);
        $print->assertSee('FREIGHT');
        $print->assertSee('Expense Amt :', false);
        $print->assertSee('>12.50</td>', false);
        $print->assertSee('212.50');
    }
}
