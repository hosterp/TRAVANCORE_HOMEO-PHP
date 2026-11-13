<?php

namespace Tests\Feature;

use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Tests\TestCase;

class SupplierInvoicePrintTest extends TestCase
{
    public function test_print_page_shows_gst_invoice_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'subtotal' => 1000,
            'tax' => 50,
            'total' => 1050,
            'discount_total' => 0,
            'bill_discount' => 0,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 10,
            'qty' => 10,
            'mrp' => 100,
            'u_price' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'batch' => 'B1',
            'hsn' => '3003',
        ]);

        $html = $this->get(route('supplier-invoices.print', ['supplier_invoice' => $invoice, 'html' => 1]));
        $html->assertOk();
        $html->assertSee('SUPPLIER INVOICE', false);
        $html->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $html->assertSee('Party');
        $html->assertSee('party-meta', false);
        $html->assertSee('PRODUCT NAME');
        $html->assertSee('EXPIRY');
        $html->assertSee('GROSS AMT');
        $html->assertSee('DISC%');
        $html->assertSee('GST%');
        $html->assertSee('border: 1px solid #000', false);
        $html->assertSee('font-family: Arial, "Liberation Sans"', false);
        $html->assertSee('pharmacy-print-odoo-font', false);
        $html->assertSee('font-weight: bold', false);
        $html->assertSee('BANK DETAILS');
        $html->assertSee('Federal Bank 19520200000244');
        $html->assertSee('Tax Details');
        $html->assertSee('GST 5');
        $html->assertSee('CGST');
        $html->assertSee('SGST');
        $html->assertSee('Invoice Amount');
        $html->assertSee('Authorised Signatory');
        $html->assertSee('Computer Generated Invoice');
        $html->assertSee('athurasramammedicals@gmail.com');
        $html->assertSee('3003');
        $html->assertSee('B1');

        $pdf = $this->get(route('supplier-invoices.print', $invoice));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }
}
