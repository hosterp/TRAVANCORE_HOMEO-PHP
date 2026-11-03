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
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class GstTaxReportPageTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array{
     *     medicine: PharmacyMedicine,
     *     potency: PharmacyPotency,
     *     company: PharmacyCompany,
     *     packing: PharmacyPacking,
     *     group: PharmacyGroup
     * }
     */
    private function makeSellableProduct(string $namePrefix): array
    {
        $group = PharmacyGroup::query()->create([
            'name' => $namePrefix.' Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => $namePrefix.' Potency '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => $namePrefix.' Co '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => $namePrefix.' Pack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => $namePrefix.' '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);

        return compact('medicine', 'potency', 'company', 'packing', 'group');
    }

    /**
     * @param  array{
     *     medicine: PharmacyMedicine,
     *     potency: PharmacyPotency,
     *     company: PharmacyCompany,
     *     packing: PharmacyPacking,
     *     group: PharmacyGroup
     * }  $product
     * @param  array<string, mixed>  $attrs
     */
    private function createFullInvoiceLine(CustomerInvoice $invoice, array $product, array $attrs): CustomerInvoiceLine
    {
        return CustomerInvoiceLine::query()->create(array_merge([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $product['medicine']->id,
            'potency_id' => $product['potency']->id,
            'company_id' => $product['company']->id,
            'packing_id' => $product['packing']->id,
            'group_id' => $product['group']->id,
            'mrp' => 100,
            'qty' => 1,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'tax_amt' => 5,
            'total' => 105,
            'hsn' => '3004',
        ], $attrs));
    }

    public function test_gst_tax_report_page_matches_odoo_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('reports.tax'));
        $response->assertOk();
        $response->assertSee('Sales Tax Report');
        $response->assertSee('From date');
        $response->assertSee('To date');
        $response->assertSee('Report');
        $response->assertSee('Type');
        $response->assertSee('B2C');
        $response->assertSee('B2B');
        $response->assertSee('B2B HSN BY BILL');
        $response->assertSee('B2C BY HSN CODE');
        $response->assertSee('B2B BY HSN CODE');
        $response->assertSee('Print PDF');
        $response->assertSee('Print Excel Report');
        $response->assertSee('Cancel');
        $response->assertSee('gst-tax-dialog', false);
        $response->assertSee(route('reports.tax.pdf'), false);
        $response->assertSee(route('reports.tax.excel'), false);
    }

    public function test_excel_with_nothing_selected_exports_combined_workbook(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $excel = $this->get(route('reports.tax.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => '',
        ]));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'gst_all_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $workbook = $zip->getFromName('xl/workbook.xml');
        $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($workbook);
        $this->assertIsString($sheet1);
        $this->assertStringContainsString('BTOC BILL BY DATE WISE', $workbook);
        $this->assertStringContainsString('BTOC TAX BY BILL', $workbook);
        $this->assertStringContainsString('BTOB TAX BY BILL', $workbook);
        $this->assertStringContainsString('HSN (B2B AND B2C)', $workbook);
        $this->assertStringContainsString('B2B HSN', $workbook);
        $this->assertStringContainsString('BTOC HSN', $workbook);
        $this->assertStringContainsString('PURCHASE (Supplier)', $workbook);
        $this->assertStringContainsString('CREDIT NOTE REFUND', $workbook);
        $this->assertStringContainsString('DEBIT NOTE', $workbook);
        $this->assertStringContainsString('ATHURASRAMAM BTOC TAX REPORT', $sheet1);
    }

    public function test_purchase_tax_report_defaults_to_purchase_and_excel_exports(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $page = $this->get(route('reports.purchase-tax'));
        $page->assertOk();
        $page->assertSee('Purchase Tax Report');
        $page->assertSee('value="purchase"', false);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'GST Customer '.uniqid(),
            'is_b2b' => false,
            'gst_no' => null,
        ]);
        $product = $this->makeSellableProduct('GST Med');
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'total' => 100,
            'tax_total' => 5,
            'is_b2b_invoice' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->createFullInvoiceLine($invoice, $product, []);

        $excel = $this->get(route('reports.tax.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2c',
        ]));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );
        $this->assertStringContainsString(
            'Tax_Report_'.now()->toDateString().'_to_'.now()->toDateString().'.xlsx',
            (string) $excel->headers->get('content-disposition')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'btoc_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertIsString($workbook);
        $this->assertStringContainsString('ATHURASRAMAM BTOC TAX REPORT', $sheet);
        $this->assertStringContainsString('Sales5%', $sheet);
        $this->assertStringContainsString('CGST', $sheet);
        $this->assertStringContainsString('SGST', $sheet);
        $this->assertStringContainsString('BILL AMOUNT', $sheet);
        $this->assertStringContainsString('BILL No', $sheet);
        $this->assertStringContainsString('mergeCell ref="A2:M2"', $sheet);
        $this->assertStringContainsString('mergeCell ref="C3:E3"', $sheet);
        $this->assertStringContainsString('mergeCell ref="A3:A4"', $sheet);
        $this->assertStringContainsString('Total', $sheet);
        $this->assertStringContainsString($invoice->displayNumber(), $sheet);
        $this->assertStringContainsString('BTOC BILL BY DATE WISE', $workbook);

        $pdf = $this->get(route('reports.tax.pdf', [
            'html' => 1,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'section' => 'b2c',
        ]));
        $pdf->assertOk();
        $pdf->assertSee('ATHURASRAMAM BTOC TAX REPORT');
        $pdf->assertSee('Sales 5%');
        $pdf->assertSee('Sales 12%');
        $pdf->assertSee('Sales 18%');
        $pdf->assertSee('CGST');
        $pdf->assertSee('SGST');
        $pdf->assertSee('BILL AMOUNT');
        $pdf->assertSee('BILL NO');
        $pdf->assertSee('BILL DATE');
        $pdf->assertSee('SI NO');
        $pdf->assertSee('gst_table', false);
        $pdf->assertSee('<table', false);
        $pdf->assertSee('colspan="3"', false);
        $pdf->assertSee('Total');
        $pdf->assertSee($invoice->displayNumber());
        $pdf->assertSee('To');
    }

    public function test_b2b_pdf_matches_athurasramam_by_bill_format(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'B2B Customer '.uniqid(),
            'is_b2b' => true,
            'gst_no' => '32AAAAA0000A1Z5',
        ]);
        $product = $this->makeSellableProduct('B2B Med');
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 105,
            'tax_total' => 5,
            'is_b2b_invoice' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->createFullInvoiceLine($invoice, $product, []);

        $excel = $this->get(route('reports.tax.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2b',
        ]));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );
        $this->assertStringContainsString(
            'Tax_Report_'.now()->toDateString().'_to_'.now()->toDateString().'.xlsx',
            (string) $excel->headers->get('content-disposition')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'btob_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertIsString($workbook);
        $this->assertStringContainsString('ATHURASRAMAM BTOB TAX REPORT BY BILL', $sheet);
        $this->assertStringContainsString('Sl No', $sheet);
        $this->assertStringContainsString('Bill Date', $sheet);
        $this->assertStringContainsString('Bill No', $sheet);
        $this->assertStringContainsString('Customer', $sheet);
        $this->assertStringContainsString('GST NO', $sheet);
        $this->assertStringContainsString('Sales5%', $sheet);
        $this->assertStringContainsString('Sales12%', $sheet);
        $this->assertStringContainsString('Sales18%', $sheet);
        $this->assertStringContainsString('BILL AMOUNT', $sheet);
        $this->assertStringContainsString('mergeCell ref="A1:O1"', $sheet);
        $this->assertStringContainsString('mergeCell ref="F2:H2"', $sheet);
        $this->assertStringContainsString('Total', $sheet);
        $this->assertStringContainsString($customer->name, $sheet);
        $this->assertStringContainsString($customer->gst_no, $sheet);
        $this->assertStringContainsString($invoice->displayNumber(), $sheet);
        $this->assertStringContainsString('BTOB TAX BY BILL', $workbook);

        $pdf = $this->get(route('reports.tax.pdf', [
            'html' => 1,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'section' => 'b2b',
        ]));
        $pdf->assertOk();
        $pdf->assertSee('ATHURASRAMAM BTOB TAX REPORT BY BILL');
        $pdf->assertSee('Sl No');
        $pdf->assertSee('Bill Date');
        $pdf->assertSee('Bill No');
        $pdf->assertSee('Customer');
        $pdf->assertSee('GST NO');
        $pdf->assertSee('Sales5%');
        $pdf->assertSee('Sales12%');
        $pdf->assertSee('Sales18%');
        $pdf->assertSee('CGST');
        $pdf->assertSee('SGST');
        $pdf->assertSee('BILL AMOUNT');
        $pdf->assertSee('gst_table', false);
        $pdf->assertSee('colspan="3"', false);
        $pdf->assertSee('Total');
        $pdf->assertSee($customer->name);
        $pdf->assertSee($customer->gst_no);
        $pdf->assertSee($invoice->displayNumber());
        $pdf->assertSee('To');
    }

    public function test_b2b_hsn_by_bill_pdf_matches_athurasramam_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'HSN Bill Customer '.uniqid(),
            'is_b2b' => true,
            'gst_no' => '32BBBBB0000B1Z5',
        ]);
        $product = $this->makeSellableProduct('HSN Bill Med');
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 105,
            'tax_total' => 5,
            'is_b2b_invoice' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->createFullInvoiceLine($invoice, $product, [
            'qty' => 2,
            'hsn' => '3005',
        ]);

        $pdf = $this->get(route('reports.tax.pdf', [
            'html' => 1,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2b_hsn_bill',
        ]));
        $pdf->assertOk();
        $pdf->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $pdf->assertSee('GSTIN:32AGKPJ1493Q1ZX');
        $pdf->assertSee('Sales BtoB HSN Report by Bill (All)');
        $pdf->assertSee('Customer Name');
        $pdf->assertSee('Bill NO');
        $pdf->assertSee('Bill Date');
        $pdf->assertSee('HSN');
        $pdf->assertSee('QTY');
        $pdf->assertSee('TAX AMT');
        $pdf->assertSee('TOTAL');
        $pdf->assertSee('gst_table', false);
        $pdf->assertSee('<table', false);
        $pdf->assertSee('Total');
        $pdf->assertSee($customer->name);
        $pdf->assertSee($customer->gst_no);
        $pdf->assertSee($invoice->displayNumber());
        $pdf->assertSee('3005');
        $pdf->assertSee('to');
    }

    public function test_b2c_hsn_code_pdf_matches_odoo_format(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'B2C HSN Customer '.uniqid(),
            'is_b2b' => false,
            'gst_no' => null,
        ]);
        $product = $this->makeSellableProduct('B2C HSN Med');
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'total' => 105,
            'tax_total' => 5,
            'is_b2b_invoice' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->createFullInvoiceLine($invoice, $product, [
            'qty' => 2,
            'hsn' => '30049014',
        ]);

        $excel = $this->get(route('reports.tax.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2c_hsn_code',
        ]));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );
        $this->assertStringContainsString(
            'Tax_Report_'.now()->toDateString().'_to_'.now()->toDateString().'.xlsx',
            (string) $excel->headers->get('content-disposition')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'b2c_hsn_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertIsString($workbook);
        $this->assertStringContainsString('ATHURASRAMAM HOMOEO-GST TAX REPORT', $sheet);
        $this->assertStringContainsString('B2C TAX REPORT BY HSN WISE', $sheet);
        $this->assertStringContainsString('Item Description', $sheet);
        $this->assertStringContainsString('Count Of Qty', $sheet);
        $this->assertStringContainsString('Tax Percent', $sheet);
        $this->assertStringContainsString('Total Tax', $sheet);
        $this->assertStringContainsString('Total Amount', $sheet);
        $this->assertStringContainsString('mergeCell ref="A1:E1"', $sheet);
        $this->assertStringContainsString('Total', $sheet);
        $this->assertStringContainsString('30049014', $sheet);
        $this->assertStringContainsString('B2C HSN', $workbook);

        $pdf = $this->get(route('reports.tax.pdf', [
            'html' => 1,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2c_hsn_code',
        ]));
        $pdf->assertOk();
        $pdf->assertSee('SALES REPORT BY B2C HSN BILL (ALL)');
        $pdf->assertSee('Item Description');
        $pdf->assertSee('Count Of Qty');
        $pdf->assertSee('Tax Percent');
        $pdf->assertSee('Total Tax');
        $pdf->assertSee('Total Amount');
        $pdf->assertSee('30049014');
        $pdf->assertSee('gst_table', false);
    }

    public function test_b2b_hsn_code_pdf_matches_athurasramam_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'B2B HSN Code Customer '.uniqid(),
            'is_b2b' => true,
            'gst_no' => '32CCCCC0000C1Z5',
        ]);
        $product = $this->makeSellableProduct('B2B HSN Code Med');
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 105,
            'tax_total' => 5,
            'is_b2b_invoice' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->createFullInvoiceLine($invoice, $product, [
            'hsn' => '3005',
        ]);

        $excel = $this->get(route('reports.tax.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2b_hsn_code',
        ]));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );
        $this->assertStringContainsString(
            'Tax_Report_'.now()->toDateString().'_to_'.now()->toDateString().'.xlsx',
            (string) $excel->headers->get('content-disposition')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'btob_hsn_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertIsString($workbook);
        $this->assertStringContainsString('ALL HSN SUMMARY', $sheet);
        $this->assertStringContainsString('HSN', $sheet);
        $this->assertStringContainsString('Qty', $sheet);
        $this->assertStringContainsString('Tax %', $sheet);
        $this->assertStringContainsString('Tax Amt', $sheet);
        $this->assertStringContainsString('Total Amt', $sheet);
        $this->assertStringContainsString('mergeCell ref="A2:E2"', $sheet);
        $this->assertStringContainsString('Total', $sheet);
        $this->assertStringContainsString('3005', $sheet);
        $this->assertStringContainsString('B2B HSN', $workbook);

        $pdf = $this->get(route('reports.tax.pdf', [
            'html' => 1,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2b_hsn_code',
        ]));
        $pdf->assertOk();
        $pdf->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $pdf->assertSee('GSTIN :32AGKPJ1493Q1ZX');
        $pdf->assertSee('Sales BtoB HSN Report (All)');
        $pdf->assertSee('SL No');
        $pdf->assertSee('Item Description');
        $pdf->assertSee('Count Of Qty');
        $pdf->assertSee('Tax Percent');
        $pdf->assertSee('Total Tax');
        $pdf->assertSee('TOTAL');
        $pdf->assertSee('3005');
        $pdf->assertSee('gst_table', false);
        $pdf->assertSee('to');
    }

    public function test_purchase_b2c_pdf_matches_athurasramam_date_wise_format(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'BTOC Purchase Supplier '.uniqid(),
            'gst_no' => '32CCCCC0000C1Z5',
        ]);
        $billDate = now()->subDays(40)->toDateString();
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => '0055/2026-27',
            'invoice_date' => $billDate,
            'delivery_date' => $billDate,
            'state' => 'posted',
            'tax' => 250,
            'total' => 5250,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 1,
            'qty' => 1,
            'mrp' => 5000,
            'u_price' => 5000,
            'tax_percent' => 5,
            'tax_amt' => 250,
            'grand_total' => 5250,
            'hsn' => '3004',
        ]);

        $pdf = $this->get(route('reports.tax.pdf', [
            'html' => 1,
            'date_from' => $billDate,
            'date_to' => $billDate,
            'report_type' => 'purchase',
            'type' => 'all',
            'section' => 'b2c',
        ]));
        $pdf->assertOk();
        $pdf->assertSee('ATHURASRAMAM BTOC PURCHASE TAX REPORT');
        $pdf->assertDontSee('BY BILL');
        $pdf->assertSee('Sl No');
        $pdf->assertSee('Bill Date');
        $pdf->assertSee('Purchase 5%');
        $pdf->assertSee('Purchase 12%');
        $pdf->assertSee('Purchase 18%');
        $pdf->assertSee('CGST');
        $pdf->assertSee('SGST');
        $pdf->assertSee('BILL AMOUNT');
        $pdf->assertSee('BILL No');
        $pdf->assertDontSee('Supplier');
        $pdf->assertSee('landscape', false);
        $pdf->assertSee('gst_table', false);
        $pdf->assertSee('Total');
        $pdf->assertSee('0055/2026-27');
        $pdf->assertSee('To');

        $excel = $this->get(route('reports.tax.excel', [
            'date_from' => $billDate,
            'date_to' => $billDate,
            'report_type' => 'purchase',
            'type' => 'all',
            'section' => 'b2c',
        ]));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'purchase_btoc_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertIsString($workbook);
        $this->assertStringContainsString('ATHURASRAMAM BTOC PURCHASE TAX REPORT', $sheet);
        $this->assertStringContainsString('Purchase5%', $sheet);
        $this->assertStringContainsString('Purchase12%', $sheet);
        $this->assertStringContainsString('Purchase18%', $sheet);
        $this->assertStringContainsString('BILL AMOUNT', $sheet);
        $this->assertStringContainsString('BILL No', $sheet);
        $this->assertStringContainsString('0055/2026-27', $sheet);
        $this->assertStringContainsString('BTOC PURCHASE BY DATE', $workbook);
    }

    public function test_purchase_b2b_pdf_matches_athurasramam_by_bill_format(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'Purchase Supplier '.uniqid(),
            'gst_no' => '32BBBBB0000B1Z5',
        ]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => '0021/2026-27',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'posted',
            'tax' => 5,
            'total' => 105,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 1,
            'qty' => 1,
            'mrp' => 100,
            'u_price' => 100,
            'tax_percent' => 5,
            'tax_amt' => 5,
            'grand_total' => 105,
            'hsn' => '3004',
        ]);

        $pdf = $this->get(route('reports.tax.pdf', [
            'html' => 1,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'purchase',
            'type' => 'all',
            'section' => 'b2b',
        ]));
        $pdf->assertOk();
        $pdf->assertSee('ATHURASRAMAM BTOB PURCHASE TAX REPORT BY BILL');
        $pdf->assertSee('Sl No');
        $pdf->assertSee('Bill Date');
        $pdf->assertSee('Bill No');
        $pdf->assertSee('Supplier');
        $pdf->assertSee('GST NO');
        $pdf->assertSee('Purchase5%');
        $pdf->assertSee('Purchase12%');
        $pdf->assertSee('Purchase18%');
        $pdf->assertSee('CGST');
        $pdf->assertSee('SGST');
        $pdf->assertSee('BILL AMOUNT');
        $pdf->assertSee('landscape', false);
        $pdf->assertSee('gst_table', false);
        $pdf->assertSee('colspan="3"', false);
        $pdf->assertSee('Total');
        $pdf->assertSee($supplier->name);
        $pdf->assertSee($supplier->gst_no);
        $pdf->assertSee('0021/2026-27');
        $pdf->assertSee('To');

        $excel = $this->get(route('reports.tax.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'purchase',
            'type' => 'all',
            'section' => 'b2b',
        ]));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'purchase_btob_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertIsString($workbook);
        $this->assertStringContainsString('ATHURASRAMAM BTOB PURCHASE TAX REPORT BY BILL', $sheet);
        $this->assertStringContainsString('Sl No', $sheet);
        $this->assertStringContainsString('Supplier', $sheet);
        $this->assertStringContainsString('Purchase5%', $sheet);
        $this->assertStringContainsString('Purchase12%', $sheet);
        $this->assertStringContainsString('Purchase18%', $sheet);
        $this->assertStringContainsString('BILL AMOUNT', $sheet);
        $this->assertStringContainsString($supplier->name, $sheet);
        $this->assertStringContainsString($supplier->gst_no, $sheet);
        $this->assertStringContainsString('0021/2026-27', $sheet);
        $this->assertStringContainsString('PURCHASE (Supplier)', $workbook);

        // Nothing selected must still export Athurasramam XLSX (not TRAVANCORE CSV).
        $excelEmpty = $this->get(route('reports.tax.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'purchase',
            'type' => 'all',
            'section' => '',
        ]));
        $excelEmpty->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelEmpty->headers->get('content-type')
        );
        $this->assertStringContainsString(
            'Tax_Report_'.now()->toDateString().'_to_'.now()->toDateString().'.xlsx',
            (string) $excelEmpty->headers->get('content-disposition')
        );
        $this->assertStringNotContainsString(
            'text/csv',
            (string) $excelEmpty->headers->get('content-type')
        );

        $tmpEmpty = tempnam(sys_get_temp_dir(), 'purchase_empty_test_');
        $this->assertNotFalse($tmpEmpty);
        file_put_contents($tmpEmpty, $excelEmpty->getContent());
        $zipEmpty = new \ZipArchive;
        $this->assertTrue($zipEmpty->open($tmpEmpty) === true);
        $sheetEmpty = $zipEmpty->getFromName('xl/worksheets/sheet1.xml');
        $zipEmpty->close();
        @unlink($tmpEmpty);

        $this->assertIsString($sheetEmpty);
        $this->assertStringContainsString('ATHURASRAMAM BTOB PURCHASE TAX REPORT BY BILL', $sheetEmpty);
        $this->assertStringContainsString('Purchase5%', $sheetEmpty);
        $this->assertStringContainsString('Supplier', $sheetEmpty);
        $this->assertStringNotContainsString('TRAVANCORE HOMEO MEDICALS', $sheetEmpty);
        $this->assertStringNotContainsString('GST TAX REPORT', $sheetEmpty);
        $this->assertStringContainsString($supplier->name, $sheetEmpty);
    }

    public function test_purchase_b2b_hsn_code_pdf_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'Purchase HSN Supplier '.uniqid(),
            'gst_no' => '32DDDDD0000D1Z5',
        ]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'HSN-100/2026-27',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'posted',
            'tax' => 5,
            'total' => 105,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 2,
            'qty' => 2,
            'mrp' => 100,
            'u_price' => 100,
            'tax_percent' => 5,
            'tax_amt' => 10,
            'grand_total' => 210,
            'hsn' => '30049011',
        ]);

        $pdf = $this->get(route('reports.tax.pdf', [
            'html' => 1,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'purchase',
            'type' => 'all',
            'section' => 'b2b_hsn_code',
        ]));
        $pdf->assertOk();
        $pdf->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $pdf->assertSee('GSTIN :32AGKPJ1493Q1ZX');
        $pdf->assertSee('Purchase BtoB HSN Report (All)');
        $pdf->assertSee('SL No');
        $pdf->assertSee('ItemDescri');
        $pdf->assertSee('CountOfQty');
        $pdf->assertSee('TaxPer');
        $pdf->assertSee('TotalTaxAmt');
        $pdf->assertSee('TOTAL');
        $pdf->assertSee('30049011');
        $pdf->assertSee('Total');
        $pdf->assertSee('to');

        $excel = $this->get(route('reports.tax.excel', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'purchase',
            'type' => 'all',
            'section' => 'b2b_hsn_code',
        ]));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'purchase_btob_hsn_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertIsString($workbook);
        $this->assertStringContainsString('Purchase BtoB HSN Report (All)', $sheet);
        $this->assertStringContainsString('ItemDescri', $sheet);
        $this->assertStringContainsString('CountOfQty', $sheet);
        $this->assertStringContainsString('TaxPer', $sheet);
        $this->assertStringContainsString('TotalTaxAmt', $sheet);
        $this->assertStringContainsString('30049011', $sheet);
        $this->assertStringContainsString('PURCHASE BTOB HSN', $workbook);
    }

    public function test_tax_pdf_route_returns_real_pdf_and_html_preview_has_no_print_script(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $query = [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2c',
        ];

        $pdf = $this->get(route('reports.tax.pdf', $query));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $html = $this->get(route('reports.tax.pdf', ['html' => 1, ...$query]));
        $html->assertOk();
        $html->assertDontSee('window.print', false);
        $html->assertDontSee('<script', false);
        $html->assertDontSee('onclick', false);
        $html->assertSee('Print');
        $html->assertSee(e(route('reports.tax.pdf', $query)), false);
    }

    public function test_tax_pdf_falls_back_to_html_when_wkhtmltopdf_fails(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);
        Process::fake(['*' => Process::result(errorOutput: 'boom', exitCode: 1)]);

        $response = $this->get(route('reports.tax.pdf', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'report_type' => 'sales',
            'type' => 'all',
            'section' => 'b2c',
        ]));

        $response->assertOk();
        $response->assertSee('ATHURASRAMAM BTOC TAX REPORT');
        $response->assertDontSee('window.print', false);
    }
}
