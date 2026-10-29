<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SupplierInvoiceIndexUiTest extends TestCase
{
    public function test_tree_view_shows_odoo_columns_and_status_legend(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('supplier-invoices.index'));
        $response->assertOk();
        $response->assertSee('Supplier Invoices');
        $response->assertSee('Color &amp; Status Reference', false);
        $response->assertSee('Open');
        $response->assertSee('Paid');
        $response->assertSee('Draft');
        $response->assertSee('Cancelled');
        $response->assertSee('>Supplier</th>', false);
        $response->assertDontSee('Invoice Paid?');
        $response->assertDontSee('si-paid-col', false);
        $response->assertSee('Invoice Date');
        $response->assertSee('>Number</th>', false);
        $response->assertSee('>Balance</th>', false);
        $response->assertSee('>Subtotal</th>', false);
        $response->assertSee('>Total</th>', false);
        $response->assertSee('>Status</th>', false);
        $response->assertSee('si-tree-page', false);
        $response->assertSee('si-clickable-row', false);
        $response->assertSee('data-href', false);
    }
}
