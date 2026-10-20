<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\User;
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerInvoiceCalcTest extends TestCase
{
    use DatabaseTransactions;

    public function test_qty_and_mrp_auto_calculate_unit_tp_tax_and_total_for_gst_minus(): void
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'expense' => 0,
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
            'balance' => 0,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 10,
            'mrp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'unit_p' => 0,
            'unit_tp' => 0,
            'tax_amt' => 0,
            'total' => 0,
        ]);

        $recalculated = app(CustomerInvoiceService::class)->recalculate($invoice->fresh('lines'));
        $line = $recalculated->lines->first();

        $this->assertSame(100.0, (float) $line->unit_p);
        $this->assertSame(95.24, (float) $line->unit_tp);
        $this->assertSame(47.62, (float) $line->tax_amt);
        $this->assertSame(1000.0, (float) $line->total);
        $this->assertSame(952.38, (float) $recalculated->subtotal);
        $this->assertSame(47.62, (float) $recalculated->tax_total);
        $this->assertSame(1000.0, (float) $recalculated->total);
        $this->assertSame(1000.0, (float) $recalculated->balance);
    }

    public function test_paid_invoice_recalculate_keeps_zero_balance(): void
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'expense' => 0,
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
            'balance' => 0,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 1,
            'mrp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'unit_p' => 0,
            'unit_tp' => 0,
            'tax_amt' => 0,
            'total' => 0,
        ]);

        $recalculated = app(CustomerInvoiceService::class)->recalculate($invoice->fresh('lines'));

        $this->assertSame(100.0, (float) $recalculated->total);
        $this->assertSame(0.0, (float) $recalculated->balance);
        $this->assertSame('paid', $recalculated->payment_state);
    }

    public function test_customer_invoice_index_shows_outstanding_balance_for_unpaid_bill(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'expense' => 0,
            'subtotal' => 100,
            'tax_total' => 0,
            'total' => 100,
            'balance' => 0,
            'is_b2b_invoice' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 1,
            'mrp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'unit_p' => 100,
            'unit_tp' => 100,
            'tax_amt' => 0,
            'total' => 100,
        ]);

        $recalculated = app(CustomerInvoiceService::class)->recalculate($invoice->fresh('lines'));

        $this->assertSame(100.0, (float) $recalculated->balance);

        $this->get(route('customer-invoices.index'))
            ->assertOk()
            ->assertSee($recalculated->displayNumber(), false)
            ->assertSee('₹ 100.00', false);
    }
}
