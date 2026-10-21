<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HoldingInvoiceNumberTest extends TestCase
{
    use DatabaseTransactions;

    public function test_holding_invoice_gets_fy_series_number_like_odoo(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Holding Number Customer '.uniqid(),
        ]);

        $fy = CustomerInvoice::financialYearLabel(now()->toDateString());
        $suffix = '/'.$fy;

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'invoice_number' => '0071'.$suffix,
            'sequence_name' => '0071'.$suffix,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $invoice->refresh();

        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', (string) $invoice->invoice_number);
        $this->assertSame('0072'.$suffix, $invoice->invoice_number);
        $this->assertSame($invoice->invoice_number, $invoice->sequence_name);
        $this->assertStringEndsWith($suffix, $invoice->invoice_number);
    }

    public function test_holding_series_is_independent_of_packing_slips(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Holding Pack Split '.uniqid(),
        ]);

        $fy = CustomerInvoice::financialYearLabel(now()->toDateString());
        $suffix = '/'.$fy;

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'is_packing_invoice' => true,
            'invoice_number' => '0500'.$suffix,
            'sequence_name' => '0500'.$suffix,
        ]);

        $holding = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $holding->refresh();

        $this->assertMatchesRegularExpression('/^\d{4}'.preg_quote($suffix, '/').'$/', (string) $holding->invoice_number);
        $this->assertNotSame('0501'.$suffix, $holding->invoice_number);
    }
}
