<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyResponsible;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SalesReportPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sales_report_page_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('reports.sales'));
        $response->assertOk();
        $response->assertSee('Sales Report');
        $response->assertSee('Excel');
        $response->assertSee('Print');
        $response->assertSee('Get Sales');
        $response->assertSee('Customer');
        $response->assertSee('Responsible Person');
        $response->assertSee('Product');
        $response->assertSee('Date From');
        $response->assertSee('Company');
        $response->assertSee('Payment Mode');
        $response->assertSee('Group');
        $response->assertSee('Date To');
        $response->assertSee('State');
        $response->assertSee('Potency');
        $response->assertSee('Packing');
        $response->assertSee('Doctor');
        $response->assertSee('Invoices');
        $response->assertSee('Partner');
        $response->assertSee('Invoice Date');
        $response->assertSee('Number');
        $response->assertSee('Qty');
        $response->assertSee('Balance');
        $response->assertSee('Total');
        $response->assertSee('Pay Mode');
        $response->assertSee('Due Days');
        $response->assertSee('sr-filters', false);
        $response->assertSee('Set filters and click Get Sales.');
    }

    public function test_get_sales_lists_matching_invoices_and_excel_exports(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Sales Report Customer '.uniqid(),
            'credit_limit_days' => 30,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Sales Report Responsible '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Sales Report Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Sales Report Potency '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Sales Report Co '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Sales Report Pack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Sales Report Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 250,
            'balance' => 250,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'qty' => 2,
            'mrp' => 125,
            'total' => 250,
        ]);

        $response = $this->get(route('reports.sales', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'get_sales' => 1,
        ]));

        $response->assertOk();
        $response->assertSee($customer->name);
        $response->assertSee($invoice->displayNumber());
        $response->assertSee('Open');
        $response->assertSee('30 Days');
        $response->assertSee('TOTAL');

        $excel = $this->get(route('reports.sales.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
        ]));
        $excel->assertOk();
        $this->assertStringContainsString('text/csv', (string) $excel->headers->get('content-type'));
        $csv = $excel->streamedContent();
        $this->assertStringContainsString('TRAVANCORE HOMEO MEDICALS', $csv);
        $this->assertStringContainsString($customer->name, $csv);
    }
}
