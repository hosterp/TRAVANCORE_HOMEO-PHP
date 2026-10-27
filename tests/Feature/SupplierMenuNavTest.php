<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SupplierMenuNavTest extends TestCase
{
    public function test_supplier_invoices_menu_lists_odoo_submenu_items(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Supplier Invoices ▾', false);
        $home->assertSee('Supplier Bill Details');
        $home->assertSee('Purchase Order');
        $home->assertSee('supplier-invoices/bill-details', false);
        $home->assertSee('purchase-orders', false);

        $html = $home->getContent();
        $supplierPos = strpos($html, 'Supplier Invoices ▾');
        $invoicesPos = strpos($html, 'Invoices ▾');
        $this->assertNotFalse($supplierPos);
        $this->assertNotFalse($invoicesPos);
        $this->assertLessThan($invoicesPos, $supplierPos, 'Supplier Invoices menu should appear before Invoices.');
    }

    public function test_supplier_bill_details_page_loads(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('supplier-invoices.bill-details'))
            ->assertOk()
            ->assertSee('Supplier Bill Details')
            ->assertSee('Color &amp; Status Reference', false)
            ->assertSee('Walk-In / Cash')
            ->assertSee('Credit unpaid')
            ->assertSee('Credit paid')
            ->assertSee('Draft')
            ->assertSee('Invoice Date')
            ->assertSee('Invoice No')
            ->assertSee('Supplier')
            ->assertSee('Company')
            ->assertSee('SEARCH...', false)
            ->assertSee('name="q"', false);
    }

    public function test_purchase_order_page_loads(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('purchase-orders.index'))
            ->assertOk()
            ->assertSee('Purchase Order')
            ->assertSee('Color &amp; Status Reference', false)
            ->assertSee('Reference')
            ->assertSee('Supplier')
            ->assertSee('Company')
            ->assertSee('Date From')
            ->assertSee('Date To')
            ->assertSee('Status')
            ->assertSee(route('purchase-orders.create'), false);

        $this->get(route('purchase-orders.create'))
            ->assertOk()
            ->assertSee('Purchase Order / /')
            ->assertSee('Stock Load')
            ->assertSee('Create Order')
            ->assertSee('Previous Purchase History')
            ->assertSee('id="po-history-open"', false)
            ->assertSee('id="po-history-modal"', false)
            ->assertSee('Draft')
            ->assertSee('Order')
            ->assertSee('Purchased')
            ->assertSee('Medicine')
            ->assertSee('Packing')
            ->assertSee('Potency')
            ->assertSee('Group')
            ->assertSee('>Stock</button>', false)
            ->assertSee('>Orders</button>', false)
            ->assertSee('>In Stock</th>', false)
            ->assertSee('>Sale Qty</th>', false)
            ->assertSee('>New Order</th>', false)
            ->assertSee('Add a line')
            ->assertSee('Set filters and click Stock Load.');
    }
}
