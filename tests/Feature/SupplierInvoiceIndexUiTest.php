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
        $response->assertDontSee('Invoice Paid?');
        $response->assertDontSee('si-paid-col', false);
        $response->assertDontSee('si-col-filters', false);
        $response->assertDontSee('si-th-filter', false);
        $response->assertDontSee('Clear column filters');
        $response->assertSee('Invoice Date');
        $response->assertSee('>Number</th>', false);
        $response->assertSee('>Balance</th>', false);
        $response->assertSee('>Subtotal</th>', false);
        $response->assertSee('>Total</th>', false);
        $response->assertSee('>Status</th>', false);
        $response->assertSee('si-search-toolbar', false);
        $response->assertSee('name="q"', false);
        $response->assertSee('name="date_from"', false);
        $response->assertSee('name="date_to"', false);
        $response->assertSee('type="date"', false);
        $response->assertSee('Date From');
        $response->assertSee('Date To');
        $response->assertSee('Search supplier or invoice number', false);
        $response->assertSee('si-tree-page', false);
        $response->assertSee('list-page invoice-page si-tree-page', false);
        $response->assertSee('#1a8a34', false);
        $response->assertSee('#e8f5e9', false);
        $response->assertSee('si-toolbar-card', false);
        $response->assertSee('si-clickable-row', false);
        $response->assertSee('data-href', false);
        $response->assertSee('si-window-views', false);
        $response->assertSee('Unpaid Bills');
        $response->assertSee('Paid Bills');
        $response->assertSee('Cancelled Bills');
    }

    public function test_search_and_date_range_narrow_supplier_invoices(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $alpha = PharmacySupplier::query()->create(['name' => 'Alpha ColFilter '.uniqid()]);
        $beta = PharmacySupplier::query()->create(['name' => 'Beta ColFilter '.uniqid()]);

        $alphaInv = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $alpha->id,
            'supplier_invoice_no' => 'ALPHA-NO-'.uniqid(),
            'invoice_date' => '2026-01-10',
            'state' => 'paid',
            'total' => 111,
            'balance' => 0,
            'subtotal' => 100,
        ]);
        $betaInv = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $beta->id,
            'supplier_invoice_no' => 'BETA-NO-'.uniqid(),
            'invoice_date' => '2026-03-20',
            'state' => 'draft',
            'total' => 222,
            'balance' => 222,
            'subtotal' => 200,
        ]);

        $alphaNo = $alphaInv->fresh()->displayNumber();
        $betaNo = $betaInv->fresh()->displayNumber();

        $bySupplier = $this->get(route('supplier-invoices.index', [
            'q' => 'Alpha ColFilter',
        ]));
        $bySupplier->assertOk();
        $bySupplier->assertSee($alphaNo);
        $bySupplier->assertDontSee($betaNo);
        $bySupplier->assertSee('>Clear</a>', false);

        $byNumber = $this->get(route('supplier-invoices.index', [
            'q' => $betaInv->supplier_invoice_no,
        ]));
        $byNumber->assertOk();
        $byNumber->assertSee($betaNo);
        $byNumber->assertDontSee($alphaNo);

        $byDateRange = $this->get(route('supplier-invoices.index', [
            'date_from' => '2026-01-01',
            'date_to' => '2026-01-31',
            'q' => 'ColFilter',
        ]));
        $byDateRange->assertOk();
        $byDateRange->assertSee($alphaNo);
        $byDateRange->assertDontSee($betaNo);
        $byDateRange->assertSee('value="2026-01-01"', false);
        $byDateRange->assertSee('value="2026-01-31"', false);
        $byDateRange->assertSee('>Clear</a>', false);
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
}
