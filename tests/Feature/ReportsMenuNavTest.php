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
        $home->assertSee(route('reports.expense-book'), false);
        $home->assertSee(route('reports.expense-types'), false);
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
            ->assertOk()
            ->assertSee('Expense Book');

        $this->get(route('reports.customer-pending-invoices'))
            ->assertRedirect(route('unpaid-dues.index'));
    }
}
