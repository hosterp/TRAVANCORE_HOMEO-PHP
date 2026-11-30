<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class HomeMenuNavTest extends TestCase
{
    public function test_top_nav_lists_odoo_main_menus(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('pharmacy-topnav', false);
        $home->assertDontSee('id="pharmacy-sidebar"', false);
        $home->assertDontSee('class="pharmacy-sidebar"', false);

        $home->assertSee('</i> Home', false);
        $home->assertSee('Supplier Invoices ▾', false);
        $home->assertSee('Invoices ▾', false);
        $home->assertSee('Stock Entry ▾', false);
        $home->assertSee('Payments ▾', false);
        $home->assertSee('Master ▾', false);
        $home->assertSee('</i> Enquiry', false);
        $home->assertSee('Reports ▾', false);
        $home->assertSee('</i> Invoice History', false);
        $home->assertSee('Employee Attendance ▾', false);

        $html = $home->getContent();
        $homePos = strpos($html, '</i> Home');
        $supplierPos = strpos($html, 'Supplier Invoices ▾');
        $invoicesPos = strpos($html, 'Invoices ▾');
        $stockPos = strpos($html, 'Stock Entry ▾');
        $paymentsPos = strpos($html, 'Payments ▾');
        $masterPos = strpos($html, 'Master ▾');
        $enquiryPos = strpos($html, '</i> Enquiry');
        $reportsPos = strpos($html, 'Reports ▾');
        $historyPos = strpos($html, '</i> Invoice History');
        $attendancePos = strpos($html, 'Employee Attendance ▾');

        $this->assertNotFalse($homePos);
        $this->assertNotFalse($supplierPos);
        $this->assertNotFalse($invoicesPos);
        $this->assertNotFalse($stockPos);
        $this->assertNotFalse($paymentsPos);
        $this->assertNotFalse($masterPos);
        $this->assertNotFalse($enquiryPos);
        $this->assertNotFalse($reportsPos);
        $this->assertNotFalse($historyPos);
        $this->assertNotFalse($attendancePos);

        $this->assertTrue($homePos < $supplierPos);
        $this->assertTrue($supplierPos < $invoicesPos);
        $this->assertTrue($invoicesPos < $stockPos);
        $this->assertTrue($stockPos < $paymentsPos);
        $this->assertTrue($paymentsPos < $masterPos);
        $this->assertTrue($masterPos < $enquiryPos);
        $this->assertTrue($enquiryPos < $reportsPos);
        $this->assertTrue($reportsPos < $historyPos);
        $this->assertTrue($historyPos < $attendancePos);

        $home->assertSee(route('supplier-invoices.index'), false);
        $home->assertSee(route('purchase-orders.index'), false);
        $home->assertSee(route('customer-invoices.index'), false);
        $home->assertSee(route('holding-invoices.index'), false);
        $home->assertSee(route('packing-slips.index'), false);
        $home->assertSee(route('stock.entries.index'), false);
        $home->assertSee(route('partner-payments.index'), false);
        $home->assertSee(route('cheque-entries.index'), false);
        $home->assertSee(route('enquiries.index'), false);
        $home->assertSee(route('invoice-history.index'), false);
        $home->assertSee(route('attendance-marking.index'), false);
        $home->assertSee(route('stock.transfers.create', ['mode' => 'full']), false);
        $home->assertSee(route('stock.transfers.create', ['mode' => 'partial']), false);
        $home->assertSee("e.key === 'F2'", false);
        $home->assertSee(route('customer-invoices.create'), false);
        $home->assertSee("e.key === 'F5'", false);
        $home->assertSee(route('packing-slips.create'), false);
        $home->assertSee("e.key === 'F6'", false);
        $home->assertSee(route('holding-invoices.create'), false);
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
        $home->assertSee('if (allowUnload || !formIsDirty) {', false);
        $home->assertSee('odoo-clickable-row[data-href]', false);
        $home->assertSee('js/pharmacy/force-uppercase.js', false);
        $home->assertSee('js/pharmacy/searchable-select.js', false);
    }
}
