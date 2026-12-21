<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AppTimezoneTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_invoice_at_00_15_ist_on_1_april_uses_1_april_and_new_fy(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-01 00:15:00', 'Asia/Kolkata'));

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
        ]);

        $this->assertSame('2026-04-01', $invoice->fresh()->invoice_date->toDateString());
        $this->assertSame('2026-27', CustomerInvoice::financialYearLabel($invoice->fresh()->invoice_date->toDateString()));
    }

    public function test_invoice_at_23_45_ist_on_31_march_uses_31_march_and_previous_fy(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-31 23:45:00', 'Asia/Kolkata'));

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
        ]);

        $this->assertSame('2026-03-31', $invoice->fresh()->invoice_date->toDateString());
        $this->assertSame('2025-26', CustomerInvoice::financialYearLabel($invoice->fresh()->invoice_date->toDateString()));
    }
}
