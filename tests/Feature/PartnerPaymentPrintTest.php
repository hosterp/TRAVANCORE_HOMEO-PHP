<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PartnerPaymentLine;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PartnerPaymentPrintTest extends TestCase
{
    use DatabaseTransactions;

    public function test_payment_receipt_print_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Kayadu Lohar',
            'place' => 'Thelangana',
            'is_credit_customer' => true,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'A050',
            'invoice_date' => '2026-09-09',
            'total' => 2118,
            'balance' => 1618,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'partially_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/0361',
            'date' => '2026-09-09',
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 500,
            'state' => 'confirmed',
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'customer_invoice_id' => $invoice->id,
            'invoice_number' => 'A050',
            'total' => 2118,
            'balance_due' => 2118,
            'amount_to_pay' => 500,
            'balance_after' => 1618,
            'selected' => true,
        ]);

        $invoiceTwo = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'A051',
            'invoice_date' => '2026-09-09',
            'total' => 330,
            'balance' => 330,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'customer_invoice_id' => $invoiceTwo->id,
            'invoice_number' => 'A051',
            'total' => 330,
            'balance_due' => 330,
            'amount_to_pay' => 0,
            'balance_after' => 330,
            'selected' => false,
        ]);

        $html = $this->get(route('partner-payments.print', ['partner_payment' => $payment, 'html' => 1]));
        $html->assertOk();
        $html->assertSee('PAYMENT RECEIPT', false);
        $html->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $html->assertSee('Goods and services tax invoice rule');
        $html->assertSee('Receipt No');
        $html->assertSee('PAY/0361');
        $html->assertSee('Received with thanks from');
        $html->assertSee('Kayadu Lohar, Thelangana');
        $html->assertSee('payment mode Cash');
        $html->assertSee('Narration');
        $html->assertSee('Bill Amount');
        $html->assertSee('Amount Paid');
        $html->assertSee('Balance');
        $html->assertSee('A050');
        $html->assertSee('A051');
        $html->assertSee('330.00');
        $html->assertSee('0.00');
        $html->assertSee('Grand Total');
        $html->assertSee('2,448.00');
        $html->assertSee('1,948.00');
        $html->assertSee('athurasramammedicals@gmail.com');
        $html->assertSee('GSTNO : 32AGKPJ1493Q1ZX , DLNO: 4-01/20 C/2007/ADC-SZ 4-02/20 D/2007/ADC-SZ');
        $html->assertDontSee('class="top-dl"', false);
        $html->assertDontSee('>DLNO:4-01/20 C/2007/ADC-SZ</div>', false);
        $html->assertSee(route('partner-payments.print', $payment), false);

        $show = $this->get(route('partner-payments.show', $payment));
        $show->assertOk();
        $show->assertSee('partner-payments/'.$payment->id.'/print', false);
    }
}
