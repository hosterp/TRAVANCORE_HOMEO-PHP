<?php

namespace Tests\Feature\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use App\Services\Pharmacy\CustomerInvoiceService;
use App\Services\Pharmacy\GstCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GstAndCreditTest extends TestCase
{
    use RefreshDatabase;

    public function test_gst_minus_inclusive_calculation(): void
    {
        $calc = (new GstCalculator)->lineTotals(100, 1, 0, 5, 'minus');
        $this->assertEquals(100.0, $calc['total']);
        $this->assertEquals(95.24, $calc['base']);
        $this->assertEquals(4.76, $calc['tax']);
    }

    public function test_gst_plus_exclusive_calculation(): void
    {
        $calc = (new GstCalculator)->lineTotals(100, 1, 0, 5, 'plus');
        $this->assertEquals(100.0, $calc['base']);
        $this->assertEquals(5.0, $calc['tax']);
        $this->assertEquals(105.0, $calc['total']);
    }

    public function test_credit_limit_blocks_over_limit_sale(): void
    {
        $customer = PharmacyCustomer::create([
            'name' => 'Credit User',
            'credit_limit_amount' => 500,
            'credit_remaining_amount' => 500,
            'credit_limit_days' => 30,
        ]);
        $invoice = CustomerInvoice::create([
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'credit',
            'gst_type' => 'plus',
            'state' => 'draft',
            'total' => 1200,
        ]);

        $this->expectException(ValidationException::class);
        app(CustomerInvoiceService::class)->assertCreditLimit($invoice);
    }
}
