<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Tests\TestCase;

class GstTaxReportPageTest extends TestCase
{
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
        $medicine = PharmacyMedicine::query()->create(['name' => 'GST Med '.uniqid()]);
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
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'qty' => 1,
            'tax_percent' => 5,
            'tax_amt' => 5,
            'total' => 105,
            'hsn' => '3004',
        ]);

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
        $this->assertStringContainsString('mergeCell ref="A1:M1"', $sheet);
        $this->assertStringContainsString('mergeCell ref="C2:E2"', $sheet);
        $this->assertStringContainsString('Total', $sheet);
        $this->assertStringContainsString($invoice->displayNumber(), $sheet);
        $this->assertStringContainsString('BTOC BILL BY DATE WISE', $workbook);

        $pdf = $this->get(route('reports.tax.pdf', [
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
}
