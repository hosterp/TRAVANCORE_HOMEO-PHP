<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoiceExpensePrintTest extends TestCase
{
    use DatabaseTransactions;

    public function test_print_hides_expense_row_when_amount_and_note_are_empty(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'subtotal' => 285.71,
            'tax_total' => 14.29,
            'total' => 300,
            'expense' => 0,
            'expense_amt' => 0,
            'expense_note' => null,
        ]);

        $response = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $invoice,
            'html' => 1,
        ]));

        $response->assertOk();
        $response->assertDontSee('Expense (0)', false);
        $response->assertDontSee('>Expense', false);
    }

    public function test_print_shows_saved_expense_amount_and_note(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'subtotal' => 285.71,
            'tax_total' => 14.29,
            'expense' => 25,
            'expense_amt' => 25,
            'expense_note' => 'DELIVERY',
            'total' => 325,
        ]);

        $response = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $invoice,
            'html' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('Expense (DELIVERY) :', false);
        $response->assertSee('>25.00</td>', false);
        $response->assertSee('Invoice Amount');
        $response->assertSee('325.00');
    }

    public function test_update_with_open_print_persists_expense_and_flashes_print(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'expense' => 0,
            'expense_amt' => 0,
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'expense_note' => 'Packing',
            'expense_amt' => 15.5,
            'open_print' => '1',
            'lines' => [],
        ])
            ->assertRedirect(route('customer-invoices.edit', $invoice))
            ->assertSessionHas('open_print', true);

        $invoice->refresh();
        $this->assertSame('PACKING', $invoice->expense_note);
        $this->assertEqualsWithDelta(15.5, (float) $invoice->expense_amt, 0.001);
        $this->assertEqualsWithDelta(15.5, (float) $invoice->expense, 0.001);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('open_print', false);
        $edit->assertSee('openPharmacyPrintOverlay', false);
        $edit->assertSee('pharmacyPersistInvoiceFormForPrint', false);
        $edit->assertSee('appendLiveExpenseToPrintPath', false);
        $edit->assertSee('Expense Note');
        $edit->assertSee('Expense Amt');
    }

    public function test_print_accepts_live_expense_amt_query_from_f10(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'subtotal' => 285.71,
            'tax_total' => 14.29,
            'total' => 300,
            'expense' => 0,
            'expense_amt' => 0,
            'expense_note' => null,
        ]);

        $response = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $invoice,
            'html' => 1,
            'expense_amt' => 40,
            'expense_note' => 'PACKING',
        ]));

        $response->assertOk();
        $response->assertSee('Expense (PACKING) :', false);
        $response->assertSee('>40.00</td>', false);
        $response->assertSee('340.00');
    }

    public function test_numeric_expense_note_is_promoted_to_expense_amount_on_save(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'expense' => 0,
            'expense_amt' => 0,
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'expense_note' => '25.50',
            'expense_amt' => 0,
            'open_print' => '1',
            'lines' => [],
        ])
            ->assertRedirect(route('customer-invoices.edit', $invoice))
            ->assertSessionHas('open_print', true);

        $invoice->refresh();
        $this->assertNull($invoice->expense_note);
        $this->assertEqualsWithDelta(25.5, (float) $invoice->expense_amt, 0.001);

        $print = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $invoice,
            'html' => 1,
        ]));
        $print->assertOk();
        $print->assertSee('Expense :', false);
        $print->assertSee('>25.50</td>', false);
    }
}
