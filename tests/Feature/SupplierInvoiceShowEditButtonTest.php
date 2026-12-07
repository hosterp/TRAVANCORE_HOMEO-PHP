<?php

namespace Tests\Feature;

use App\Models\SupplierInvoice;
use App\Models\User;
use Tests\TestCase;

class SupplierInvoiceShowEditButtonTest extends TestCase
{
    public function test_show_uses_form_layout_for_paid_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'paid',
            'total' => 100,
            'balance' => 0,
        ]);

        $response = $this->get(route('supplier-invoices.show', $invoice));
        $response->assertOk();
        $response->assertSee('Supplier Invoice');
        $response->assertSee('invoice-form', false);
        $response->assertSee('>Paid</span>', false);
        $response->assertDontSee('summary-card', false);
        $this->assertSame('paid', $invoice->fresh()->state);
    }

    public function test_edit_keeps_paid_invoice_on_form_without_changing_state(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'paid',
            'total' => 100,
            'balance' => 0,
        ]);

        $response = $this->get(route('supplier-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('Supplier Invoice');
        $response->assertSee('>Paid</span>', false);
        $this->assertSame('paid', $invoice->fresh()->state);
        $this->assertSame(0.0, (float) $invoice->fresh()->balance);
    }

    public function test_cancelled_invoice_still_uses_summary_show_page(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'cancelled',
            'total' => 50,
            'balance' => 0,
        ]);

        $response = $this->get(route('supplier-invoices.show', $invoice));
        $response->assertOk();
        $response->assertSee('badge-cancelled', false);
        $response->assertDontSee('id="invoice-form"', false);
        // A cancelled bill still offers a New button to start the next invoice.
        $response->assertSee('id="btn-new-invoice"', false);
        $response->assertSee(route('supplier-invoices.create'), false);
    }
}
