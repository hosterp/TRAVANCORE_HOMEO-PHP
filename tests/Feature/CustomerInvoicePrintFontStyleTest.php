<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerInvoicePrintFontStyleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_credit_note_print_uses_odoo_like_sans_serif_font_style(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create(['name' => 'HAJIAR']);
        $suffix = uniqid();
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'ACID MUR ADEL',
            'can_be_sold' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => '1M '.$suffix]);
        $packing = PharmacyPacking::query()->create(['name' => '10ML '.$suffix]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR/43/2026-27',
            'invoice_date' => '2026-09-02',
            'total' => 350,
            'balance' => 0,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'is_credit_note' => true,
            'is_credit_customer' => true,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'qty' => 1,
            'mrp' => 350,
            'total' => 350,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'hsn' => '30049011',
            'batch' => 'BATCH1',
        ]);

        $response = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $invoice,
            'html' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('CREDIT NOTE', false);
        $response->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $response->assertSee('HAJIAR');
        $response->assertSee('ACID MUR ADEL');
        $response->assertSee(strtoupper('1M '.$suffix));
        $response->assertSee(strtoupper('10ML '.$suffix));
        $response->assertSee('pharmacy-print-odoo-font', false);
        $response->assertSee('font-family: Arial, "Liberation Sans"', false);
        $response->assertSee('font-weight: bold', false);
        $response->assertSee('font-weight: 400', false);
        $response->assertSee('text-transform: uppercase', false);
        $response->assertSee('.header h1', false);
        $response->assertSee('.header .line', false);
        $response->assertSee('.header .gst', false);
        $response->assertSee('SACHIVOTHAMAPURAM PO');
        $response->assertSee('font-size: 24px', false);
        $response->assertSee('table.items td.l', false);
        $response->assertSee('table.items td', false);
        $response->assertSee('font-size: 14px', false);
        $response->assertSee('table.party-meta td', false);
        $response->assertSee('.title span', false);
        $response->assertDontSee('text-decoration: underline', false);
        $response->assertSee('PRODUCT NAME');
        $response->assertSee('GROSS AMT');
    }
}
