<?php

namespace Tests\Feature;

use App\Models\SupplierInvoice;
use App\Models\User;
use Tests\TestCase;

class SupplierInvoiceShowEditButtonTest extends TestCase
{
    public function test_show_page_has_edit_button_for_paid_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'paid',
            'total' => 0,
            'balance' => 0,
        ]);

        $response = $this->get(route('supplier-invoices.show', $invoice));
        $response->assertOk();
        $response->assertSee('Edit');
        $response->assertSee(route('supplier-invoices.edit', $invoice), false);
    }

    public function test_edit_reopens_paid_invoice_as_draft(): void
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
        $this->assertSame('draft', $invoice->fresh()->state);
    }
}
