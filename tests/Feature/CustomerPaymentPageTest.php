<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PartnerPaymentLine;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyResponsible;
use App\Models\User;
use App\Services\Pharmacy\PaymentAllocationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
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
        $response->assertSee('>New</a>', false);
        $response->assertSee(route('partner-payments.create'), false);
        $response->assertSee('id="invoice-payment-history"', false);
        $response->assertSee('id="invoice-payment-history-wrap"', false);
        $response->assertSee('Previous Receipt History');
        $response->assertSee('Invoice Line Payment History');
        $response->assertSee('href="#invoice-payment-history"', false);
        $response->assertDontSee(route('partner-payments.customer-history', $customer), false);
        $response->assertSee('cpay-pipeline', false);
    }

    public function test_customer_payments_tree_view_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Tree Customer '.uniqid(),
            'place' => 'Kollam',
            'is_credit_customer' => true,
        ]);

        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Tree Resp '.uniqid(),
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/TREE01',
            'date' => '2026-10-12',
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'cheque',
            'received_amount' => 500,
            'cheque_no' => 'CHQ-9',
            'state' => 'draft',
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'invoice_number' => 'A100',
            'total' => 2118,
            'balance_due' => 2118,
            'amount_to_pay' => 500,
            'balance_after' => 1618,
            'selected' => true,
        ]);

        $response = $this->get(route('partner-payments.index'));

        $response->assertOk();
        $response->assertSee('odoo-list-page', false);
        $response->assertSee('Customer Payments');
        $response->assertSee('Color &amp; Status Reference', false);
        $response->assertSee('Credit Customer');
        $response->assertSee('Reference No');
        $response->assertSee('Responsible Person');
        $response->assertSee('Payment Method');
        $response->assertSee('Total Amount');
        $response->assertSee('Payment Amount');
        $response->assertSee('Balance Amount');
        $response->assertSee('Cheque No');
        $response->assertSee('Clearance Date');
        $response->assertSee('PAY/TREE01');
        $response->assertSee('CHQ-9');
        $response->assertSee('pay-tree-confirm', false);
        $response->assertSee('pay-tree-cancel', false);
        $response->assertSee('>Confirm</span>', false);
        $response->assertSee('>Cancel</span>', false);
        $response->assertSee('pay-clickable-row', false);
        $response->assertSee('data-href="'.route('partner-payments.edit', $payment).'"', false);
        $response->assertSee('js-cpay-tree-action', false);
        $response->assertSee('cpay-tree-password-wizard', false);
        $response->assertSee(route('partner-payments.confirm', $payment), false);
        $response->assertSee(route('partner-payments.cancel', $payment), false);
    }

    public function test_tree_confirm_and_cancel_actions_update_payment_state(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Tree Action Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            // Used/remaining match the single unpaid credit invoice below (sync source of truth).
            'credit_remaining_amount' => 4000,
            'credit_used_amount' => 1000,
            'old_balance' => 0,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'TREE-INV',
            'invoice_date' => now()->toDateString(),
            'total' => 1000,
            'balance' => 1000,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/TREE-ACT',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 400,
            'state' => 'draft',
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'customer_invoice_id' => $invoice->id,
            'invoice_number' => 'TREE-INV',
            'total' => 1000,
            'balance_due' => 1000,
            'amount_to_pay' => 400,
            'balance_after' => 600,
            'selected' => true,
        ]);

        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->from(route('partner-payments.index'))
            ->post(route('partner-payments.confirm', $payment), ['password' => 'staff123'])
            ->assertRedirect(route('partner-payments.index'));

        $this->assertSame('confirmed', $payment->fresh()->state);
        $this->assertSame(600.0, (float) $invoice->fresh()->balance);

        $this->from(route('partner-payments.index'))
            ->post(route('partner-payments.cancel', $payment), ['password' => 'staff123'])
            ->assertRedirect(route('partner-payments.index'));

        $this->assertSame('cancelled', $payment->fresh()->state);
        $this->assertSame(1000.0, (float) $invoice->fresh()->balance);
        $this->assertSame(1000.0, (float) $customer->fresh()->credit_used_amount);
    }

    public function test_customer_payment_history_page_lists_receipts_and_invoice_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'History Customer '.uniqid(),
            'place' => 'Thelanga',
            'is_credit_customer' => true,
        ]);

        $responsible = PharmacyResponsible::query()->create([
            'name' => 'History Resp '.uniqid(),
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

        $response = $this->get(route('partner-payments.customer-history', $customer));

        $response->assertOk();
        $response->assertSee('Previous Receipt History');
        $response->assertSee('Invoice Line Payment History');
        $response->assertSee('PAY/0360');
        $response->assertSee('A050');
        $response->assertSee('Partially Paid');
        $response->assertSee($customer->name);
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
        $response->assertSee('Pay Bill');
        $response->assertSee('Confirm');
        $response->assertSee('Cancel');
        $response->assertSee('>New</a>', false);
        $response->assertSee(route('partner-payments.create'), false);
        $response->assertSee('cpay-pipeline', false);
        $response->assertSee('Outstanding Balance');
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
        $response->assertDontSee('Type to filter', false);
    }

    public function test_draft_credit_bill_customer_appears_in_payment_dropdown(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Draft Credit Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 12000,
            'credit_limit_amount' => 12000,
            'credit_remaining_amount' => 1000,
            'credit_used_amount' => 11000,
            'old_balance' => 0,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'R0'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 11000,
            'balance' => 11000,
            'payment_mode' => 'credit',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => null,
            'is_credit_customer' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $response = $this->get(route('partner-payments.create'));

        $response->assertOk();
        $response->assertSee($customer->name);
    }

    public function test_selected_customer_open_credit_bills_are_listed_via_api(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'List Bills Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 2503,
            'advance_amount' => 175.25,
            'credit_limit' => 10000,
            'credit_limit_amount' => 10000,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'AI091',
            'invoice_date' => '2026-09-08',
            'total' => 378.50,
            'balance' => 378.50,
            'payment_mode' => 'credit',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => null,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $create = $this->get(route('partner-payments.create'));
        $create->assertOk();
        $create->assertSee('cpay-invoices-body', false);
        $create->assertSee('__ID__', false);
        $create->assertSee('Select a customer to list open credit bills.');

        $create->assertSee('data-advance-amount="175.25"', false);

        $json = $this->getJson(route('partner-payments.customer-invoices', $customer));
        $json->assertOk();
        $json->assertJsonPath('customer_id', $customer->id);
        $json->assertJsonPath('old_balance', 2503);
        $json->assertJsonPath('advance_amt', 175.25);
        $json->assertJsonPath('outstanding_balance', 378.5);
        $json->assertJsonPath('invoices.0.id', $invoice->id);
        $json->assertJsonPath('invoices.0.balance', 378.5);
        $json->assertJsonFragment(['id' => $invoice->id, 'balance' => 378.5]);
    }

    public function test_customer_with_only_advance_amount_is_not_listed_in_payment_dropdown(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Advance Only Customer '.uniqid(),
            'is_credit_customer' => false,
            'old_balance' => 0,
            'advance_amount' => 500,
        ]);

        $response = $this->get(route('partner-payments.create'));
        $response->assertOk();
        $response->assertDontSee($customer->name);
    }

    public function test_fully_paid_customer_is_removed_from_payment_dropdown(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Fully Paid Dropdown Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'advance_amount' => 0,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            'credit_remaining_amount' => 4000,
            'credit_used_amount' => 1000,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'FP-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 250,
            'balance' => 250,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $before = $this->get(route('partner-payments.create'));
        $before->assertOk();
        $before->assertSee($customer->name);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/FULL-DROP',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 250,
            'state' => 'draft',
        ]);

        app(PaymentAllocationService::class)->markPaid($payment);

        $afterPayBill = $this->get(route('partner-payments.create'));
        $afterPayBill->assertOk();
        $afterPayBill->assertDontSee($customer->name);

        app(PaymentAllocationService::class)->confirm($payment->fresh());
        $invoice->refresh();
        $this->assertSame(0.0, (float) $invoice->balance);
        $this->assertSame('paid', $invoice->payment_state);

        $afterConfirm = $this->get(route('partner-payments.create'));
        $afterConfirm->assertOk();
        $afterConfirm->assertDontSee($customer->name);
    }

    public function test_confirmed_payment_without_cleared_invoice_hides_customer_and_can_reconcile(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Stuck Confirm Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            'credit_remaining_amount' => 4000,
            'credit_used_amount' => 1000,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'STK-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 105,
            'balance' => 105,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/STUCK-CONF',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 105,
            'state' => 'confirmed',
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'customer_invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'total' => 105,
            'balance_due' => 105,
            'amount_to_pay' => 105,
            'balance_after' => 0,
            'selected' => true,
        ]);

        $create = $this->get(route('partner-payments.create'));
        $create->assertOk();
        $create->assertDontSee($customer->name);

        app(PaymentAllocationService::class)->confirm($payment->fresh());
        $invoice->refresh();
        $this->assertSame(0.0, (float) $invoice->balance);
        $this->assertSame('paid', $invoice->payment_state);
    }
}
