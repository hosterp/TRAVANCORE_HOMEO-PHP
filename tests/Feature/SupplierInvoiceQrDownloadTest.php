<?php

namespace Tests\Feature;

use App\Models\PharmacyMedicine;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierInvoiceQrDownloadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_download_qr_generates_uid_when_missing(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'QR Download Supplier '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'QR Product '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);
        $line = SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'batch' => 'QR-EMPTY',
            'qty' => 1,
            'received_qty' => 1,
            'mrp' => 10,
            'u_price' => 10,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'line_uid' => null,
            'qr_payload' => null,
        ]);

        $response = $this->get(route('supplier-invoices.qr', [$invoice, $line->id]));

        $response->assertOk();
        $response->assertSee('Product QR', false);
        $response->assertSee('Print QR', false);
        $response->assertSee($medicine->name, false);
        $response->assertSee('qrcode.min.js', false);
        $response->assertSee('id="qr-code"', false);
        $response->assertSee('SUPPLIER:', false);

        $line->refresh();
        $this->assertNotEmpty($line->line_uid);
        $this->assertSame('SUPPLIER:'.$line->line_uid, $line->qr_payload);
        $response->assertSee($line->qr_payload, false);
    }

    public function test_edit_form_shows_qr_link_for_saved_line(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'QR Form Supplier '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'QR Form Product '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);
        $line = SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'qty' => 1,
            'received_qty' => 1,
            'mrp' => 10,
            'u_price' => 10,
            'line_uid' => (string) str()->uuid(),
            'qr_payload' => null,
        ]);
        $line->qr_payload = 'SUPPLIER:'.$line->line_uid;
        $line->save();

        $response = $this->get(route('supplier-invoices.edit', $invoice));

        $response->assertOk();
        $response->assertSee(route('supplier-invoices.qr', [$invoice, $line->id]), false);
        $response->assertSee('Generate QR for this product', false);
        $response->assertSee('si-qr-link', false);
        $response->assertSee('>QR</a>', false);
    }
}
