<?php

namespace Tests\Feature;

use App\Models\BankDetail;
use App\Models\ChequeEntry;
use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PartnerPaymentLine;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ChequeEntryShowPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cheque_details_page_matches_pdc_layout_markers(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'PDC Show Customer '.uniqid(),
            'place' => 'Kollam',
            'is_credit_customer' => true,
        ]);

        $bank = BankDetail::query()->create([
            'bank_name' => 'Federal Bank',
            'account_no' => '1234567890',
            'ifsc_no' => 'FDRL0001',
            'branch' => 'Town',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'R0057',
            'invoice_date' => '2026-08-21',
            'total' => 127,
            'balance' => 127,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/0315',
            'date' => '2026-08-21',
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cheque',
            'received_amount' => 2000,
            'state' => 'draft',
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'customer_invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'total' => 127,
            'balance_due' => 127,
            'amount_to_pay' => 127,
            'balance_after' => 0,
            'selected' => true,
        ]);

        $cheque = ChequeEntry::query()->create([
            'name' => 'CHQ/0044',
            'cheque_no' => 'EWREWREWR',
            'pharmacy_customer_id' => $customer->id,
            'partner_payment_id' => $payment->id,
            'cheque_amount' => 2000,
            'cheque_date' => '2026-08-21',
            'deposit_date' => '2026-08-21',
            'bank_detail_id' => $bank->id,
            'branch' => 'Main Branch',
            'ifsc' => 'EWREW',
            'state' => 'cancelled',
        ]);

        $response = $this->get(route('cheque-entries.show', $cheque));

        $response->assertOk();
        $response->assertSee('PDC Details');
        $response->assertSee('CHQ/0044');
        $response->assertSee('Cheque Details / PDC Entry');
        $response->assertSee('Cheque Information');
        $response->assertSee('Party Details');
        $response->assertSee('Bank Details');
        $response->assertSee('Linked Invoices');
        $response->assertSee('Select Invoices');
        $response->assertSee('EWREWREWR');
        $response->assertSee('PAY/0315');
        $response->assertSee($customer->name);
        $response->assertSee('Federal Bank');
        $response->assertSee('R0057');
        $response->assertSee('cpay-pipeline', false);
        $response->assertSee('pdc-detail-page', false);
        $response->assertSee('odoo-btn-new', false);
        $response->assertSee('Draft');
        $response->assertSee('Posted');
        $response->assertSee('Bounced');
        $response->assertSee('Paid');
        $response->assertSee('Cancelled');
    }

    public function test_payments_menu_includes_cheque_details_link(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('cheque-entries.index'));

        $response->assertOk();
        $response->assertSee('Payments');
        $response->assertSee('Cheque Details');
        $response->assertSee(route('cheque-entries.index'), false);
        $response->assertSee('PDC Details');
        $response->assertSee('Color &amp; Status Reference', false);
        $response->assertSee('Serial Number');
        $response->assertSee('Cheque Number');
        $response->assertSee('pdc-tree-page', false);
        $response->assertSee(route('cheque-entries.create'), false);
    }

    public function test_new_cheque_entry_page_matches_pdc_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('cheque-entries.create'));

        $response->assertOk();
        $response->assertSee('Cheque Details / PDC Entry');
        $response->assertSee('Cheque Information');
        $response->assertSee('Party Details');
        $response->assertSee('Bank Details');
        $response->assertSee('Linked Invoices');
        $response->assertSee('pdc-detail-page', false);
        $response->assertSee('cpay-pipeline', false);
        $response->assertSee('name="cheque_no"', false);
        $response->assertSee('name="pharmacy_customer_id"', false);
        $response->assertSee('Save Cheque');
        $response->assertDontSee('PDC capture for clearance workflow');
    }

    public function test_store_assigns_cheque_reference_name(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'PDC Create Customer '.uniqid(),
            'is_credit_customer' => true,
        ]);

        $response = $this->post(route('cheque-entries.store'), [
            'cheque_no' => 'CHK-9001',
            'pharmacy_customer_id' => $customer->id,
            'cheque_amount' => 500,
            'cheque_date' => now()->toDateString(),
            'deposit_date' => now()->toDateString(),
            'branch' => 'Town',
            'ifsc' => 'SBIN0001',
        ]);

        $cheque = ChequeEntry::query()->where('cheque_no', 'CHK-9001')->latest('id')->first();
        $this->assertNotNull($cheque);
        $response->assertRedirect(route('cheque-entries.show', $cheque));
        $this->assertNotEmpty($cheque->name);
        $this->assertStringStartsWith('CHQ/', $cheque->name);
    }
}
