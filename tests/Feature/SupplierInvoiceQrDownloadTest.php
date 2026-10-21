<?php

namespace Tests\Feature;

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
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);
        $line = SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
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
        $body = $response->getContent();
        $this->assertStringStartsWith('SUPPLIER:', $body);
        $this->assertStringNotContainsString('{}', $body);

        $line->refresh();
        $this->assertNotEmpty($line->line_uid);
        $this->assertSame('SUPPLIER:'.$line->line_uid, $line->qr_payload);
        $this->assertSame($body, $line->qr_payload);
    }
}
