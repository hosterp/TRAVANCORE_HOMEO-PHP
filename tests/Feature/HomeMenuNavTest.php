<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class HomeMenuNavTest extends TestCase
{
    public function test_home_menu_lists_odoo_section_shortcuts(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Dashboard');
        $home->assertSee('Home ▾', false);
        $home->assertSee('home-menu', false);
        $home->assertSee('pharmacy-sidebar', false);
        $home->assertSee('Supplier and Invoice');
        $home->assertSee('Supplier Invoices');
        $home->assertSee('Purchase Order');
        $home->assertSee('Customer and Invoices');
        $home->assertSee('Customer Invoice');
        $home->assertSee('Holding Invoice');
        $home->assertSee('Packing Invoice');
        $home->assertSee('Medicine Transfered');
        $home->assertSee('Customer Payment');
        $home->assertSee('Medicine Details');
        $home->assertSee('Product Stock Entry');
        $home->assertSee('Full Stock Transfer');
        $home->assertSee('Partial Stock Transfer');
        $home->assertSee('Transactions');
        $home->assertSee('Cheque Details');
        $home->assertSee('>Search</a>', false);
        $home->assertSee(route('supplier-invoices.index'), false);
        $home->assertSee(route('purchase-orders.index'), false);
        $home->assertSee(route('customer-invoices.index'), false);
        $home->assertSee(route('holding-invoices.index'), false);
        $home->assertSee(route('packing-slips.index'), false);
        $home->assertSee(route('stock.transfers.index'), false);
        $home->assertSee(route('partner-payments.index'), false);
        $home->assertSee(route('stock.entries.index'), false);
        $home->assertSee(route('stock.transfers.create', ['mode' => 'full']), false);
        $home->assertSee(route('stock.transfers.create', ['mode' => 'partial']), false);
        $home->assertSee(route('cheque-entries.index'), false);
        $home->assertSee(route('stock.search'), false);
        $home->assertSee("e.key === 'F2'", false);
        $home->assertSee(route('customer-invoices.create'), false);
        $home->assertSee("e.key === 'F5'", false);
        $home->assertSee(route('packing-slips.create'), false);
        $home->assertSee("e.key === 'F6'", false);
        $home->assertSee(route('holding-invoices.create'), false);
        // Menu clicks open in a new tab; closing the tab shows a leave warning.
        $home->assertSee("querySelectorAll('.pharmacy-nav a[href]')", false);
        $home->assertSee("setAttribute('target', '_blank')", false);
        $home->assertSee("setAttribute('rel', 'noopener noreferrer')", false);
        $home->assertSee('window.location.assign(customerInvoiceCreateUrl)', false);
        $home->assertSee('window.location.assign(packingSlipCreateUrl)', false);
        $home->assertSee('window.location.assign(holdingInvoiceCreateUrl)', false);
        $home->assertSee('beforeunload', false);
        $home->assertSee('formIsDirty', false);
        $home->assertSee('pharmacyMarkFormDirty', false);
        $home->assertSee('pharmacyAllowUnload', false);
        $home->assertSee('pharmacyRevokeUnload', false);
        $home->assertSee('js-cci-nav-link', false);
        $home->assertSee('allowUnload = true', false);
        $home->assertSee('if (allowUnload) {', false);
        $home->assertSee('odoo-clickable-row[data-href]', false);
        $home->assertSee('js/pharmacy/force-uppercase.js', false);
        $home->assertSee('js/pharmacy/searchable-select.js', false);
    }
}
