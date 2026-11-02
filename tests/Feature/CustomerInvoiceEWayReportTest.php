<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerInvoiceEWayReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_invoice_form_links_open_search_instead_of_e_way_report(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->get(route('customer-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('Open Search', false)
            ->assertSee(route('customer-invoices.open-search', ['from' => $invoice->id]), false)
            ->assertDontSee('E WayReport', false);
    }

    public function test_e_way_report_html_matches_hsn_tax_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'EWay Customer '.uniqid(),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'address' => '12 Sample Street',
            'total' => 224,
            'tax_total' => 24,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'hsn' => '30049011',
            'qty' => 2,
            'tax_percent' => 12,
            'tax_amt' => 24,
            'total' => 224,
            'mrp' => 100,
            'unit_p' => 100,
        ]);

        $html = $this->get(route('customer-invoices.e-way-report', [
            'customer_invoice' => $invoice,
            'html' => 1,
        ]));

        $html->assertOk()
            ->assertSee('HSN TAX REPORT OF BILL '.$invoice->displayNumber(), false)
            ->assertSee('Customer Name:', false)
            ->assertSee($customer->name, false)
            ->assertSee('Delivery Address:', false)
            ->assertSee('12 Sample Street', false)
            ->assertSee('HSN', false)
            ->assertSee('Qty', false)
            ->assertSee('Tax', false)
            ->assertSee('TaxAmt', false)
            ->assertSee('Total', false)
            ->assertSee('30049011', false)
            ->assertSee('TOTAL BILL AMOUNT', false)
            ->assertSee('Open PDF', false)
            ->assertDontSee('No invoice lines found.', false);
    }

    public function test_e_way_report_empty_lines_shows_placeholder(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->get(route('customer-invoices.e-way-report', [
            'customer_invoice' => $invoice,
            'html' => 1,
        ]))
            ->assertOk()
            ->assertSee('No invoice lines found.', false)
            ->assertSee('TOTAL BILL AMOUNT', false)
            ->assertSee('>0.0<', false);
    }

    public function test_e_way_report_pdf_downloads(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $pdf = $this->get(route('customer-invoices.e-way-report', $invoice));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString(
            'E-Way Report - '.$invoice->displayNumber(),
            (string) $pdf->headers->get('content-disposition')
        );
    }

    public function test_quotation_form_hides_e_way_report(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_quotation_invoice' => true,
        ]);

        $this->get(route('quotations.edit', $invoice))
            ->assertOk()
            ->assertDontSee('E WayReport', false);
    }
}
