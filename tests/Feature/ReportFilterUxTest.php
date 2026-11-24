<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ReportFilterUxTest extends TestCase
{
    public function test_sales_report_uses_datalist_master_filters_and_text_dates(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('reports.sales'));
        $response->assertOk();
        $response->assertSee('DD/MM/YYYY', false);
        $response->assertSee('rpt-date-input', false);
        $response->assertSee('report-date-picker.js', false);
        $response->assertSee('data-rpt-master="sr-customer-id"', false);
        $response->assertDontSee('<select id="sr-customer"', false);
        $response->assertDontSee('<select id="sr-product"', false);
        $response->assertSee('<select id="sr-payment-mode"', false);
    }

    public function test_customer_invoice_wizard_uses_datalist_and_text_dates(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('reports.customer-invoices'));
        $response->assertOk();
        $response->assertSee('DD/MM/YYYY', false);
        $response->assertSee('report-date-picker.js', false);
        $response->assertSee('data-rpt-master="cir-customer-id"', false);
        $response->assertDontSee('<select id="cir-customer"', false);
        $response->assertDontSee('<select id="cir-product"', false);
    }

    public function test_supplier_invoice_wizard_uses_datalist_and_text_dates(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('reports.supplier-invoices'));
        $response->assertOk();
        $response->assertSee('DD/MM/YYYY', false);
        $response->assertSee('report-date-picker.js', false);
        $response->assertDontSee('<select id="sir-supplier"', false);
        $response->assertSee('data-rpt-master="sir-supplier-id"', false);
    }

    public function test_customer_pending_invoice_wizard_uses_datalist_and_text_dates(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('reports.customer-pending-invoices'));
        $response->assertOk();
        $response->assertSee('DD/MM/YYYY', false);
        $response->assertSee('report-date-picker.js', false);
        $response->assertDontSee('<select id="cpir-customer"', false);
        $response->assertDontSee('<select id="cpir-responsible"', false);
    }

    public function test_purchase_report_wizards_use_datalist_and_text_dates(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $wizard = $this->get(route('reports.purchase'));
        $wizard->assertOk();
        $wizard->assertSee('DD/MM/YYYY', false);
        $wizard->assertSee('id="pr-date-from"', false);
        $wizard->assertSee('id="pr-date-to"', false);
        $wizard->assertSee('class="rpt-date-input"', false);
        $wizard->assertSee('report-date-picker.js', false);
        $wizard->assertDontSee('<select id="pr-product"', false);

        $view = $this->get(route('reports.purchase.view'));
        $view->assertOk();
        $view->assertSee('DD/MM/YYYY', false);
        $view->assertSee('report-date-picker.js', false);
        $view->assertDontSee('<select id="pr-product"', false);
    }

    public function test_customer_payment_report_uses_datalist_and_text_dates(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('reports.customer-payments'));
        $response->assertOk();
        $response->assertSee('DD/MM/YYYY', false);
        $response->assertSee('report-date-picker.js', false);
        $response->assertDontSee('<select id="cpr_customer"', false);
        $response->assertDontSee('<select id="cpr_user"', false);
        $response->assertSee('data-rpt-master="cpr-customer-id"', false);
    }

    public function test_purchase_report_accepts_dd_mm_yyyy_date_filters(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('reports.purchase.view', [
            'date_from' => '01/11/2026',
            'date_to' => '13/11/2026',
        ]));
        $response->assertOk();
        $response->assertSee('value="01/11/2026"', false);
        $response->assertSee('value="13/11/2026"', false);
    }
}
