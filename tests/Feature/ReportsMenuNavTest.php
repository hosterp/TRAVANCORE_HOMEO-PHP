<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ReportsMenuNavTest extends TestCase
{
    public function test_reports_menu_lists_odoo_section_shortcuts(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Reports ▾', false);
        $home->assertSee('reports-menu', false);
        $home->assertSee('Sales Report');
        $home->assertSee('Employee Performance');
        $home->assertSee('Tax report');
        $home->assertSee('GST TAX report (Sales)');
        $home->assertSee('Purchase Tax Report');
        $home->assertSee('Expense Book');
        $home->assertSee('Expense Types');
        $home->assertSee('Invoice Report');
        $home->assertSee('Customer Invoice Report');
        $home->assertSee('Supplier Invoice Report');
        $home->assertSee('Customer Pending Invoice Report');
        $home->assertSee('Purchase Report');
        $home->assertSee(route('reports.sales'), false);
        $home->assertSee(route('employee-performance.index'), false);
        $home->assertSee(route('reports.tax'), false);
        $home->assertSee(route('reports.purchase-tax'), false);
        $home->assertSee(route('expense-books.index'), false);
        $home->assertSee(route('masters.expense-types.index'), false);
        $home->assertSee(route('reports.customer-invoices'), false);
        $home->assertSee(route('reports.supplier-invoices'), false);
        $home->assertSee(route('reports.customer-pending-invoices'), false);
        $home->assertSee(route('reports.purchase'), false);
    }

    public function test_report_menu_pages_load(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('Sales Report')
            ->assertSee('Get Sales');

        $this->get(route('reports.purchase-tax'))
            ->assertOk()
            ->assertSee('Purchase Tax Report')
            ->assertSee('Print PDF');

        $this->get(route('reports.tax'))
            ->assertOk()
            ->assertSee('Sales Tax Report')
            ->assertSee('B2B HSN BY BILL');

        $this->get(route('reports.expense-book'))
            ->assertRedirect(route('expense-books.index'));

        $this->get(route('expense-books.index'))
            ->assertOk()
            ->assertSee('Expense Book');

        $this->get(route('reports.customer-pending-invoices'))
            ->assertOk()
            ->assertSee('Customer Pending Invoice Report')
            ->assertSee('Customer')
            ->assertSee('Responsible Person')
            ->assertSee('Date From')
            ->assertSee('Date To')
            ->assertSee('View')
            ->assertSee('Print PDF')
            ->assertSee('Cancel');

        $this->get(route('reports.customer-pending-invoices.view'))
            ->assertOk()
            ->assertSee('Customer Pending Payment Report')
            ->assertSee('Bill Amount')
            ->assertSee('Paid Amount')
            ->assertSee('Balance')
            ->assertSee('Total Amount');

        $pendingHtml = $this->get(route('reports.customer-pending-invoices.print', ['html' => 1]));
        $pendingHtml->assertOk();
        $pendingHtml->assertSee('Customer Pending Payment Report');
        $pendingHtml->assertSee('Responsible Person');
        $pendingHtml->assertSee('Total Amount');

        $pendingPdf = $this->get(route('reports.customer-pending-invoices.print'));
        $pendingPdf->assertOk();
        $pendingPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pendingPdf->getContent());

        $this->get(route('reports.customer-invoices'))
            ->assertOk()
            ->assertSee('Customer Invoice Report')
            ->assertSee('Date From')
            ->assertSee('Date To')
            ->assertSee('Customer')
            ->assertSee('Product')
            ->assertSee('Potency')
            ->assertSee('Group')
            ->assertSee('Company')
            ->assertSee('Packing')
            ->assertSee('Print')
            ->assertSee('Cancel');

        $html = $this->get(route('reports.customer-invoices.print', ['html' => 1]));
        $html->assertOk();
        $html->assertSee('Customer Invoice Report');
        $html->assertSee('Sl# No');
        $html->assertSee('Medicine');
        $html->assertSee('Manf:Date');
        $html->assertSee('Expiry:Date');
        $html->assertSee('Amount');

        $pdf = $this->get(route('reports.customer-invoices.print'));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->get(route('reports.supplier-invoices'))
            ->assertOk()
            ->assertSee('Supplier Invoice Report')
            ->assertSee('Supplier Name')
            ->assertSee('Date From')
            ->assertSee('Date To')
            ->assertSee('Print')
            ->assertSee('Cancel');

        $supplierHtml = $this->get(route('reports.supplier-invoices.print', ['html' => 1]));
        $supplierHtml->assertOk();
        $supplierHtml->assertSee('Supplier Invoice Report');
        $supplierHtml->assertSee('S# No');
        $supplierHtml->assertSee('Medicine');
        $supplierHtml->assertSee('Manf:Date');
        $supplierHtml->assertSee('Expiry Date');
        $supplierHtml->assertSee('Amount');
        $supplierHtml->assertSee('Grand Total');

        $supplierPdf = $this->get(route('reports.supplier-invoices.print'));
        $supplierPdf->assertOk();
        $supplierPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $supplierPdf->getContent());
    }
}
