<?php

namespace Tests\Feature;

use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Services\Pharmacy\SupplierInvoiceService;
use Tests\TestCase;

class SupplierInvoiceCalcTest extends TestCase
{
    public function test_tax_added_on_top_of_qty_times_unit_price(): void
    {
        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'bill_discount' => 0,
            'invoice_amount' => 0,
            'subtotal' => 0,
            'tax' => 0,
            'discount_total' => 0,
            'total' => 0,
            'balance' => 0,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 10,
            'qty' => 10,
            'u_price' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'mrp' => 100,
            'ordered_qty' => 10,
            'free_qty' => 0,
        ]);

        app(SupplierInvoiceService::class)->recalculate($invoice->fresh('lines'));

        $invoice->refresh();
        $line = $invoice->lines->first();

        // 10 × 100 = 1000; tax 5% = 50; total = 1050
        $this->assertSame(100.0, (float) $line->u_price);
        $this->assertSame(50.0, (float) $line->tax_amt);
        $this->assertSame(1050.0, (float) $line->grand_total);
        $this->assertSame(1000.0, (float) $invoice->subtotal);
        $this->assertSame(0.0, (float) $invoice->discount_total);
        $this->assertSame(50.0, (float) $invoice->tax);
        $this->assertSame(1050.0, (float) $invoice->total);
        $this->assertSame(1050.0, (float) $invoice->balance);
        $this->assertSame(1050.0, (float) $invoice->invoice_amount);
    }

    public function test_discount_percent_updates_unit_price_and_total_from_mrp(): void
    {
        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'bill_discount' => 0,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'ordered_qty' => 10,
            'received_qty' => 0,
            'qty' => 0,
            'mrp' => 100,
            'u_price' => 1,
            'discount_percent' => 10,
            'tax_percent' => 5,
        ]);

        app(SupplierInvoiceService::class)->recalculate($invoice->fresh('lines'));

        $invoice->refresh();
        $line = $invoice->lines->first();

        // U Price = 90; Subtotal = 900; Tax = 45; Total = 945
        $this->assertSame(10.0, (float) $line->received_qty);
        $this->assertSame(90.0, (float) $line->u_price);
        $this->assertSame(45.0, (float) $line->tax_amt);
        $this->assertSame(945.0, (float) $line->grand_total);
        $this->assertSame(900.0, (float) $invoice->subtotal);
        $this->assertSame(100.0, (float) $invoice->discount_total);
        $this->assertSame(45.0, (float) $invoice->tax);
        $this->assertSame(945.0, (float) $invoice->total);
        $this->assertSame(945.0, (float) $invoice->invoice_amount);
    }

    public function test_bill_discount_reduces_total_and_invoice_amount(): void
    {
        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'bill_discount' => 50,
            'invoice_amount' => 0,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 10,
            'qty' => 10,
            'u_price' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'mrp' => 100,
        ]);

        app(SupplierInvoiceService::class)->recalculate($invoice->fresh('lines'));
        $invoice->refresh();

        $this->assertSame(1000.0, (float) $invoice->subtotal);
        $this->assertSame(50.0, (float) $invoice->tax);
        $this->assertSame(1000.0, (float) $invoice->total);
        $this->assertSame(1000.0, (float) $invoice->invoice_amount);
    }

    public function test_received_qty_that_already_includes_free_is_billed_as_received(): void
    {
        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'bill_discount' => 0,
        ]);

        // Form JS folds Free into Rec (e.g. Rec 10 + Free 1 → Rec 11) before save.
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 11,
            'free_qty' => 1,
            'qty' => 11,
            'mrp' => 10,
            'u_price' => 10,
            'discount_percent' => 0,
            'tax_percent' => 5,
        ]);

        app(SupplierInvoiceService::class)->recalculate($invoice->fresh('lines'));

        $invoice->refresh();
        $line = $invoice->lines->first();

        $this->assertSame(11.0, (float) $line->received_qty);
        $this->assertSame(11.0, (float) $line->qty);
        $this->assertSame(110.0, (float) $invoice->subtotal);
        $this->assertSame(5.5, (float) $invoice->tax);
        $this->assertSame(115.5, (float) $invoice->total);
    }
}
