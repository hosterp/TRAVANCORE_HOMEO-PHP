<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PartnerPaymentLine;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyResponsible;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerPaymentPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_payment_show_page_matches_layout_markers(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Kayadu Lohar',
            'place' => 'Thelanga',
            'is_credit_customer' => true,
            'old_balance' => 25000,
            'credit_limit' => 50000,
            'credit_limit_amount' => 50000,
            'credit_remaining_amount' => 25000,
            'mobile' => '9876543210',
        ]);

        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Jimshit '.uniqid(),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => 'A050',
            'invoice_date' => '2026-09-09',
            'total' => 541,
            'balance' => 41,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'partially_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/0360',
            'date' => '2026-09-09',
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'cash',
            'received_amount' => 500,
            'state' => 'confirmed',
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'customer_invoice_id' => $invoice->id,
            'invoice_number' => 'A050',
            'total' => 541,
            'balance_due' => 541,
            'amount_to_pay' => 500,
            'balance_after' => 41,
            'selected' => true,
        ]);

        $response = $this->get(route('partner-payments.show', $payment));

        $response->assertOk();
        $response->assertSee('customer-payment-page', false);
        $response->assertSee('Customer Payment');
        $response->assertSee('PAY/0360');
        $response->assertSee('Outstanding Balance');
        $response->assertSee('Customer &amp; Payment Info', false);
        $response->assertSee('Financial Details');
        $response->assertSee('Kayadu Lohar, Thelanga');
        $response->assertSee('A050');
        $response->assertSee('Share bill on WhatsApp', false);
        $response->assertSee('Payment History');
        $response->assertSee('cpay-pipeline', false);
    }

    public function test_customer_payment_create_page_matches_layout_markers(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('partner-payments.create'));

        $response->assertOk();
        $response->assertSee('customer-payment-page', false);
        $response->assertSee('cpay-form-page', false);
        $response->assertSee('Customer Payment');
        $response->assertSee('Customer &amp; Payment Info', false);
        $response->assertSee('Financial Details');
        $response->assertSee('Create &amp; Allocate (FIFO)', false);
        $response->assertSee('cpay-pipeline', false);
        $response->assertSee('New Receipt');
    }

    public function test_customer_dropdown_lists_only_customers_with_outstanding_credit_bills(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $creditCustomer = PharmacyCustomer::query()->create([
            'name' => 'Credit Bill Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 10000,
            'credit_limit_amount' => 10000,
            'credit_remaining_amount' => 5000,
        ]);

        $cashOnlyCustomer = PharmacyCustomer::query()->create([
            'name' => 'Cash Only Customer '.uniqid(),
            'is_credit_customer' => false,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $creditCustomer->id,
            'invoice_number' => 'CR-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 1000,
            'balance' => 1000,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $cashOnlyCustomer->id,
            'invoice_number' => 'CA-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 500,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'payment_state' => 'paid',
            'status' => 'posted',
            'is_credit_customer' => false,
        ]);

        $response = $this->get(route('partner-payments.create'));

        $response->assertOk();
        $response->assertSee($creditCustomer->name);
        $response->assertDontSee($cashOnlyCustomer->name);
        $response->assertSee('Select credit bill customer');
    }
}
