<?php

namespace Tests\Feature;

use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierInvoiceIndexUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tree_view_shows_odoo_columns_without_status_legend(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('supplier-invoices.index'));
        $response->assertOk();
        $response->assertSee('Supplier Invoices');
        $response->assertDontSee('Color &amp; Status Reference', false);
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
        $response->assertSee('si-window-views', false);
        $response->assertSee('Unpaid Bills');
        $response->assertSee('Paid Bills');
        $response->assertSee('Cancelled Bills');
    }

    public function test_window_views_filter_paid_unpaid_and_cancelled_bills(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'SI Window Supplier '.uniqid(),
        ]);

        $unpaid = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_number' => 'UNPAID-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 100,
            'balance' => 100,
            'subtotal' => 100,
        ]);
        $paid = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_number' => 'PAID-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'state' => 'paid',
            'total' => 200,
            'balance' => 0,
            'subtotal' => 200,
        ]);
        $cancelled = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_number' => 'CANCEL-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'state' => 'cancelled',
            'total' => 50,
            'balance' => 0,
            'subtotal' => 50,
        ]);

        $unpaidView = $this->get(route('supplier-invoices.index', ['view' => 'unpaid']));
        $unpaidView->assertOk();
        $unpaidView->assertSee('Unpaid Bills');
        $unpaidView->assertSee($unpaid->invoice_number);
        $unpaidView->assertDontSee($paid->invoice_number);
        $unpaidView->assertDontSee($cancelled->invoice_number);

        $paidView = $this->get(route('supplier-invoices.index', ['view' => 'paid']));
        $paidView->assertOk();
        $paidView->assertSee('Paid Bills');
        $paidView->assertSee($paid->invoice_number);
        $paidView->assertDontSee($unpaid->invoice_number);
        $paidView->assertDontSee($cancelled->invoice_number);

        $cancelledView = $this->get(route('supplier-invoices.index', ['view' => 'cancelled']));
        $cancelledView->assertOk();
        $cancelledView->assertSee('Cancelled Bills');
        $cancelledView->assertSee($cancelled->invoice_number);
        $cancelledView->assertDontSee($unpaid->invoice_number);
        $cancelledView->assertDontSee($paid->invoice_number);
    }

    public function test_supplier_invoice_nav_lists_window_view_links(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee(route('supplier-invoices.index', ['view' => 'unpaid']), false);
        $home->assertSee(route('supplier-invoices.index', ['view' => 'paid']), false);
        $home->assertSee(route('supplier-invoices.index', ['view' => 'cancelled']), false);
    }
}
